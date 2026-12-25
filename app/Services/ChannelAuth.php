<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ChannelAuth
{
    public static function ready(string $net, int $brand): bool
    {
        $keys = SocialKeys::read($brand, $net);

        return in_array($net, VideoService::NETWORKS, true) && ! empty($keys['id']) && ! empty($keys['secret']);
    }

    public function redirectUri(string $net): string
    {
        return rtrim(config('app.url'), '/').'/canales/'.$net.'/regreso';
    }

    public function start(string $net, string $state, int $brand, bool $metrics = false): string
    {
        $keys = SocialKeys::read($brand, $net);
        $google = $net === 'YouTube';
        $url = $google ? 'https://accounts.google.com/o/oauth2/v2/auth' : 'https://www.tiktok.com/v2/auth/authorize/';
        $params = $google ? ['client_id' => $keys['id'], 'access_type' => 'offline', 'prompt' => 'consent', 'scope' => 'https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly https://www.googleapis.com/auth/youtube.force-ssl'] : ['client_key' => $keys['id'], 'scope' => 'video.publish'];

        return $url.'?'.http_build_query($params + ['response_type' => 'code', 'redirect_uri' => $this->redirectUri($net), 'state' => $state], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $net, #[\SensitiveParameter] string $code, int $brand, bool $renew = false): array
    {
        if (! self::ready($net, $brand)) {
            throw new RuntimeException;
        }
        $keys = SocialKeys::read($brand, $net);
        $google = $net === 'YouTube';
        $params = $google ? ['client_id' => $keys['id'], 'client_secret' => $keys['secret']] : ['client_key' => $keys['id'], 'client_secret' => $keys['secret']];
        $params += $renew ? ['grant_type' => 'refresh_token', 'refresh_token' => $code] : ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $this->redirectUri($net)];
        $res = Http::withoutRedirecting()->asForm()->timeout(15)->post($google ? 'https://oauth2.googleapis.com/token' : 'https://open.tiktokapis.com/v2/oauth/token/', $params);
        if (! $res->successful() || ! $res->json('access_token')) {
            throw new RuntimeException;
        }

        return $res->json();
    }

    public static function token(object $channel): string
    {
        if (! $channel->expires || $channel->expires > time() + 120) {
            return Crypt::decryptString($channel->secret);
        }

        $flag = "renew-failed:{$channel->brand_id}:{$channel->network}:{$channel->expires}";
        try {
            $token = DB::transaction(function () use ($channel) {
                $fresh = DB::table('channels')->where(['id' => $channel->id, 'account' => $channel->account])->lockForUpdate()->first();
                if (! $fresh) {
                    throw new RuntimeException;
                }
                if (! $fresh->expires || $fresh->expires > time() + 120) {
                    return Crypt::decryptString($fresh->secret);
                }
                if (! $fresh->renewal) {
                    throw new RuntimeException;
                }
                $res = (new self)->exchange($fresh->network, Crypt::decryptString($fresh->renewal), $fresh->brand_id, true);
                DB::table('channels')->where('id', $fresh->id)->update(['secret' => Crypt::encryptString($res['access_token']), 'expires' => time() + (int) ($res['expires_in'] ?? 3600), 'renewal' => isset($res['refresh_token']) ? Crypt::encryptString($res['refresh_token']) : $fresh->renewal, 'updated_at' => now()]);

                return $res['access_token'];
            });
        } catch (\Throwable $e) {
            try {
                Cache::put($flag, true, 86400);
            } catch (\Throwable) {
            }
            throw $e;
        }

        return $token;
    }
}
