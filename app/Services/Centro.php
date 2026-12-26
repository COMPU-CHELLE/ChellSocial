<?php

namespace App\Services;

use Carbon\CarbonImmutable as Day;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class Centro
{
    const FIELDS = ['likes' => 'Reacciones', 'comments' => 'Comentarios', 'shares' => 'Compartidos', 'views' => 'Vistas', 'reach' => 'Alcance por pieza', 'impressions' => 'Impresiones', 'actions' => 'Interacciones'];

    public function __construct(public int $brand) {}

    public function query($kind)
    {
        return DB::table('cs_centro')->where('brand_id', $this->brand)->where('kind', $kind);
    }

    public function read($row)
    {
        return json_decode(Crypt::decryptString($row->payload), true, 512, JSON_THROW_ON_ERROR);
    }

    public function rows($kind)
    {
        return $this->query($kind)->latest('updated_at')->orderByDesc('id')->get()->mapWithKeys(fn ($r) => [$r->code => $this->read($r)]);
    }

    public function put($kind, $code, $data, $once = false)
    {
        $a = ['brand_id' => $this->brand, 'kind' => $kind, 'code' => $code, 'payload' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)), 'created_at' => now(), 'updated_at' => now()];
        $q = DB::table('cs_centro');

        return $once ? $q->insertOrIgnore($a) : $q->upsert([$a], ['brand_id', 'kind', 'code'], ['payload', 'updated_at']);
    }

    public function today()
    {
        return Day::now(BrandClock::zone($this->brand))->startOfDay();
    }

    public function posts()
    {
        return DB::table('social_posts')->where('brand_id', $this->brand)->where('delivery', 'Publicada');
    }

    public function report($from, $to, $net = '', $campaign = '')
    {
        $start = Day::parse($from);
        $before = $start->subDays(1 + $start->diffInDays(Day::parse($to)))->toDateString();
        $extra = $this->rows('extra');
        $rows = [];
        $previous = [];
        $groups = [];
        $days = [];
        $hours = [];
        $q = $this->posts()->whereBetween('slot', [$before.' 00:00:00', $to.' 23:59:59'])->orderByDesc('slot');
        if ($net) {
            $q->where('network', $net);
        }
        if($campaign && !in_array($campaign,['dic','otras'],true)){
            $selection=$this->rows('campaign101')->get($campaign);
            abort_unless($selection,404);
            $q->whereIn('id',$selection['ids']);
        }
        if ($campaign === 'dic') {
            $q->whereNotNull('dec_piece');
        }
        if ($campaign === 'otras') {
            $q->whereNull('dec_piece');
        }
        foreach ($q->cursor() as $p) {
            $m = array_filter(json_decode($p->metrics ?? '{}', true) ?: [], 'is_numeric') + array_filter(json_decode($p->dec_report ?? '{}', true) ?: [], 'is_numeric') + ($extra[$p->id] ?? []);
            $m['actions'] = isset($m['likes'],$m['comments']) ? $m['likes'] + $m['comments'] : null;
            $r = ['id' => $p->id, 'slot' => $p->slot, 'net' => $p->network, 'body' => Str::limit($p->body, 110), 'checked' => json_decode($p->metrics ?? '{}', true)['checked'] ?? null] + array_intersect_key($m, self::FIELDS);
            if ($p->slot < $from) {
                $previous[] = $r;

                continue;
            }
            $rows[] = $r;
            $groups[$p->network][] = $r;
            $days[substr($p->slot, 0, 10)][] = $r;
            if (isset($r['actions'])) {
                $hours[substr($p->slot, 11, 2).':00'][] = $r['actions'];
            }
        }
        $sum = static function ($list) {
            $s = ['count' => count($list), 'samples' => count(array_filter($list, fn ($r) => isset($r['actions'])))];
            foreach (self::FIELDS as $k => $label) {
                $v = array_filter(array_column($list, $k), 'is_numeric');
                $s[$k] = $v ? array_sum($v) : null;
            }
            $paired = array_filter($list, fn ($r) => isset($r['actions']) && ($r['reach'] ?? 0) > 0);
            $s['rate'] = $paired ? round(100 * array_sum(array_column($paired, 'actions')) / array_sum(array_column($paired, 'reach')), 2) : null;

            return $s;
        };
        $total = $sum($rows);
        $prior = $sum($previous);
        $groups = array_map($sum, $groups);
        ksort($days);
        $days = array_map($sum, $days);
        $hours = array_map(fn ($v) => ['avg' => round(array_sum($v) / count($v), 1), 'n' => count($v)], $hours);
        uasort($hours, fn ($a, $b) => $b['avg'] <=> $a['avg']);
        $audience = [];
        foreach ($this->rows('audience')->sortKeys() as $key => $v) {
            [$date,$network] = explode('|', $key);
            if ($date >= $from && $date <= $to && (! $net || $net === $network)) {
                $audience[$network][$date] = $v;
            }
        }
        $top = collect($rows)->where('actions','>',0)->sortByDesc('actions')->take(5)->values()->all();

        return compact('from', 'to', 'net', 'campaign', 'before', 'total', 'prior', 'groups', 'days', 'rows', 'hours', 'audience', 'top');
    }

    public function audience($net)
    {
        if ($net === 'YouTube') {
            $channel = VideoService::channel($this->brand, $net);
            if (! $channel) {
                return false;
            }
            $stats = Http::withToken(ChannelAuth::token($channel))->withoutRedirecting()->timeout(5)->get('https://www.googleapis.com/youtube/v3/channels', ['mine' => 'true', 'part' => 'statistics'])->throw()->json('items.0');
            if (($stats['id'] ?? null) !== $channel->account || ! empty($stats['statistics']['hiddenSubscriberCount'])) {
                return false;
            }
            $count = $stats['statistics']['subscriberCount'] ?? null;
        } elseif (in_array($net, ['Instagram', 'Facebook'])) {
            $p = DB::table('meta_pages')->where('brand_id', $this->brand)->first();
            if (! $p || ! ($target = $net === 'Instagram' ? $p->instagram : $p->page)) {
                return false;
            }
            $count = (new MetaPublisher)->client(SocialKeys::pageToken($p, $net))->timeout(5)->get($target, ['fields' => 'followers_count'])->throw()->json('followers_count');
        } else {
            return false;
        }
        if (! is_numeric($count)) {
            return false;
        }
        $this->put('audience', $this->today()->toDateString().'|'.$net, (int) $count);

        return true;
    }

    public function snapshot()
    {
        $day = $this->today();
        if ($day->day === 1) {
            $end = $day->subDay();
            $code = (string) Str::uuid();
            if (! $this->query('monthly')->where('code', $end->format('Y-m'))->exists()) {
                DB::transaction(function () use ($end, $code) {
                    $month = $end->format('Y-m');
                    if ($this->put('monthly', $month, ['report' => $code], true)) {
                        $this->put('report', $code, ['title' => 'Cierre mensual · '.$month, 'summary' => '', 'date' => now($end->timezoneName)->format('Y-m-d H:i'), 'data' => $this->report($end->startOfMonth()->toDateString(), $end->toDateString())]);
                    }
                });
            }
        }
        $data = $this->report($day->subDays(29)->toDateString(), $day->toDateString());
        $this->put('day',$day->toDateString(),$data['groups']);
        $this->query('day')->where('code','<',$day->subDays(400)->toDateString())->delete();
    }
}
