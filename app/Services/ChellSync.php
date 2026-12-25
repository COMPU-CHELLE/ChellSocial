<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ChellSync
{
    public static function run(): void
    {
        $start = microtime(true);
        $ids = DB::table('brands')->where('suspended', false)->orderBy('id')->pluck('id');
        if (! $ids->count()) {
            return;
        }
        $offset = (int) Cache::get('cs:auto:cursor', 0) % $ids->count();
        foreach ($ids->slice($offset)->concat($ids->take($offset)) as $id) {
            Cache::put('cs:auto:cursor', (++$offset) % $ids->count(), 86400);
            try {
                self::brand($id, $start);
            } catch (\Throwable) {
                Cache::put("cs:sync:$id:error", now()->timestamp, 3600);
            }
            if (microtime(true) - $start > 19) {
                break;
            }
        }
    }

    public static function brand(int $id, float $start): void
    {
        $box = new Pro($id);
        $day = $box->today();
        $until = DB::table('brands')->where('id', $id)->value('paid_until');
        if ($until && $until < $day->toDateString()) {
            return;
        }
        $page = $box->meta();
        $auth = $box->rows('auth')->get('meta');
        $allowed = $page && ($auth['page'] ?? null) === $page->page;
        $prefix = "cs:sync:$id:";
        $work = function ($key, $ttl, $fn, $net=null) use ($prefix, $start,$box) {
            if (microtime(true) - $start > 19 || ! Cache::add($prefix.$key, true, $ttl)) {
                return false;
            }
            $detail=null;
            try {
                $ok = (bool) $fn();
            } catch (\Throwable $e) {
                $ok = false;
                if(in_array($net,['Facebook','Instagram'],true))$detail=Integrations::reason($e);
                if($net==='YouTube'&&str_starts_with($key,'comments:')){
                    $label='Publicación #'.(int)substr($key,9).' · ';
                    if($e instanceof Renewal){$detail=$label.'Verifica el canal y el destino guardado.';}elseif($e instanceof \Illuminate\Http\Client\RequestException){
                        $response=$e->response;
                        $reason=$response->json('error.errors.0.reason')??$response->json('error.status');
                        $detail=$label.'HTTP '.$response->status().' · '.match($reason){
                            'commentsDisabled'=>'Comentarios desactivados en este video',
                            'videoNotFound'=>'Video no disponible',
                            'quotaExceeded','dailyLimitExceeded'=>'Cuota de consultas agotada',
                            'insufficientPermissions'=>'Permisos de lectura insuficientes',
                            'forbidden'=>'Acceso denegado al recurso',
                            'rateLimitExceeded','userRateLimitExceeded'=>'Límite temporal de consultas',
                            'authError','invalidCredentials'=>'Autorización rechazada',
                            default=>'YouTube rechazó la consulta'
                        };
                    }else $detail=$label.($e instanceof \Illuminate\Http\Client\ConnectionException?'Problema de conexión':'No se pudo completar la lectura');
                }
            }
            if($net==='YouTube' && str_starts_with($key,'comments:')){
                $id=substr($key,9);
                $disabled=isset($reason) && $reason==='commentsDisabled';
                $box->put('ytCheck',$id,['disabled'=>$disabled,'ok'=>$ok,'date'=>time(),'detail'=>$detail,'post'=>$id]);
                $box->query('ytCheck')->where('updated_at','<',now()->subDays(30))->delete();
            }
            if(!empty($disabled)){
                Cache::put($prefix.$key,true,21600);
                return true;
            }
            if($net)$box->syncMark($net,explode(':',$key)[0]==='post'?'Métricas':(str_starts_with($key,'comments:')?'Comentarios':'Seguidores'),$ok,$detail);
            if (! $ok) {
                Cache::put($prefix.$key, true, min(3600, max(600, $ttl)));
            }

            return true;
        };
        if ($allowed) {
            foreach (['Facebook', 'Instagram'] as $net) {
                if ($net === 'Instagram' && ! $page->instagram) {
                    continue;
                }
                $key = "cs:auto:$id:$net";
                if (microtime(true) - $start > 19 || ! Cache::add($key, true, 55)) {
                    continue;
                }
                $detail=null;
                try {
                    $msg = $box->pull($net, 'Mensaje', null);
                    $status = preg_match('/^\d+ entradas nuevas/', $msg) ? 'al día' : 'revisar conexión';
                } catch (\Throwable $e) {
                    $status = 'reintento pendiente';
                    $detail=Integrations::reason($e);
                }
                $box->syncMark($net,'Bandeja',$status==='al día',$detail);
                Cache::put($key.':status', $status, 130);
                if ($status !== 'al día') {
                    Cache::put($key, true, 300);
                }
            }
        }
        $stats = config('studio.stats');
        $posts = $box->posts()->where(fn($q)=>$q->whereNotNull('remote_id')->orWhere(fn($x)=>$x->where('network','TikTok')->whereNotNull('container_id')))->where('slot', '>=', $day->subDays(30)->toDateTimeString())->latest('slot')->limit(100)->get();
        $n = 0;
        if ($stats) {
            foreach ($posts as $post) {
                if($post->network==='TikTok')continue;
                if ($work('post:'.$post->id, 1800, fn () => (new Insights)->refresh($post),$post->network)) {
                    $n++;
                }
                if ($n >= 3 || microtime(true) - $start > 19) {
                    break;
                }
            }
        }
        $comments = 0;
        foreach ($posts as $p) {
            if (! in_array($p->network, ['Facebook', 'Instagram', 'YouTube', 'LinkedIn'])) {
                continue;
            }
            if (in_array($p->network, ['Facebook', 'Instagram']) && ! $allowed) {
                continue;
            }
            if ($work('comments:'.$p->id, 900, function () use ($p, $box, $id) {
                if ($p->network === 'LinkedIn') {
                    (new LinkedChannel($id))->comments($p, $box);

                    return true;
                }

                $outcome=$box->pull($p->network, 'Comentario', $p->id);
                if(!preg_match('/^\d+ entradas nuevas/', $outcome))throw new Renewal('Comprueba la cuenta vinculada y el destino de la publicación.');
                return true;
            },$p->network)) {
                $comments++;
            }
            if ($comments >= 2 || microtime(true) - $start > 19) {
                break;
            }
        }
        if ($stats) {
            $connected=Platform::networks($id);
            foreach (['Facebook', 'Instagram', 'YouTube'] as $net) {
                if(!in_array($net,$connected,true))continue;
                if ($work('audience:'.$day->toDateString().$net, 21600, fn () => $box->audience($net),$net)) {
                    break;
                }
            }
        }
        Cache::put($prefix.'last', time(), 86400);
        DB::table('cs_centro')->where('brand_id',$id)->where('kind','linkedin')->where('code','pending')->where('updated_at','<',now()->subMinutes(15))->delete();
    }
}
