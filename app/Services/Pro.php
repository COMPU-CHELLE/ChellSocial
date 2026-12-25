<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Pro extends Bandeja
{
    const STAGES = ['Nuevo', 'Contactado', 'Cotizado', 'Negociación', 'Ganado', 'Perdido'];

    public function postsAll()
    {
        return DB::table('social_posts')->where('brand_id', $this->brand);
    }

    public function prefs()
    {
        return $this->rows('pro')->get('settings', []);
    }

    public function dashboard($staff)
    {
        $day = $this->today();
        $first = $day->startOfMonth();
        $start = $first->subMonth();
        $current = $this->report($first->toDateString(), $day->toDateString());
        $past = $this->report($start->toDateString(), $first->subDay()->toDateString());
        $waiting = $staff ? $this->threads()->filter(fn ($t) => $t['state'] !== 'Resuelto' && ! isset($t['items']->reject(fn ($m) => ($m['mode'] ?? '') === 'note')->last()['agent']))->count() : null;
        $pending = $this->postsAll()->whereIn('delivery', ['Revisar', 'Fallida'])->count();
        $next = $this->postsAll()->whereBetween('slot', [now($day->timezoneName)->toDateTimeString(), $day->endOfDay()->toDateTimeString()])->where('state', 'Planificada')->where(fn ($q) => $q->whereNull('delivery')->orWhereIn('delivery', ['En cola', 'Esperando']))->orderBy('slot')->limit(8)->get();
        $growth = [];
        foreach ($current['audience'] as $net => $values) {
            $prev = $past['audience'][$net] ?? [];
            $growth[$net] = [end($values), $prev ? end($values) - end($prev) : (count($values) > 1 ? end($values) - reset($values) : null), $prev ? 'vs. cierre anterior' : 'en el mes'];
        }
        $due = $staff ? $this->rows('lead')->filter(fn ($v) => ! empty($v['due']) && $v['due'] <= $day->toDateString() && ! in_array($v['stage'], ['Ganado', 'Perdido']))->count() : 0;

        return compact('current', 'past', 'waiting', 'pending', 'next', 'growth', 'due');
    }

    public function leads()
    {
        $leads = $this->rows('lead');
        foreach ($this->threads() as $k => $t) {
            if (! empty($t['meta']['lead']) && ! isset($leads[$k])) {
                $leads[$k] = ['name' => $t['name'], 'net' => $t['net'], 'stage' => 'Nuevo', 'thread' => $k];
            }
        }

        return $leads;
    }

    public function logEvent($kind, $message)
    {
        $this->put($kind, (string) Str::uuid(), ['text' => Str::limit($message, 220), 'at' => time()]);
        $cut = $this->query($kind)->orderByDesc('id')->offset(199)->value('id');
        if ($cut) {
            $this->query($kind)->where('id', '<', $cut)->delete();
        }
    }

    public function syncMark($net, $what, $success, $detail=null)
    {
        $k = $net.'-'.$what;
        $old = $this->rows('syncLog')->get($k);
        $this->put('syncLog', $k, ['net' => $net, 'what' => $what, 'ok' => $success, 'detail'=>$detail, 'date' => time(), 'last' => $success ? time() : ($old['last'] ?? null)]);
        if (! $success && (($old['ok'] ?? true)||($old['detail']??null)!==$detail)) {
            $this->logEvent('incident', "$net · $what · consulta fallida".($detail?" · $detail":""));
        }
    }

    public function diskUsage()
    {
        $disk = Storage::disk('local');
        $bytes = 0;
        foreach ($disk->allFiles('brands/'.$this->brand) as $file) {
            $bytes += $disk->size($file);
        }

        return $bytes;
    }

    public function quota($bytes)
    {
        $plan = DB::table('brands')->where('id', $this->brand)->value('plan');
        $mb = Platform::limits($plan)['mb'] ?? 0;
        if ($mb && $this->diskUsage() + $bytes > $mb * 1048576) {
            throw ValidationException::withMessages(['file' => 'Espacio insuficiente en el plan. Revisa Multimedia y el estado del sistema.']);
        }
    }

    public function monthly()
    {
        $prefs = $this->prefs();
        $day = $this->today();
        if (empty($prefs['mail']) || $day->day !== 1 || ! in_array(config('mail.default'), ['smtp', 'ses', 'postmark', 'mailgun', 'resend', 'sendmail'])) {
            return;
        }
        $end = $day->subDay();
        $month = $end->format('Y-m');
        $b = DB::table('brands')->find($this->brand);
        if (! $b || $b->suspended || ($b->paid_until && $b->paid_until < $day->toDateString())) {
            return;
        }
        $to = DB::table('brand_members')->join('users', 'user_id', '=', 'users.id')->where(['brand_id' => $this->brand, 'role' => 'Admin', 'user_id' => $prefs['mail']])->value('email');
        if (! $to || ! $this->put('mailLog', $month, ['state' => 'En proceso'], true)) {
            return;
        }
        try {
            $from = $end->startOfMonth();
            $d = $this->report($from->toDateString(), $end->toDateString());
            $s = Attention::stats($this->threads(), $from->timestamp, $day->timestamp);
            $html = view('pro.mail', compact('b', 'd', 's', 'month'))->render();
            Mail::html($html, fn ($m) => $m->to($to)->subject('ChellSocial · Informe '.$month));
            $this->put('mailLog', $month, ['state' => 'Aceptado por correo']);
        } catch (\Throwable) {
            $this->put('mailLog', $month, ['state' => 'Revisar correo']);
            $this->logEvent('incident', 'Informe mensual sin confirmar · '.$month);
        }
    }

    public function calendar($r)
    {
        $op = $r->input('action');
        $disk = Storage::disk('local');
        $copy = null;
        try {
            $rows = $op === 'excel' ? Book::read($r) : [];
            if ($op !== 'excel') {
                $r->validate(['id' => 'required|integer', 'slot' => 'required|date_format:Y-m-d\\TH:i', 'original' => 'required|string']);
            }

            return DB::transaction(function () use ($op, $r, $rows, $disk, &$copy) {
                Renewal::lock($this->brand);
                if ($op !== 'excel') {
                    $p = $this->postsAll()->where('id', $r->id)->lockForUpdate()->first();
                    abort_unless($p, 404);
                    if ($p->slot !== $r->original || ($op === 'move' && ($p->delivery || $p->remote_id || $p->container_id))) {
                        throw new Renewal('La publicación cambió o tiene una entrega. Revisa el calendario.');
                    }
                    $rows = [['network' => $p->network, 'slot' => str_replace('T', ' ', $r->slot).':00', 'body' => $p->body]];
                }
                foreach ($rows as $i => $v) {
                    if ($this->postsAll()->where(['slot' => $v['slot'], 'network' => $v['network']])->exists()) {
                        throw new Renewal('Horario ocupado · '.$v['network'].' · '.$v['slot'].'. No se aplicaron cambios.');
                    }
                    if ($op === 'move') {
                        $this->postsAll()->where('id', $p->id)->update(['slot' => $v['slot'], 'updated_at' => now()]);

                        continue;
                    }
                    if ($op === 'copy') {
                        $v += ['video_id' => $p->video_id, 'headline' => $p->headline];
                        if ($p->image) {
                            $this->quota($disk->size($p->image));
                            $copy = 'brands/'.$this->brand.'/'.Str::uuid().'.'.pathinfo($p->image, PATHINFO_EXTENSION);
                            if (! $disk->copy($p->image, $copy)) {
                                throw new Renewal('No se pudo copiar la imagen.');
                            }
                            $v['image'] = $copy;
                        }
                    }
                    $this->postsAll()->insert($v + ['state' => $op === 'excel' && $r->boolean('plan') ? 'Planificada' : 'Borrador', 'created_at' => now(), 'updated_at' => now(), 'brand_id' => $this->brand]);
                }

                return redirect('/empresa/'.$this->brand.'?page=agenda&day='.substr($rows[0]['slot'], 0, 10))->with('notice',count($rows).' cambios de calendario. Sin envíos.');
            });
        } catch (\Throwable $e) {
            if ($copy) {
                $disk->delete($copy);
            }throw $e;
        }
    }
}
