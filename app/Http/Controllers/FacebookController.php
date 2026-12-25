<?php

namespace App\Http\Controllers;

use App\Services\MetaPublisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FacebookController extends Controller
{
    private function guard(int $brand): array
    {
        abort_unless(DB::table('brand_members')->where(['brand_id' => $brand, 'role' => 'Admin', 'user_id' => auth()->id()])->exists(), 403);
        $keys=\App\Services\SocialKeys::read($brand,'Facebook');
        abort_unless($keys['id'] && $keys['secret'] && preg_match('/^v\d+\.\d+$/D', config('delivery.version')), 422);
        return $keys;
    }

    public function start(Request $r, int $brand)
    {
        $keys=$this->guard($brand);
        $page = $r->validate(['page' => 'required|digits_between:1,30'])['page'];
        $state = Str::random(48);
        $r->session()->put('facebook.oauth', ['inbox'=>$r->boolean('inbox'),'brand' => $brand, 'page' => $page, 'user' => auth()->id(), 'until' => time() + 600, 'state' => $state]);
        $params = ['client_id' => $keys['id'], 'redirect_uri' => rtrim(config('app.url'),'/').'/facebook/regreso', 'response_type' => 'code', 'state' => $state];
        if ($keys['config']) {
            $params['config_id'] = $keys['config'];
        } else {
            $params['scope'] = 'pages_show_list,pages_manage_posts,pages_read_engagement,instagram_basic,instagram_content_publish';
            if($r->boolean('inbox'))$params['scope']='pages_show_list,pages_read_engagement,pages_read_user_content,pages_manage_engagement,pages_messaging,instagram_basic,instagram_manage_comments,instagram_manage_messages';
        }

        return redirect()->away('https://www.facebook.com/'.config('delivery.version').'/dialog/oauth?'.http_build_query($params));
    }

    public function finish(Request $r, MetaPublisher $meta)
    {
        $job = $r->session()->pull('facebook.oauth');
        abort_unless($job && $job['user'] === auth()->id() && $job['until'] >= time() && is_string($r->state) && hash_equals($job['state'], $r->state), 403);
        $brand = $job['brand'];
        $page = (string) $job['page'];
        $keys=$this->guard($brand);
        $back = redirect()->route('brand', [$brand, 'page' => 'redes']);
        try {
            if (! $r->filled('code') || ! is_string($r->code)) {
                throw new \RuntimeException;
            }
            $api = Http::asForm()->withoutRedirecting()->timeout(15)->post('https://graph.facebook.com/'.config('delivery.version').'/oauth/access_token', ['client_id' => $keys['id'], 'client_secret' => $keys['secret'], 'redirect_uri' => rtrim(config('app.url'),'/').'/facebook/regreso', 'code' => $r->code]);
            $token = $api->json('access_token');
            if (! $api->successful() || ! $token) {
                throw new \RuntimeException;
            }
            $pageToken = $meta->client($token)->get($page, ['fields' => 'id,name,access_token'])->json('access_token');
            if (! $pageToken) {
                throw new \RuntimeException;
            }
            if(!empty($job['inbox'])){
                $current=DB::table('meta_pages')->where('brand_id',$brand)->first();
                if(!$current||$current->page!==$page||$meta->client($pageToken)->get('me',['fields'=>'id'])->json('id')!==$page)throw new \RuntimeException;
                (new \App\Services\Centro($brand))->put('auth','meta',['page'=>$page,'token'=>$pageToken]);
                return redirect("/empresa/$brand/centro/bandeja")->with('notice','Conexión de bandeja guardada. Consulta los canales para comprobar sus permisos.');
            }
            DB::transaction(function () use ($brand, $page, $meta, $pageToken) {
                $old = DB::table('meta_pages')->where('brand_id', $brand)->lockForUpdate()->first();
                if (! $meta->connect($brand, $page, $pageToken)) {
                    throw new \RuntimeException;
                }
                DB::table('social_credentials')->where(['brand_id'=>$brand,'network'=>'Instagram'])->delete();
                $new = DB::table('meta_pages')->where('brand_id', $brand)->first();
                if (DB::table('social_posts')->where('brand_id', $brand)->whereIn('network', ['Instagram', 'Facebook'])->whereIn('delivery', ['En cola', 'Enviando', 'Esperando', 'Procesando'])->get()->contains(fn ($p) => MetaPublisher::target($p, $new) !== $p->destination)) {
                    throw new \RuntimeException;
                }
            });

            return $back->with('notice', 'Página verificada. La cola se conserva.');
        } catch (\Throwable) {
            return $back->withErrors(['facebook' => 'No se cambió la conexión. Comprueba el ID, los permisos, el retorno y las entregas activas.']);
        }
    }
}
