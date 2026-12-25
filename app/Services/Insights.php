<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class Insights
{
    public function refresh(object $p): bool
    {
        if ((! $p->remote_id && ! ($p->network === 'TikTok' && ! empty($p->container_id))) || $p->delivery !== 'Publicada') {
            return false;
        }
        $id = $p->remote_id;
        if ($p->network === 'LinkedIn') {
            $values = (new LinkedChannel($p->brand_id))->measure($p);
        } elseif (in_array($p->network, VideoService::NETWORKS)) {
            $c = VideoService::channel($p->brand_id, $p->network);
            if (! $c || $c->account !== $p->destination) {
                return false;
            }
            $client = Http::withToken(ChannelAuth::token($c))->withoutRedirecting()->timeout(10);
            if ($p->network === 'YouTube') {
                $stats = $client->get('https://www.googleapis.com/youtube/v3/videos', ['part' => 'statistics', 'id' => $id])->json('items.0.statistics');
                $values = ['views' => $stats['viewCount'] ?? null, 'likes' => $stats['likeCount'] ?? null, 'comments' => $stats['commentCount'] ?? null];
            } else {
                if (! $id) {
                    $status = $client->timeout(5)->post(VideoService::TT.'status/fetch/', ['publish_id' => $p->container_id])->json('data');
                    $ids = $status['publicaly_available_post_id'] ?? $status['publicly_available_post_id'] ?? [];
                    if (count($ids) !== 1 || ! ctype_digit((string) $ids[0])) {
                        return false;
                    }
                    $id = (string) $ids[0];
                }
                $stats = $client->post('https://open.tiktokapis.com/v2/video/query/?fields=id,view_count,like_count,comment_count,share_count', ['filters' => ['video_ids' => [(string) $id]]])->json('data.videos.0');
                if ((string) ($stats['id'] ?? '') !== (string) $id) {
                    return false;
                }
                if (! $p->remote_id) {
                    DB::table('social_posts')->where('id', $p->id)->where('brand_id', $p->brand_id)->where('container_id', $p->container_id)->whereNull('remote_id')->update(['remote_id' => $id]);
                }
                $values = ['views' => $stats['view_count'] ?? null, 'likes' => $stats['like_count'] ?? null, 'comments' => $stats['comment_count'] ?? null, 'shares' => $stats['share_count'] ?? null];
            }
        } else {
            $page = DB::table('meta_pages')->where('brand_id', $p->brand_id)->first();
            if (! $page || MetaPublisher::target($p, $page) !== $p->destination) {
                return false;
            }
            $ig = $p->network === 'Instagram';
            $client = $ig ? (new MetaPublisher)->client(SocialKeys::pageToken($page, $p->network)) : (new Bandeja($p->brand_id))->client($page, 'Facebook');
            $stats = $client->timeout(6)->get($id, ['fields' => $ig ? 'like_count,comments_count' : 'reactions.limit(0).summary(true),comments.limit(0).summary(true),shares'])->json();
            $values = $ig ? ['likes' => $stats['like_count'] ?? null, 'comments' => $stats['comments_count'] ?? null] : ['likes' => data_get($stats, 'reactions.summary.total_count'), 'comments' => data_get($stats, 'comments.summary.total_count'), 'shares' => data_get($stats, 'shares.count')];
            // Statistics permissions are independent from basic counts.
            try {
                $api = (new Bandeja($p->brand_id))->client($page, $p->network)->timeout(4);
                $map = $ig ? ['reach' => 'reach', 'views' => 'views', 'shares' => 'shares'] : ['post_media_view' => 'views', 'post_total_media_view_unique' => 'reach'];
                $res = $api->get($id.'/insights', ['metric' => implode(',', array_keys($map))]);
                if ($ig && $res->status() === 400 && (int) $res->json('error.code') === 100) {
                    $res = $api->get($id.'/insights', ['metric' => 'reach,views']);
                }
                foreach ($res->json('data') ?? [] as $item) {
                    $field = $map[$item['name'] ?? ''] ?? null;
                    $value = $item['values'][0]['value'] ?? $item['total_value']['value'] ?? null;
                    if ($field && is_numeric($value)) {
                        $values[$field] = $value;
                    }
                }
            } catch (\Throwable) {
            }
        }
        $values = array_filter($values, 'is_numeric');
        if (! $values) {
            return false;
        }
        $values['checked'] = now(BrandClock::zone($p->brand_id))->format('Y-m-d H:i');
        DB::table('social_posts')->where('id', $p->id)->update(['metrics' => json_encode($values + (json_decode($p->metrics ?? '{}', true) ?: []))]);

        return true;
    }
}
