<?php
namespace App\Http\Controllers;

use App\Services\{BrandClock,December,MetaPublisher,SocialKeys};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage,Crypt};
use Illuminate\Support\Str;
use RuntimeException;

class SocialSettingsController extends Controller
{
    private function guard(int $brand): void
    {
        abort_unless(DB::table('brand_members')->where(['brand_id'=>$brand,'role'=>'Admin','user_id'=>auth()->id()])->exists(),403);
    }

    public function save(Request $r,int $brand,string $net,MetaPublisher $meta)
    {
        $this->guard($brand);
        abort_unless(in_array($net,['Facebook','Instagram','TikTok','YouTube'],true),404);
        if ($r->input('mode')==='probe') {
            abort_unless(in_array($net,['Facebook','Instagram'],true),404);
            $fail=fn($msg)=>back()->withErrors(['social'=>$net.' · '.$msg]);
            try {
                $record=DB::table('meta_pages')->where('brand_id',$brand)->first();
                if (!$record || !$record->page || ($net==='Instagram' && !$record->instagram)) {
                    return $fail('Falta vincular la cuenta.');
                }
                $client=$meta->client(SocialKeys::pageToken($record,$net))->timeout(12);
                $steps=[['me','id,name',$record->page,'página']];
                if ($net==='Instagram') {
                    $steps[]=[$record->page,'instagram_business_account',''.$record->instagram,'vínculo'];
                    $steps[]=[$record->instagram,'id,username',$record->instagram,'perfil'];
                }
                foreach ($steps as [$endpoint,$fields,$expected,$stage]) {
                    $response=$client->get($endpoint,['fields'=>$fields]);
                    if (!$response->successful() || $response->json('error')) {
                        $code=(int)$response->json('error.code');
                        $sub=(int)$response->json('error.error_subcode');
                        $hint=match ($code) {
                            190=>'Meta rechazó la credencial. Revisa su vigencia y autorización.',
                            10,200=>'Revisa los permisos concedidos a la aplicación.',
                            default=>'Meta no confirmó el acceso. Comprueba la conexión y los permisos.'
                        };
                        return $fail($hint.' Consulta de '.$stage.' · HTTP '.$response->status().' · Meta '.$code.($sub?' / '.$sub:''));
                    }
                    $actual=$response->json($stage==='vínculo'?'instagram_business_account.id':'id');
                    if (!is_string($actual) || $actual!==(string)$expected) {
                        return $fail('Meta no confirmó el identificador esperado en la consulta de '.$stage.'. Revisa el vínculo y los permisos.');
                    }
                }
                return back()->with('notice',$net.' · Meta confirmó acceso de lectura a la cuenta vinculada. Sin envíos. No se verificaron la caducidad ni el permiso de publicación.');
            } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                return $fail('No se pudo descifrar la credencial. Comprueba la clave original de Laravel sin regenerarla.');
            } catch (\Illuminate\Http\Client\ConnectionException) {
                return $fail('No se pudo contactar con Meta. Reintenta en unos minutos.');
            } catch (\Throwable) {
                return $fail('No se completó la consulta. Revisa la configuración del servidor.');
            }
        }
        $bad=fn($msg)=>back()->withErrors(['social'=>$msg]);
        $id=$r->input('client');
        $secret=$r->input('password');
        $cfg=$r->input('config_id');
        $token=$r->input('page_token');
        $page=$r->input('page');
        $mode=$r->input('mode');
        $r->request->remove('password');
        $r->request->remove('page_token');
        try {
            if ($mode==='app' && $net!=='Instagram') {
                if (!is_string($id) || !preg_match('/^[a-zA-Z0-9._-]{2,255}$/D',$id) || !is_string($secret) || !preg_match('/^[!-~]{4,2048}$/D',$secret)
                    || ($net==='Facebook' && (!ctype_digit($id) || ($cfg!==null && (!is_string($cfg) || !ctype_digit($cfg)))))) {
                    return $bad('Revisa el identificador y el secreto de la aplicación.');
                }
                if ($net!=='Facebook' && DB::table('channels')->where(['brand_id'=>$brand,'network'=>$net])->exists()) {
                    $prior=SocialKeys::read($brand,$net);
                    if (!empty($prior['id']) && $prior['id']!==$id) return $bad('Para sustituir el cliente OAuth, espera a los envíos y desvincula el canal. Para conservar el canal usa el mismo ID.');
                    if (!empty($prior['secret']) && !hash_equals($prior['secret'],$secret) && DB::table('social_posts')->where(['brand_id'=>$brand,'network'=>$net])->whereIn('delivery',['En cola','Enviando','Esperando','Procesando'])->exists()) return $bad('Hay envíos pendientes. No se cambió el secreto.');
                }
                SocialKeys::save($brand,$net,['id'=>$id,'secret'=>$secret,'config'=>$net==='Facebook'?$cfg:null]);
                return back()->with('notice',"Credenciales de $net guardadas. Abre Configurar para autorizar la conexión.");
            }
            if (!in_array($net,['Instagram','Facebook'],true) || $mode!=='page') return $bad('Opción inválida.');
            $old=DB::table('meta_pages')->where('brand_id',$brand)->first();
            if ($net==='Instagram') {
                if (!$old) return $bad('Vincula primero la página de Facebook de esta empresa.');
                $page=$old->page;
                if (!$token) $token=Crypt::decryptString($old->secret);
            }
            if (!is_string($page) || !ctype_digit($page) || !is_string($token) || strlen($token)>8192 || !$token) return $bad('Comprueba el ID y el token de página.');
            $api=$meta->client($token);
            $me=$api->get('me',['fields'=>'id,name']);
            if (!$me->successful() || $me->json('id')!==$page || !$me->json('name')) return $bad('Meta no confirmó la página. Usa un token de página y comprueba su ID.');
            $ig=null;
            if ($net==='Instagram') {
                $ig=$api->get($page,['fields'=>'instagram_business_account'])->json('instagram_business_account.id');
                if (!is_string($ig) || !ctype_digit($ig)) return $bad('No se detectó Instagram profesional. Comprueba la vinculación con la página y el permiso instagram_basic. Puedes usar otro token de página en Instagram.');
                $profile=$api->get($ig,['fields'=>'id,username']);
                if (!$profile->successful() || $profile->json('id')!==$ig) return $bad('Meta detectó Instagram pero no permitió consultar el perfil.');
            }
            DB::transaction(function()use($brand,$net,$page,$me,$token,$ig,$old){
                DB::table('brands')->where('id',$brand)->lockForUpdate()->first();
                $current=DB::table('meta_pages')->where('brand_id',$brand)->lockForUpdate()->first();
                if ($old?->page!==$current?->page || $old?->secret!==$current?->secret) throw new RuntimeException;
                $pending=DB::table('social_posts')->where('brand_id',$brand)->whereIn('delivery',['En cola','Enviando','Esperando','Procesando']);
                if ($net==='Instagram') {
                    if (!$current || ($current->instagram!==$ig && $pending->where('network','Instagram')->exists())) throw new RuntimeException;
                    SocialKeys::save($brand,'Instagram',['page'=>$page,'ig'=>$ig,'secret'=>$token]);
                    DB::table('meta_pages')->where('brand_id',$brand)->update(['instagram'=>$ig,'updated_at'=>now()]);
                } else {
                    if ($current && $current->page===$page) {
                        $busy=(clone $pending)->whereIn('network',['Facebook','Instagram'])->whereIn('delivery',['Enviando','Procesando'])->exists();
                        if ($busy) throw new RuntimeException;
                        if ((clone $pending)->where('network','Facebook')->where(function($q)use($page){
                            $q->whereNull('destination')->orWhere('destination','<>',$page);
                        })->exists()) throw new RuntimeException;
                        DB::table('meta_pages')->where(['brand_id'=>$brand,'page'=>$page])->update([
                            'secret'=>Crypt::encryptString($token),'updated_at'=>now()
                        ]);
                        return;
                    }
                    if ($pending->whereIn('network',['Facebook','Instagram'])->exists()) throw new RuntimeException;
                    DB::table('meta_pages')->updateOrInsert(['brand_id'=>$brand],['page'=>$page,'name'=>$me->json('name'),
                        'instagram'=>$current?->page===$page?$current?->instagram:null,'secret'=>Crypt::encryptString($token),'updated_at'=>now(),'created_at'=>$current?->created_at??now()]);
                    if ($current?->page!==$page) DB::table('social_credentials')->where(['brand_id'=>$brand,'network'=>'Instagram'])->delete();
                }
            });
            return back()->with('notice',$net==='Instagram'?'Instagram vinculado · @'.$profile->json('username').'. Publicación aún sin probar.':'Token de Facebook verificado y guardado. La cola se conserva.');
        } catch (\Throwable) {
            return $bad('No se guardó la conexión. Revisa permisos, credenciales y envíos activos. No se modificaron los destinos.');
        }
    }

    public function campaign(Request $r,int $brand,MetaPublisher $meta)
    {
        $this->guard($brand);
        $r->validate(['mode'=>'required|in:check,first,all']);
        $live=$r->mode!=='check';
        if ($live) $r->validate(['confirm'=>'accepted','destination'=>'required|string']);
        return DB::transaction(function()use($r,$brand,$meta,$live){
            $page=DB::table('meta_pages')->where('brand_id',$brand)->lockForUpdate()->first();
            if ($live && (!config('delivery.live') || !$page?->instagram || $page->instagram!==$r->destination)) return back()->withErrors(['ig'=>'Comprueba el modo real y el perfil de Instagram.']);
            $source=collect((new December)->source())->keyBy('piece');
            $rows=DB::table('social_posts')->where(['brand_id'=>$brand,'network'=>'Instagram'])->whereNotNull('dec_piece')
                ->whereIn('state',['Borrador','Planificada'])->whereNull('delivery')->whereNull('sent_at')->whereNull('remote_id')
                ->whereNull('nonce')->whereNull('container_id')->where('slot','>',now(BrandClock::zone($brand)))->orderBy('slot')->lockForUpdate()->get();
            $count=0;
            $skip=[];
            foreach ($rows as $p) {
                if ($r->mode==='first' && (string)$p->id!==$r->input('first')) continue;
                $src=$source->get($p->dec_piece);
                $history=json_decode($p->dec_report??'{}',true);
                if (!$src || !is_array($history) || ($history['status']??'Pendiente')!=='Pendiente' || !empty($history['actual'])
                    || $src['slot']!==$p->slot || $src['text']!==$p->body || $meta->check($p,$live)
                    || hash_file('sha256',Storage::disk('local')->path($p->image))!==$src['hash']) {
                    $skip[]=$p->dec_piece;
                    continue;
                }
                if ($live) DB::table('social_posts')->where('id',$p->id)->whereNull('delivery')->update([
                    'state'=>'Planificada','delivery'=>'En cola','destination'=>$page->instagram,'nonce'=>Str::random(42),
                    'updated_at'=>now(),'result'=>'Campaña de diciembre · Instagram']);
                $count++;
            }
            return back()->with('notice',"Instagram · $count ".($live?'en cola. Consulta Envíos.':'imágenes comprobadas localmente. Sin envíos.').($skip?' Revisa las piezas '.implode(', ',$skip):''));
        });
    }
}
