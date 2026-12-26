<?php

namespace App\Http\Controllers;

use App\Services\BrandClock;
use App\Services\Centro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AvisosController extends Controller
{
    public function __invoke(Request $request, int $brand)
    {
        $user = auth()->id();
        $b = DB::table('brands')->join('brand_members', 'brands.id', '=', 'brand_members.brand_id')->where(['brands.id' => $brand, 'user_id' => $user])->first();
        abort_unless($b, 404);
        $zone = BrandClock::zone($brand);
        $now = now($zone);
        $canRead = in_array($b->role, ['Editor', 'Admin'], true) && ! $b->suspended && (! $b->paid_until || $b->paid_until >= $now->toDateString());
        $c = new Centro($brand);
        $base = "/empresa/$brand";
        $messages = [];
        $max = 0;
        $threads = 0;
        $total = 0;
        if ($canRead) {
            $mark = $c->query('read')->where('code', (string) $user)->first();
            $seen = $mark ? $c->read($mark)['id'] : 0;
            $max = (int) $c->query('message')->max('id');
            if ($request->isMethod('post')) {
                $value = $request->validate(['through' => 'required|integer|min:0|max:'.$max])['through'];
                DB::transaction(function () use ($brand, $c, $user, $value) {
                    DB::table('brand_members')->where(['brand_id' => $brand, 'user_id' => $user])->lockForUpdate()->first();
                    $row = $c->query('read')->where('code', (string) $user)->first();
                    if (! $row || $c->read($row)['id'] < $value) {
                        $c->put('read', (string) $user, ['id' => (int) $value]);
                    }
                });
                $seen = max($seen, (int) $value);
            }
            $q = $c->query('message')->where('id', '>', $seen)->where('id', '<=', $max)->where('created_at', '>=', now()->subDays(7))->orderByDesc('id');
            foreach ($q->cursor() as $row) {
                $m = $c->read($row);
                if (isset($m['agent']) || ! in_array($m['type'] ?? '', ['Mensaje', 'Comentario']) || $m['time'] < time() - 604800) {
                    continue;
                }
                $key = $m['thread'];
                $total++;
                if (! isset($messages[$key]) || $messages[$key]['time'] < $m['time']) {
                    $messages[$key] = ['network' => $m['net'], 'type' => $m['type'], 'time' => $m['time'], 'when' => date_create('@'.$m['time'])->setTimezone(new \DateTimeZone($zone))->format('d/m H:i'), 'url' => $base.'/centro/bandeja?thread='.$key, 'count' => $messages[$key]['count'] ?? 0];
                }
                $messages[$key]['count']++;
            }
            $threads = count($messages);
            $messages = collect($messages)->sortByDesc('time')->take(20)->values()->all();
        } else {
            abort_if($request->isMethod('post'), 403);
        }
        $posts = DB::table('social_posts')->where('brand_id', $brand);
        $drafts = (clone $posts)->whereNull('delivery')->where('state', 'Borrador')->whereBetween('slot', [$now, $now->copy()->addHours(48)])->orderBy('slot')->get(['id', 'slot', 'network']);
        $issues = (clone $posts)->whereIn('delivery', ['Revisar', 'Fallida'])->latest('updated_at')->get(['id', 'slot', 'network']);
        $links = fn ($rows) => $rows->take(12)->map(fn ($p) => ['network' => $p->network, 'type'=>'Publicación #'.$p->id, 'when' => substr($p->slot, 0, 16), 'url' => $base.'?day='.substr($p->slot, 0, 10).'&edit='.$p->id])->values();

        $reminders=[];
        if($canRead){
            foreach($c->rows('lead') as $id=>$lead)if(!empty($lead['due'])&&$lead['due']<=$now->toDateString()&&!in_array($lead['stage'],['Ganado','Perdido']))$reminders[]=['network'=>'CRM','type'=>'Seguimiento','when'=>$lead['due'],'url'=>$base.'/pro/crm?contact='.$id];
            if($b->role==='Admin'){
                if(!\Illuminate\Support\Facades\Cache::has('chell_worker'))$reminders[]=['network'=>'Cron','type'=>'Sin señal reciente','when'=>'Revisar','url'=>$base.'/pro/salud'];
                foreach(DB::table('channels')->where('brand_id',$brand)->whereNotNull('expires')->where('expires','<=',time()+604800)->get() as $ch)if(empty($ch->renewal)||\Illuminate\Support\Facades\Cache::has("renew-failed:$brand:{$ch->network}:{$ch->expires}"))$reminders[]=['network'=>$ch->network,'type'=>'Revisar token','when'=>date('d/m',$ch->expires),'url'=>$base.'/pro/salud'];
                if($b->paid_until&&$b->paid_until<=$now->copy()->addDays(7)->toDateString())$reminders[]=['network'=>'Plan','when'=>$b->paid_until,'url'=>$base.'/pro/salud'];
            }
        }
        $prefs=new \App\Services\Workspace27($brand);
        $muted=$prefs->personal('mute27');
        if(in_array('messages',$muted)){ $messages=[]; $threads=$total=0; }
        if(in_array('issues',$muted))$issues=collect();
        if(in_array('drafts',$muted))$drafts=collect();
        if(in_array('reminders',$muted))$reminders=[];
        if($canRead)$prefs->record(['messages'=>$messages,'issues'=>$links($issues),'drafts'=>$links($drafts),'reminders'=>$reminders]);
        $release31=\App\Services\Notice31::current();
        if(\App\Services\Notice31::unread($brand,$release31))array_unshift($reminders,['network'=>'ChellSocial','type'=>$release31['title'].' · '.$release31['version'],'when'=>$release31['date'].' Bogotá','url'=>$base.'?page=perfil#version31']);
        return response()->json(['reminders'=>$reminders,'through' => $max, 'total' => $total, 'threads' => $threads, 'messages' => $messages, 'draftCount' => $drafts->count(), 'drafts' => $links($drafts), 'issueCount' => $issues->count(), 'issues' => $links($issues)])->header('Cache-Control', 'private, no-store');
    }
}
