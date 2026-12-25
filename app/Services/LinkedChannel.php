<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LinkedChannel extends Centro
{
    public function __construct(int $brand = 0)
    {
        parent::__construct($brand);
    }

    const API = 'https://api.linkedin.com/rest/';

    public static function callback()
    {
        return rtrim(config('app.url'), '/').'/linkedin/regreso';
    }

    public function active()
    {
        return $this->rows('linkedin')->get('active');
    }

    public function pending()
    {
        return DB::table('social_posts')->where(['brand_id' => $this->brand, 'network' => 'LinkedIn'])->whereIn('delivery', ['En cola', 'Enviando', 'Esperando', 'Procesando'])->exists();
    }

    public static function guard($id)
    {
        $b = DB::table('brands')->join('brand_members', 'brands.id', '=', 'brand_members.brand_id')->where(['brands.id' => $id, 'user_id' => auth()->id(), 'role' => 'Admin'])->first();
        abort_unless($b && ! $b->suspended && (! $b->paid_until || $b->paid_until >= now(BrandClock::zone($id))->toDateString()), 403);
    }

    public static function start(Request $r, int $brand)
    {
        self::guard($brand);
        $c = new self($brand);
        if ($r->input('mode') === 'unlink') {
            $removed = DB::transaction(function () use ($brand, $c) {
                Renewal::lock($brand);
                if ($c->pending()) {
                    return false;
                }
                $c->query('linkedin')->delete();

                return true;
            });
            if (! $removed) {
                return back()->withErrors(['li' => Renewal::WARNING]);
            }
            $r->session()->forget('li.oauth');

            return back()->with('notice', 'Conexión de LinkedIn eliminada de ChellSocial.');
        }
        $keys=SocialKeys::read($brand,'LinkedIn');
        $client=$keys['id']; $secret=$keys['secret'];
        $org = $r->input('org');
        if ($org === '') {
            $org = null;
        }
        if (! is_string($client) || ! preg_match('/^[a-zA-Z0-9_-]{3,100}$/D', $client) || ! is_string($secret) || strlen($secret) < 5 || strlen($secret) > 512 || ($org !== null && (! is_string($org) || ! preg_match('/^[1-9][0-9]{0,19}$/D', $org)))) {
            return back()->withErrors(['li' => 'Verifica la organización o consulta al administrador de la plataforma.']);
        }
        $state = Str::random(48);
        $scope = 'openid profile '.($org ? 'w_organization_social' : 'w_member_social');
        if ($r->boolean('read')) {
            $scope .= $org ? ' r_organization_social_feed' : ' r_member_social_feed';
        }
        $until = time() + 600;
        $user = auth()->id();
        $c->put('linkedin', 'pending', compact('client', 'secret', 'state', 'org', 'scope', 'until', 'user'));
        $r->session()->put('li.oauth', compact('brand', 'state', 'user'));

        return redirect()->away('https://www.linkedin.com/oauth/v2/authorization?'.http_build_query(['response_type' => 'code', 'client_id' => $client, 'redirect_uri' => self::callback(), 'scope' => $scope, 'state' => $state], '', '&', PHP_QUERY_RFC3986));
    }

    public static function finish(Request $r)
    {
        $job = $r->session()->pull('li.oauth');
        abort_unless($job && auth()->id() === $job['user'] && is_string($r->state) && hash_equals($job['state'], $r->state), 403);
        $brand = $job['brand'];
        self::guard($brand);
        $c = new self($brand);
        $p = $c->rows('linkedin')->get('pending');
        abort_unless($p && $p['state'] === $job['state'] && $p['until'] >= time() && $p['user'] === auth()->id(), 403);
        $c->query('linkedin')->where('code', 'pending')->delete();
        $back = redirect("/empresa/$brand?page=redes");
        try {
            if (! is_string($r->code) || ! $r->filled('code')) {
                throw new \RuntimeException;
            }
            $a = Http::asForm()->withoutRedirecting()->timeout(12)->post('https://www.linkedin.com/oauth/v2/accessToken', ['grant_type' => 'authorization_code', 'code' => $r->code, 'redirect_uri' => self::callback(), 'client_id' => $p['client'], 'client_secret' => $p['secret']])->throw()->json();
            $token = $a['access_token'];
            $expires = time() + (int) $a['expires_in'];
            $me = Http::withToken($token)->withoutRedirecting()->timeout(8)->get('https://api.linkedin.com/v2/userinfo')->throw()->json();
            if (empty($me['sub']) || $expires <= time()) {
                throw new \RuntimeException;
            }
            $account = $p['org'] ? 'urn:li:organization:'.$p['org'] : 'urn:li:person:'.$me['sub'];
            $label = ($p['org'] ? 'Organización #'.$p['org'].' · ' : 'Perfil · ').($me['name'] ?? $me['sub']);
            $read = str_contains($p['scope'], ' r_');
            DB::transaction(function () use ($c, $account, $label, $token, $expires, $read) {
                Renewal::lock($c->brand); Platform::capacity($c->brand,['LinkedIn']);
                Renewal::check($c->brand, 'LinkedIn', $c->active()['account'] ?? null, $account);
                $c->put('linkedin', 'active', compact('account', 'label', 'token', 'expires', 'read'));
            });

            return $back->with('notice', 'LinkedIn conectado. Revisa el destino antes de autorizar cada envío.');
        } catch (Renewal $e) {
            return $back->withErrors(['li' => $e->getMessage()]);
        } catch (\Throwable) {
            return $back->withErrors(['li' => 'LinkedIn no confirmó la conexión. Verifica el retorno, productos habilitados y permisos solicitados.']);
        }
    }

    public function api($account)
    {
        $a = $this->active();
        if (! $a || $account !== $a['account'] || $a['expires'] <= time()) {
            throw new \RuntimeException;
        }

        return Http::withToken($a['token'])->withHeaders(['LinkedIn-Version' => '202605', 'X-Restli-Protocol-Version' => '2.0.0'])->withoutRedirecting()->timeout(10)->connectTimeout(3);
    }

    public function publish($p, $finish)
    {
        $prefs = json_decode($p->preferences ?? '{}', true);
        if (! config('delivery.live') || empty($prefs['linkedin']) || ($prefs['revision'] ?? null) !== MetaPublisher::revision($p) || (new MetaPublisher)->check($p, true)) {
            $finish('Revisar', 'Revisa la autorización y el contenido para LinkedIn.');

            return;
        }
        $author = $p->destination;
        $payload = ['author' => $author, 'commentary' => strtr($p->body, array_combine(str_split('\\|{}@[]()<>#*_~'), array_map(fn ($ch) => '\\'.$ch, str_split('\\|{}@[]()<>#*_~')))), 'visibility' => 'PUBLIC', 'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []], 'lifecycleState' => 'PUBLISHED', 'isReshareDisabledByAuthor' => false];
        if ($p->image) {
            $bytes = (new MetaPublisher)->jpeg($p);
            $v = $this->api($author)->post(self::API.'images?action=initializeUpload', ['initializeUploadRequest' => ['owner' => $author]])->throw()->json('value');
            if (! preg_match('~^https://www\.linkedin\.com/dms-uploads/~D', $v['uploadUrl']) || ! str_starts_with($v['image'], 'urn:li:image:')) {
                throw new \RuntimeException;
            }
            Http::withToken($this->active()['token'])->withoutRedirecting()->timeout(15)->withBody($bytes, 'image/jpeg')->put($v['uploadUrl'])->throw();
            $payload['content'] = ['media' => ['id' => $v['image']]];
        }
        $res = $this->api($author)->post(self::API.'posts', $payload);
        $id = $res->header('x-restli-id');
        if ($res->status() === 201 && $id) {
            $finish('Publicada', 'LinkedIn confirmó la publicación.', ['remote_id' => $id, 'sent_at' => now()]);
        } else {
            $finish('Revisar', 'LinkedIn HTTP '.$res->status().'. Comprueba el destino antes de reenviar.');
        }
    }

    public function measure($p)
    {
        if (empty($this->active()['read'])) {
            return [];
        }
        $d = $this->api($p->destination)->get(self::API.'socialMetadata/'.rawurlencode($p->remote_id))->throw()->json();

        return ['comments' => data_get($d, 'commentSummary.count'), 'likes' => isset($d['reactionSummaries']) ? collect($d['reactionSummaries'])->sum('count') : null];
    }

    public function comments($p, $box)
    {
        if (empty($this->active()['read'])) {
            return 0;
        }
        $rows = $this->api($p->destination)->get(self::API.'socialActions/'.rawurlencode($p->remote_id).'/comments', ['count' => 50])->throw()->json('elements');
        $count = 0;
        foreach ($rows ?? [] as $v) {
            if ($v['actor'] === $p->destination) {
                continue;
            }
            $count += $box->ingest('LinkedIn', 'Comentario', $v['id'], null, 'Usuario de LinkedIn', $v['message']['text'] ?? null, gmdate('c', (int) ($v['created']['time'] / 1000)), $v['id'], $p->destination, 'https://www.linkedin.com/feed/update/'.rawurlencode($p->remote_id).'/');
        }

        return $count;
    }
}
