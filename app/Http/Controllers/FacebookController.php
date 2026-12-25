<?php

namespace App\Http\Controllers;

use App\Services\Centro;
use App\Services\MetaPublisher;
use App\Services\Platform;
use App\Services\Renewal;
use App\Services\SocialKeys;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FacebookController extends Controller
{
    private function guard(int $brand): array
    {
        abort_unless(DB::table('brand_members')->where(['brand_id' => $brand, 'role' => 'Admin', 'user_id' => auth()->id()])->exists(), 403);
        $keys = SocialKeys::read($brand, 'Facebook');
        abort_unless($keys['id'] && $keys['secret'] && preg_match('/^v\d+\.\d+$/D', config('delivery.version')), 422);

        return $keys;
    }

    public function start(Request $r, int $brand)
    {
        $keys = $this->guard($brand);
        $page = $r->validate(['page' => 'nullable|digits_between:1,30'])['page'] ?? null;
        if (! $page && ! $r->boolean('inbox')) {
            $page = DB::table('meta_pages')->where('brand_id', $brand)->value('page');
        }
        abort_if(! $page && $r->boolean('inbox'), 422);
        $r->session()->forget('facebook.choice');
        if ((Renewal::jobs($brand, 'Facebook')->exists() || Renewal::jobs($brand, 'Instagram')->exists()) && DB::table('meta_pages')->where('brand_id', $brand)->value('page') !== (string) $page) {
            return back()->withErrors(['facebook' => Renewal::WARNING]);
        }
        $state = Str::random(48);
        $r->session()->put('facebook.oauth', ['inbox' => $r->boolean('inbox'), 'brand' => $brand, 'page' => $page, 'user' => auth()->id(), 'until' => time() + 600, 'state' => $state]);
        $params = ['client_id' => $keys['id'], 'redirect_uri' => rtrim(config('app.url'), '/').'/facebook/regreso', 'response_type' => 'code', 'state' => $state];
        if ($keys['config']) {
            $params['config_id'] = $keys['config'];
        } else {
            $params['scope'] = 'pages_show_list,pages_manage_posts,pages_read_engagement,instagram_basic,instagram_content_publish';
            if ($r->boolean('inbox')) {
                $params['scope'] = 'pages_show_list,pages_read_engagement,pages_read_user_content,pages_manage_engagement,pages_messaging,instagram_basic,instagram_manage_comments,instagram_manage_messages';
            }
            if ($r->boolean('inbox') && $r->boolean('insights')) {
                $params['scope'] .= ',instagram_manage_insights,read_insights';
            }
        }

        return redirect()->away('https://www.facebook.com/'.config('delivery.version').'/dialog/oauth?'.http_build_query($params));
    }

    public function finish(Request $r, MetaPublisher $meta)
    {
        $job = $r->session()->pull('facebook.oauth');
        abort_unless($job && $job['user'] === auth()->id() && $job['until'] >= time() && is_string($r->state) && hash_equals($job['state'], $r->state), 403);
        $brand = $job['brand'];
        $page = (string) $job['page'];
        $keys = $this->guard($brand);
        $back = redirect()->route('brand', [$brand, 'page' => 'redes']);
        try {
            if (! $r->filled('code') || ! is_string($r->code)) {
                throw new \RuntimeException;
            }
            $api = Http::asForm()->withoutRedirecting()->timeout(15)->post('https://graph.facebook.com/'.config('delivery.version').'/oauth/access_token', ['client_id' => $keys['id'], 'client_secret' => $keys['secret'], 'redirect_uri' => rtrim(config('app.url'), '/').'/facebook/regreso', 'code' => $r->code]);
            $token = $api->json('access_token');
            if (! $api->successful() || ! $token) {
                throw new \RuntimeException;
            }
            if (! $page && ! $job['inbox']) {
                $pages = $meta->client($token)->get('me/accounts', ['fields' => 'id,name', 'limit' => 100])->throw()->json('data');
                $options = [];
                foreach ($pages as $p) {
                    if (ctype_digit((string) ($p['id'] ?? ''))) {
                        $options[$p['id']] = $p['name'] ?? $p['id'];
                    }
                }
                if (! $options) {
                    return $back->withErrors(['facebook' => 'Meta no devolvió páginas. Comprueba tus permisos de administración.']);
                }
                $r->session()->put('facebook.choice', ['brand' => $brand, 'user' => auth()->id(), 'until' => time() + 300, 'options' => $options, 'token' => Crypt::encryptString($token)]);

                return $back;
            }

            return $this->link($brand, $page, $token, $job, $meta);
        } catch (\Throwable) {
            return $back->withErrors(['facebook' => 'Meta no confirmó el acceso. Vuelve a conectar.']);
        }
    }

    public function choose(Request $r, MetaPublisher $meta)
    {
        $job = $r->session()->pull('facebook.choice');
        $page = $r->input('page');
        abort_unless($job && $job['user'] === auth()->id() && $job['until'] >= time() && is_string($page) && isset($job['options'][$page]), 403);
        $this->guard($job['brand']);

        return $this->link($job['brand'], $page, Crypt::decryptString($job['token']), [], $meta);
    }

    public function unlink(Request $r, int $brand)
    {
        abort_unless(DB::table('brand_members')->where(['brand_id' => $brand, 'user_id' => auth()->id(), 'role' => 'Admin'])->exists(), 403);
        try {
            DB::transaction(function () use ($brand) {
                Renewal::lock($brand);
                foreach (['Facebook', 'Instagram'] as $net) {
                    Renewal::check($brand, $net, null, null);
                }
                DB::table('meta_pages')->where('brand_id', $brand)->delete();
                DB::table('social_credentials')->where(['brand_id' => $brand, 'network' => 'Instagram'])->delete();
                (new Centro($brand))->query('auth')->where('code', 'meta')->delete();
            });
            $r->session()->forget(['facebook.choice', 'facebook.oauth']);

            return back()->with('notice', 'Facebook, Instagram y bandeja desvinculados localmente.');
        } catch (Renewal $e) {
            return back()->withErrors(['facebook' => $e->getMessage()]);
        }
    }

    private function link($brand, $page, #[\SensitiveParameter] $token, $job, $meta)
    {
        $back = redirect()->route('brand', [$brand, 'page' => 'redes']);
        try {
            $pageToken = $meta->client($token)->get($page, ['fields' => 'id,name,access_token'])->json('access_token');
            if (! $pageToken) {
                throw new \RuntimeException;
            }
            if (! empty($job['inbox'])) {
                $current = DB::table('meta_pages')->where('brand_id', $brand)->first();
                if (! $current || $current->page !== $page || $meta->client($pageToken)->get('me', ['fields' => 'id'])->json('id') !== $page) {
                    throw new \RuntimeException;
                }
                (new Centro($brand))->put('auth', 'meta', ['page' => $page, 'token' => $pageToken]);

                return redirect("/empresa/$brand/centro/bandeja")->with('notice', 'Conexión de bandeja guardada. Consulta los canales para comprobar sus permisos.');
            }
            DB::transaction(function () use ($brand, $page, $meta, $pageToken) {
                Renewal::lock($brand);
                $old = DB::table('meta_pages')->where('brand_id', $brand)->lockForUpdate()->first();
                if ($old && $old->page!==$page) throw new Renewal('Desconecta la página anterior antes de cambiar de cuenta.');
                Platform::capacity($brand, ['Facebook']);
                if (! $meta->connect($brand, $page, $pageToken)) {
                    throw new \RuntimeException;
                }
                $new = DB::table('meta_pages')->where('brand_id', $brand)->first();
                if (! $old?->instagram && $new->instagram) {
                    DB::table('meta_pages')->where('brand_id', $brand)->update(['instagram' => null]);
                    try {
                        Platform::capacity($brand, ['Instagram']);
                        DB::table('meta_pages')->where('brand_id', $brand)->update(['instagram' => $new->instagram]);
                    } catch (Renewal) {
                        $new->instagram = null;
                    }
                }
                if ($old?->page !== $new->page) {
                    (new Centro($brand))->query('auth')->where('code', 'meta')->delete();
                }
                Renewal::check($brand, 'Facebook', $old?->page, $new->page);
                Renewal::check($brand, 'Instagram', $old?->instagram, $new->instagram);
                if ($old?->page !== $new->page || $old?->instagram !== $new->instagram) {
                    if (Renewal::jobs($brand, 'Facebook')->exists() || Renewal::jobs($brand, 'Instagram')->exists()) {
                        throw new Renewal(Renewal::WARNING);
                    }
                    if ($old?->page === $new->page && $old?->instagram && ! $new->instagram) {
                        throw new Renewal('Meta no confirmó la cuenta de Instagram. Se conservan las conexiones anteriores.');
                    }
                    DB::table('social_credentials')->where(['brand_id' => $brand, 'network' => 'Instagram'])->delete();
                }
            });

            return $back->with('notice', 'Página verificada. La cola se conserva.');
        } catch (Renewal $e) {
            return $back->withErrors(['facebook' => $e->getMessage()]);
        } catch (\Throwable) {
            return $back->withErrors(['facebook' => 'No se cambió la conexión. Comprueba el ID, los permisos, el retorno y las entregas activas.']);
        }
    }
}
