<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Throwable;

class MetaPublisher
{
    public const TZ = 'America/Bogota';

    public function client(string $token)
    {
        $v = config('delivery.version');
        if (! preg_match('/^v[0-9]+\.[0-9]+$/D', $v)) {
            throw new RuntimeException;
        }

        return Http::baseUrl("https://graph.facebook.com/$v/")->withoutRedirecting()->withToken($token)->connectTimeout(6)->timeout(25);
    }

    public function connect(int $brand, string $page, #[\SensitiveParameter] string $token): bool
    {
        $api = $this->client($token);
        $me = $api->get('me', ['fields' => 'id,name']);
        if (! $me->successful() || $me->json('id') !== $page || ! $me->json('name')) {
            return false;
        }
        $ig = $api->get($page, ['fields' => 'instagram_business_account'])->json('instagram_business_account.id');
        DB::table('meta_pages')->updateOrInsert(['brand_id' => $brand], ['page' => $page, 'name' => $me->json('name'), 'instagram' => is_string($ig) && ctype_digit($ig) ? $ig : null, 'secret' => Crypt::encryptString($token), 'created_at' => now(), 'updated_at' => now()]);

        return true;
    }

    public static function revision(object $p): string
    {
        return hash('sha256', serialize([$p->id, $p->slot, $p->body, $p->image, $p->headline ?? null, $p->video_id ?? null, $p->network, $p->state]));
    }

    public static function target(object $p, ?object $connection): ?string
    {
        return match ($p->network) {
            'Facebook' => $connection?->page,'Instagram' => $connection?->instagram,default => null
        };
    }

    public function check(object $p, bool $live): ?string
    {
        if (in_array($p->network, VideoService::NETWORKS)) {
            return (new VideoService)->check($p);
        }
        if ($p->network==='LinkedIn' && (!trim($p->body)||mb_strlen($p->body)>3000||!empty($p->video_id))) return 'LinkedIn admite texto de hasta 3000 caracteres e imagen opcional.';
        if (! in_array($p->network, ['Facebook', 'Instagram','LinkedIn'])) {
            return 'Red no compatible.';
        }
        if ($p->network === 'Instagram') {
            if (! $p->image) {
                return 'Instagram requiere una imagen.';
            }
            if (mb_strlen($p->body) > 2200) {
                return 'Acorta el texto de Instagram a 2200 caracteres.';
            }
            if ($live) {
                $url = config('app.url');
                $host = parse_url($url, PHP_URL_HOST);
                if (! $host || parse_url($url, PHP_URL_SCHEME) !== 'https' || ! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) || str_ends_with($host, '.local')) {
                    return 'Instagram necesita APP_URL con dominio HTTPS público.';
                }
            }
        }
        if ($p->image) {
            $disk = Storage::disk('local');
            if (! $disk->exists($p->image)) {
                return 'No se encuentra el archivo.';
            }
            $s = @getimagesize($disk->path($p->image));
            if (! $s || $s[0] * $s[1] > 16000000 || $s[0] < 1 || $s[1] < 1 || $disk->size($p->image) > 8 * 1024 * 1024) {
                return 'Imagen inválida o demasiado grande.';
            }
            if ($p->network === 'Instagram' && ($s[0] / $s[1] < 0.8 || $s[0] / $s[1] > 1.91)) {
                return 'Usa una imagen entre 4:5 y 1.91:1.';
            }
            if ($live && ! function_exists('imagecreatefromstring')) {
                return 'Habilita GD en el PHP del servidor.';
            }
        }

        return null;
    }

    public function jpeg(object $p): string
    {
        if ($this->check($p, true)) {
            throw new RuntimeException;
        }
        $im = imagecreatefromstring(Storage::disk('local')->get($p->image));
        if (! $im) {
            throw new RuntimeException;
        }
        $width = min(1440, imagesx($im));
        $height = max(1, (int) round(imagesy($im) * $width / imagesx($im)));
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, 0xFFFFFF);
        imagecopyresampled($canvas, $im, 0, 0, 0, 0, $width, $height, imagesx($im), imagesy($im));
        ob_start();
        try {
            if (! imagejpeg($canvas, null, 91)) {
                throw new RuntimeException;
            }

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function tick(): int
    {
        $now = now(self::TZ);
        $table = DB::table('social_posts');
        (clone $table)->whereIn('delivery', ['Enviando', 'Procesando'])->where('updated_at', '<', now()->subMinutes(10))->update(['delivery' => 'Revisar', 'result' => 'Proceso interrumpido. Verifica la red antes de reintentar.']);
        $due = collect();
        foreach ((clone $table)->whereIn('delivery', ['Simular', 'En cola', 'Esperando'])->distinct()->pluck('brand_id') as $bid) {
            $local = now(BrandClock::zone($bid));
            $due = $due->concat((clone $table)->where('brand_id', $bid)->whereIn('delivery', ['Simular', 'En cola', 'Esperando'])->where('slot', '<=', $local)->orderBy('slot')->limit(50)->get());
        }
        $count = 0;
        foreach ($due as $p) {
            $now = now(BrandClock::zone($p->brand_id));
            $row = DB::table('social_posts')->where('id', $p->id)->where('nonce', $p->nonce);
            $working = $p->delivery === 'Esperando' ? 'Procesando' : 'Enviando';
            if (! (clone $row)->where('delivery', $p->delivery)->update(['delivery' => $working, 'updated_at' => now()])) {
                continue;
            }
            $count++;
            $finish = function ($state, $message, $extra = []) use ($row, $working) {
                (clone $row)->where('delivery', $working)->update($extra + ['delivery' => $state, 'result' => $message, 'updated_at' => now()]);
            };
            try {
                if ($p->slot < $now->copy()->subMinutes(30)->format('Y-m-d H:i:s')) {
                    $finish('Revisar', 'Fuera de la ventana de 30 minutos.');

                    continue;
                }
                $brand = DB::table('brands')->find($p->brand_id);
                if (! $brand || $brand->suspended || ($brand->paid_until && $brand->paid_until < $now->toDateString())) {
                    $finish('Revisar', 'Empresa suspendida o plan vencido.');

                    continue;
                }
                if ($p->delivery === 'Simular') {
                    $finish('Simulada', 'Prueba local completada sin contactar a la red.');

                    continue;
                }
                if ($p->network==='LinkedIn'){
                    (new LinkedChannel($p->brand_id))->publish($p,$finish);
                    continue;
                }
                if (in_array($p->network, VideoService::NETWORKS)) {
                    (new VideoService)->send($p, $finish);

                    continue;
                }
                $page = DB::table('meta_pages')->where('brand_id', $p->brand_id)->first();
                if (data_get(json_decode($p->preferences ?? '{}', true), 'automatic') && ! DailyDrafts::automatic($p->brand_id, $p->network, (string) $p->destination, substr($p->slot, 0, 10))) {
                    $finish('Revisar', 'Autorización automática desactivada o vencida.');

                    continue;
                }
                if (! config('delivery.live') || ! $page || ! $p->destination || self::target($p, $page) !== $p->destination) {
                    $finish('Revisar', 'Envío desactivado o cuenta modificada.');

                    continue;
                }
                if ($error = $this->check($p, true)) {
                    $finish('Revisar', $error);

                    continue;
                }
                $http = $this->client(SocialKeys::pageToken($page,$p->network));
                $dest = $p->destination;
                if ($p->network === 'Facebook') {
                    $res = $p->image ? $http->attach('source', $this->jpeg($p), 'post.jpg')->post("$dest/photos", ['message' => $p->body]) : $http->asForm()->post("$dest/feed", ['message' => $p->body]);
                } elseif (! $p->container_id) {
                    $url = rtrim(config('app.url'),'/').URL::temporarySignedRoute('meta.image', now()->addMinutes(35), ['id' => $p->id, 'nonce' => $p->nonce], false);
                    $res = $http->asForm()->post("$dest/media", ['image_url' => $url, 'caption' => $p->body]);
                    if ($res->successful() && ctype_digit((string) $res->json('id'))) {
                        $finish('Esperando', 'Meta procesa la imagen.', ['container_id' => $res->json('id')]);

                        continue;
                    }
                } else {
                    $check = $http->get($p->container_id, ['fields' => 'status_code']);
                    $status = $check->json('status_code');
                    if ($status === 'IN_PROGRESS') {
                        $finish('Esperando', 'Meta procesa la imagen.');

                        continue;
                    }
                    if ($status !== 'FINISHED') {
                        $finish('Revisar', 'Estado de contenedor no confirmado. Comprueba Instagram.');

                        continue;
                    }
                    $res = $http->asForm()->post("$dest/media_publish", ['creation_id' => $p->container_id]);
                }
                $id = $res->json('post_id') ?: $res->json('id');
                if ($res->successful() && $id && preg_match('/^[0-9_]+$/D', (string) $id)) {
                    $finish('Publicada', 'Meta confirmó la publicación.', ['remote_id' => $id, 'sent_at' => now()]);
                } else {
                    $finish('Revisar', 'Sin confirmación de Meta. HTTP '.$res->status().' · Código '.(int) $res->json('error.code').'. Comprueba la cuenta.');
                }
            } catch (Throwable) {
                $finish('Revisar', 'No se pudo confirmar el resultado. Verifica el destino antes de reintentar.');
            }
        }

        return $count;
    }
}
