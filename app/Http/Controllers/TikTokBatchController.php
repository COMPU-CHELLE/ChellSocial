<?php
namespace App\Http\Controllers;

use App\Services\{BrandClock,ChannelAuth,MetaPublisher,VideoService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TikTokBatchController extends Controller
{
    public function __invoke(Request $r, int $brand, VideoService $service)
    {
        abort_unless(DB::table('brand_members')->where(['brand_id'=>$brand,'user_id'=>auth()->id(),'role'=>'Admin'])->exists(),403);
        $r->validate(['mode'=>'required|in:check,queue','items'=>'required|array|max:20','items.*'=>'array']);
        $live=$r->mode==='queue';
        $fail=static function($msg){throw ValidationException::withMessages(['network'=>$msg]);};
        $channel=VideoService::channel($brand,'TikTok');
        if ($live) {
            if (!VideoService::enabled('TikTok') || !$channel || $channel->account!==$r->input('account') || !$r->boolean('confirm')) {
                $fail('Comprueba la cuenta, la activación de TikTok y la confirmación.');
            }
            try {
                [$dest,,$options]=$service->identify('TikTok',ChannelAuth::token($channel));
            } catch (\Throwable) {
                $fail('No se pudo verificar el perfil de TikTok. Renueva el acceso. No se autorizó el lote.');
            }
            if ($dest!==$channel->account || !in_array('SELF_ONLY',$options['privacy_level_options'],true)) {
                $fail('Cuenta distinta o privacidad Solo yo no disponible.');
            }
        }
        $items=$r->input('items');
        ksort($items,SORT_NUMERIC);
        $zone=BrandClock::zone($brand);
        $n=DB::transaction(function() use($items,$live,$channel,$brand,$service,$zone,$fail){
            $n=0;
            if ($live && !DB::table('channels')->where(['brand_id'=>$brand,'network'=>'TikTok','id'=>$channel->id,'account'=>$channel->account])->lockForUpdate()->first()) {
                $fail('Cambió la cuenta vinculada.');
            }
            foreach($items as $id=>$v){
                if ($live && empty($v['consent'])) continue;
                if (!is_int($id)) $fail('Identificador inválido.');
                $q=DB::table('social_posts')->where(['id'=>$id,'brand_id'=>$brand,'network'=>'TikTok','state'=>'Planificada'])
                    ->whereBetween('dec_piece',[1,20])->whereNull('delivery')->whereNull('remote_id')->whereNull('container_id')->whereNull('sent_at')->whereNull('nonce');
                $p=(clone $q)->lockForUpdate()->first();
                if (!$p || $p->slot<=now($zone)->format('Y-m-d H:i:s') || MetaPublisher::revision($p)!==($v['rev']??null)) {
                    $fail("La publicación #$id cambió, venció o ya tiene envío. Recarga la campaña.");
                }
                if ($error=$service->check($p)) $fail("Pieza $p->dec_piece · $error");
                if ($live) {
                    if (($v['privacy']??null)!=='SELF_ONLY' || ($v['consent']??null)!=='1' || !in_array($v['brand']??null,['own','none'],true) || !in_array($v['ai']??null,['yes','no'],true)) {
                        $fail("Completa la privacidad y declaraciones de la pieza $p->dec_piece.");
                    }
                    $prefs=['privacy'=>'SELF_ONLY','own'=>$v['brand']==='own','partner'=>false,'synthetic'=>$v['ai']==='yes','consent'=>true,'comment'=>false,'duet'=>false,'stitch'=>false];
                    if ($q->update(['delivery'=>'En cola','destination'=>$channel->account,'nonce'=>Str::random(42),'preferences'=>json_encode($prefs,JSON_THROW_ON_ERROR),'updated_at'=>now()])!==1) $fail('Conflicto de envío.');
                }
                $n++;
            }
            if (!$n) $fail('Selecciona los videos que autorizas.');
            return $n;
        });
        return back()->with('notice',$live?"TikTok · $n en cola privada. Consulta Envíos.":"TikTok · $n videos comprobados localmente. Sin cambios ni envíos.");
    }
}
