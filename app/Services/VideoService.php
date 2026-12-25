<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VideoService
{
    public const NETWORKS = ['YouTube', 'TikTok'];

    const TT = 'https://open.tiktokapis.com/v2/post/publish/';

    public static function enabled($net): bool
    {
        return in_array($net, self::NETWORKS, true) && config('studio.'.strtolower($net));
    }

    public static function channel($brand, $net)
    {
        return DB::table('channels')->where(['brand_id' => $brand, 'network' => $net])->first();
    }

    private function auth(#[\SensitiveParameter] string $token)
    {
        return Http::withToken($token)->timeout(75)->connectTimeout(8)->withoutRedirecting();
    }

    public function identify($net, #[\SensitiveParameter] string $token): array
    {
        if ($net === 'YouTube') {
            $item = $this->auth($token)->get('https://www.googleapis.com/youtube/v3/channels', ['part' => 'snippet', 'mine' => 'true'])->json('items.0');
            if (empty($item['id'])) {
                throw new RuntimeException;
            }

            return [$item['id'], $item['snippet']['title'], ['privacy_level_options' => ['private', 'unlisted', 'public']]];
        }
        if ($net !== 'TikTok') {
            throw new RuntimeException;
        }
        $res = $this->auth($token)->withBody('{}', 'application/json')->post(self::TT.'creator_info/query/');
        $d = $res->json('data');
        if (! $res->successful() || empty($d['creator_username']) || empty($d['privacy_level_options'])) {
            throw new RuntimeException;
        }

        return [$d['creator_username'], $d['creator_nickname'] ?? $d['creator_username'], $d];
    }

    public function connect(int $brand, string $net, #[\SensitiveParameter] string $token, #[\SensitiveParameter] array $oauth = [], ?array $job = null): string
    {
        [$account,$label,$options] = $this->identify($net, $token);
        DB::transaction(function () use ($brand, $net, $account, $label, $options, $oauth, $token, $job) {
            Renewal::lock($brand); Platform::capacity($brand,[$net]);
            $old = DB::table('channels')->where(['brand_id' => $brand, 'network' => $net])->lockForUpdate()->first();
            if ($job !== null && (! array_key_exists('expected', $job) || $job['expected'] !== $old?->account || ($old && $old->account !== $account))) {
                throw new Renewal('La cuenta no coincide con la conexión original. Vuelve a Redes y elige la misma cuenta.');
            }
            Renewal::check($brand, $net, $old?->account, $account);
            $same = $old && $old->account === $account;
            if ($net === 'TikTok') {
                $prior = $same ? (json_decode($old->options, true)['open_id'] ?? null) : null;
                $id = $oauth['open_id'] ?? null;
                if ($prior && $id !== $prior) {
                    throw new Renewal('TikTok devolvió otro identificador. Se conserva la conexión local.');
                }
                if ($job !== null) {
                    if (! $id || empty($oauth['refresh_token']) || ! in_array('video.publish', preg_split('/[,\s]+/', $oauth['scope'] ?? ''), true)) {
                        throw new Renewal('TikTok no confirmó la identidad o el permiso de publicación. Revisa la autorización.');
                    }
                    if (! $prior && empty($job['legacy']) && Renewal::jobs($brand, $net)->exists()) {
                        throw new Renewal(Renewal::WARNING);
                    }
                }
                if ($id) {
                    $options['open_id'] = $id;
                }
            } elseif (isset($oauth['scope']) && ! preg_match('~https://www.googleapis.com/auth/youtube(?:\.upload|\.force-ssl)?(?: |$)~', $oauth['scope'])) {
                throw new Renewal('YouTube no confirmó el permiso de publicación.');
            }
            if ($net==='YouTube') {
                $options['comments_scope']=isset($oauth['scope']) ? in_array('https://www.googleapis.com/auth/youtube.force-ssl',preg_split('/\s+/',trim($oauth['scope'])),true) : null;
            }
            DB::table('channels')->updateOrInsert(['brand_id' => $brand, 'network' => $net], ['account' => $account, 'label' => $label, 'secret' => Crypt::encryptString($token), 'renewal' => isset($oauth['refresh_token']) ? Crypt::encryptString($oauth['refresh_token']) : ($same ? $old->renewal : null), 'expires' => isset($oauth['expires_in']) ? time() + (int) $oauth['expires_in'] : null, 'options' => json_encode($options, JSON_THROW_ON_ERROR), 'created_at' => $old?->created_at ?? now(), 'updated_at' => now()]);
        });

        return $label;
    }

    public static function file($p)
    {
        return DB::table('brand_files')->where(['brand_id' => $p->brand_id, 'video' => true, 'id' => $p->video_id])->first();
    }

    public function check($p): ?string
    {
        $file = self::file($p);
        if (! $file || ! Storage::disk('local')->exists($file->path)) {
            return 'Selecciona un video MP4 de tu biblioteca.';
        }
        $disk = Storage::disk('local');
        if ($disk->mimeType($file->path) !== 'video/mp4' || $disk->size($file->path) > 20 * 1024 * 1024) {
            return 'Usa MP4 de hasta 20 MB.';
        }
        if ($p->network === 'YouTube' && (! $p->headline || mb_strlen($p->headline) > 100 || strpbrk($p->headline.$p->body, '<>') !== false || strlen($p->body) > 5000)) {
            return 'YouTube requiere título, sin signos < o > y descripción de hasta 5000 bytes.';
        }
        if ($p->network === 'TikTok' && mb_strlen($p->body) > 2200) {
            return 'Reduce la descripción a 2200 caracteres.';
        }

        return null;
    }

    public function send($p, callable $finish): void
    {
        if ($p->network !== 'TikTok') {
            $this->deliver($p, $finish);

            return;
        }
        $stage = 'validación local';
        try {
            $this->deliver($p, $finish, $stage);
        } catch (\Throwable $e) {
            $finish('Revisar', "TikTok · $stage · sin confirmar. Comprueba el destino antes de reintentar.");
        }
    }

    private function reportTikTok($finish, $stage, $res): void
    {
        $code = $res->json('data.fail_reason') ?? $res->json('error.code');
        $detail = is_string($code) && $code !== 'ok' && preg_match('/^[a-zA-Z0-9_.-]{1,65}$/D', $code) ? " · $code" : '';
        $finish('Revisar', "TikTok · $stage · HTTP ".$res->status().$detail.' · revisa el destino.');
    }

    private function deliver($p, callable $finish, &$stage = null): void
    {
        $c = self::channel($p->brand_id, $p->network);
        if (! $c || ! self::enabled($p->network) || $c->account !== $p->destination || $this->check($p)) {
            throw new RuntimeException;
        }
        $stage = 'credencial';
        $token = ChannelAuth::token($c);
        $stage = 'preferencias';
        $prefs = json_decode($p->preferences, true, flags: JSON_THROW_ON_ERROR);
        if ($p->network === 'TikTok' && $p->container_id) {
            $stage = 'estado';
            $res = $this->auth($token)->post(self::TT.'status/fetch/', ['publish_id' => $p->container_id]);
            $data = $res->json('data');
            $state = $data['status'] ?? '';
            if ($state === 'PUBLISH_COMPLETE') {
                $id = $data['publicaly_available_post_id'][0] ?? $data['publicly_available_post_id'][0] ?? null;
                $finish('Publicada', 'TikTok confirmó el proceso. Referencia '.$p->container_id, ['remote_id' => $id, 'sent_at' => now()]);

                return;
            }
            if (in_array($state, ['PROCESSING_UPLOAD', 'PROCESSING_DOWNLOAD'])) {
                $finish('Esperando', 'TikTok procesa el video.');

                return;
            }
            $this->reportTikTok($finish, $stage, $res);

            return;
        }
        $stage = 'cuenta y privacidad';
        [$id,,$options] = $this->identify($p->network, $token);
        if ($id !== $c->account || ! in_array($prefs['privacy'], $options['privacy_level_options'], true)) {
            throw new RuntimeException;
        }
        $stage = 'archivo local';
        $path = Storage::disk('local')->path(self::file($p)->path);
        $size = filesize($path);
        if ($p->network === 'YouTube') {
            $status = ['privacyStatus' => $prefs['privacy'], 'selfDeclaredMadeForKids' => $prefs['kids'] === 'yes', 'containsSyntheticMedia' => ! empty($prefs['synthetic'])];
            $res = $this->auth($token)->withHeaders(['X-Upload-Content-Length' => (string) $size, 'X-Upload-Content-Type' => 'video/mp4'])->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', ['snippet' => ['title' => $p->headline, 'description' => $p->body], 'status' => $status]);
            $url = $res->header('Location');
            if (! $res->successful() || ! preg_match('~^https://(?:www|upload|youtube)\.googleapis\.com/~i', $url)) {
                throw new RuntimeException;
            }
            $res = $this->auth($token)->withBody(fopen($path, 'rb'), 'video/mp4')->put($url);
            if (! $res->successful() || ! $res->json('id')) {
                throw new RuntimeException;
            }
            $finish('Publicada', 'YouTube recibió el video. Visibilidad: '.($res->json('status.privacyStatus') ?? 'por verificar').'. Revisa su procesamiento en Studio.', ['remote_id' => $res->json('id'), 'sent_at' => now()]);

            return;
        }
        $info = ['title' => $p->body, 'privacy_level' => $prefs['privacy'], 'brand_organic_toggle' => ! empty($prefs['own']), 'brand_content_toggle' => ! empty($prefs['partner']), 'is_aigc' => ! empty($prefs['synthetic'])];
        foreach (['comment', 'duet', 'stitch'] as $k) {
            $info['disable_'.$k] = ! empty($options[$k.'_disabled']) || empty($prefs[$k]);
        }
        $stage = 'inicio de carga';
        $res = $this->auth($token)->post(self::TT.'video/init/', ['post_info' => $info, 'source_info' => ['source' => 'FILE_UPLOAD', 'video_size' => $size, 'chunk_size' => $size, 'total_chunk_count' => 1]]);
        $url = $res->json('data.upload_url');
        $reference = $res->json('data.publish_id');
        if (! $res->successful() || ! is_string($reference) || $reference === '') {
            $this->reportTikTok($finish, $stage, $res);

            return;
        }
        $stage = 'guardar referencia antes de subir';
        $saved = DB::table('social_posts')->where('id', $p->id)->where('brand_id', $p->brand_id)
            ->where('network', 'TikTok')->where('nonce', $p->nonce)->where('delivery', 'Enviando')
            ->whereNull('container_id')->update(['container_id' => $reference, 'updated_at' => now()]);
        if ($saved !== 1) {
            throw new RuntimeException;
        }
        $stage = 'validación de URL de carga';
        if (! is_string($url) || ! preg_match('~^https://[a-z0-9.-]+\.tiktokapis\.com/~i', $url)) {
            throw new RuntimeException;
        }
        $stage = 'transferencia MP4';
        $file = fopen($path, 'rb');
        if (! $file) {
            throw new RuntimeException;
        }
        try {
            $upload = Http::withoutRedirecting()->timeout(90)->withHeaders(['Content-Range' => 'bytes 0-'.($size - 1).'/'.$size, 'Content-Length' => (string) $size])->withBody($file, 'video/mp4')->put($url);
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
        if (! $upload->successful()) {
            $this->reportTikTok($finish, $stage, $upload);

            return;
        }
        $finish('Esperando', 'TikTok recibió el video.', ['container_id' => $reference]);
    }
}
