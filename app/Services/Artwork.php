<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class Artwork
{
    public function generate(object $brand, string $topic): string
    {
        if (! config('chell.key') || ! config('studio.images')) {
            throw new RuntimeException;
        }
        $info = json_decode($brand->details ?? '{}', true);
        $prompt = 'Crea un diseño social cuadrado para '.$brand->name.'. Color principal '.($info['color'] ?? '#5847d9').'. Ilustración editorial tecnológica. Un título muy corto en español, alto contraste y márgenes amplios. No inventes logotipos, precios o contactos. Tema: '.$topic;
        Launch::usage($brand->id,true);
        $res = Http::withToken(config('chell.key'))->withoutRedirecting()->timeout(160)->post('https://api.openai.com/v1/images/generations', ['model' => config('studio.images'), 'prompt' => $prompt, 'n' => 1, 'size' => '1024x1024']);
        $raw = $res->successful() ? base64_decode((string) $res->json('data.0.b64_json'), true) : false;
        $meta = $raw ? @getimagesizefromstring($raw) : null;
        if (! $meta || $meta[0] !== 1024 || $meta[1] !== 1024 || strlen($raw) > 8388608) {
            throw new RuntimeException;
        }
        $ext = match ($meta['mime']) {
            'image/png' => 'png','image/jpeg' => 'jpg','image/webp' => 'webp',default => throw new RuntimeException
        };
        $path = 'brands/'.$brand->id.'/'.Str::uuid().'.'.$ext;
        (new Pro($brand->id))->quota(strlen($raw));
        if (! Storage::disk('local')->put($path, $raw)) {
            throw new RuntimeException;
        }

        return $path;
    }

    public function attach(object $brand, object $post): bool
    {
        $path = $this->generate($brand, $post->body);
        $saved = DB::table('social_posts')->where(['brand_id' => $brand->id, 'id' => $post->id, 'body' => $post->body, 'state' => 'Borrador'])->whereNull('image')->whereNull('delivery')->whereNull('video_id')->update(['image' => $path, 'updated_at' => now()]);
        if (! $saved) {
            Storage::disk('local')->delete($path);
        }

        return (bool) $saved;
    }
}
