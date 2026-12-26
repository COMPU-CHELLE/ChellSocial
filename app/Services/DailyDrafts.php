<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class DailyDrafts
{
    public function run(): string
    {
        $brand = (int) config('delivery.draft_brand');
        $network = config('delivery.draft_network');
        if (! $brand || ! in_array($network, ['Facebook', 'Instagram'])) {
            return 'Automatización IA desactivada o incompleta.';
        }
        $company = DB::table('brands')->find($brand);
        if (! $company || $company->suspended || ($company->paid_until && $company->paid_until < now(BrandClock::zone($brand))->toDateString()) || ! DB::table('brand_members')->where('brand_id', $brand)->where('user_id', config('chell.admin'))->where('role', 'Admin')->exists()) {
            return 'Falta un administrador autorizado.';
        }
        $info = json_decode($company->details ?? '{}', true);
        $provider = $info['writer'] ?? 'OpenAI';
        if (! Writer::ready($provider)) {
            return 'Faltan la clave o el modelo de IA.';
        }
        if (empty($info['services'])) {
            return 'Completa los servicios en Empresa.';
        }
        $day = now(BrandClock::zone($brand))->addDay()->toDateString();
        $hours = collect($info['hours'] ?? ['08:00', '11:00', '14:00'])->reject(fn ($time) => DB::table('social_posts')->where('brand_id', $brand)->where('network', $network)->where('slot', "$day $time:00")->exists())->values();
        if ($hours->isEmpty()) {
            return 'No quedan horarios libres.';
        }
        $key = ['brand_id' => $brand, 'day' => $day, 'network' => $network];
        if (! DB::table('draft_runs')->insertOrIgnore($key + ['created_at' => now(), 'updated_at' => now(), 'result' => 'Iniciada'])) {
            return 'Ya se intentó este lote.';
        }
        $result = 'No se creó contenido. Revisa la conexión y la configuración de IA.';
        try {
            Launch::usage($brand,true);
            $text = Writer::text($provider, [
                'model' => config('chell.model'), 'store' => false, 'max_output_tokens' => 3200,
                'instructions' => 'Devuelve únicamente un arreglo JSON de textos, uno por horario, en el mismo orden. Escribe en español colombiano. Alterna consejos, oferta de servicios e interacción. Máximo 500 caracteres por texto. No inventes precios, promesas, fechas comerciales ni testimonios.',
                'input' => json_encode([$company->name, $info['services'], $network, $day, $hours->all()], JSON_UNESCAPED_UNICODE)]);
            $content = ['text' => $text];
            $texts = json_decode($content['text'] ?? '', true);
            if (is_array($texts) && array_is_list($texts) && count($texts) === $hours->count() && collect($texts)->every(fn ($v) => is_string($v) && trim($v) !== '' && mb_strlen($v) <= 2200) && count(array_unique($texts)) === count($texts)) {
                $ids = [];
                $count = DB::transaction(function () use (&$ids, $hours, $texts, $network, $day, $brand) {
                    $n = 0;
                    foreach ($hours as $i => $time) {
                        $added = DB::table('social_posts')->insertOrIgnore(['brand_id' => $brand, 'network' => $network, 'slot' => "$day $time:00", 'body' => $texts[$i], 'state' => 'Borrador', 'created_at' => now(), 'updated_at' => now()]);
                        if ($added) {
                            $n++;
                            $ids[$i] = DB::table('social_posts')->where(['brand_id' => $brand, 'network' => $network, 'slot' => "$day $time:00"])->value('id');
                        }
                    }

                    return $n;
                });
                $result = "Borradores creados: $count.";
                if (config('studio.daily_images') && config('studio.images')) {
                    $made = 0;
                    foreach ($ids as $id) {
                        try {
                            $p = DB::table('social_posts')->find($id);
                            if ($p) {
                                $made += (int) (new Artwork)->attach($company, $p);
                            }
                        } catch (Throwable) {
                            break;
                        }
                    }
                    $result .= " Imágenes: $made de $count.";
                }
                $queued = $this->authorizeGenerated($ids, $texts, $brand, $network, $day);
                if ($queued) {
                    $result .= " En cola: $queued.";
                }
            }
        } catch (Throwable) {
        }
        DB::table('draft_runs')->where($key)->update(['result' => $result, 'updated_at' => now()]);

        return $result;
    }

    public static function automatic(int $brand, string $net, string $dest, string $day): bool
    {
        $until = config('studio.auto_until');

        return config('delivery.live') && $brand === (int) config('delivery.draft_brand') && $net === config('delivery.draft_network') && $dest !== '' && (string) config('studio.auto_target') === $dest && is_string($until) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $until) && $day <= $until && $day >= now(BrandClock::zone($brand))->toDateString() && DB::table('brand_members')->where(['user_id' => config('chell.admin'), 'brand_id' => $brand, 'role' => 'Admin'])->exists();
    }

    private function authorizeGenerated(array $ids, array $texts, int $brand, string $net, string $day): int
    {
        $meta = new MetaPublisher;
        $connection = DB::table('meta_pages')->where('brand_id', $brand)->first();
        $count = 0;
        foreach ($ids as $i => $id) {
            $post = DB::table('social_posts')->where(['id' => $id, 'brand_id' => $brand, 'network' => $net])->first();
            if (! $post || $post->body !== $texts[$i] || $post->video_id || $post->delivery || $post->state !== 'Borrador' || substr($post->slot, 0, 10) !== $day) {
                continue;
            }
            $dest = $meta::target($post, $connection);
            if (! $dest || ! self::automatic($brand, $net, $dest, $day) || $meta->check($post, true) || (config('studio.daily_images') && ! $post->image)) {
                continue;
            }
            $count += DB::table('social_posts')->where(['id' => $id, 'state' => 'Borrador', 'network' => $net, 'body' => $post->body, 'slot' => $post->slot, 'image' => $post->image])->whereNull('delivery')->whereNull('video_id')->update(['delivery' => 'En cola', 'state' => 'Planificada', 'nonce' => Str::random(42), 'destination' => $dest, 'preferences' => '{"automatic":true}', 'result' => 'Lote diario autorizado por configuración.', 'updated_at' => now()]);
        }

        return $count;
    }
}
