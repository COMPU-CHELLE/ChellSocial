<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

final class Writer
{
    public static function ready(string $provider): bool
    {
        return $provider === 'Claude' ? config('chell.claude_key') && config('chell.claude_model') : config('chell.key') && config('chell.model');
    }

    public static function text(string $provider, array $data): ?string
    {
        if (! self::ready($provider)) {
            return null;
        }
        if ($provider === 'Claude') {
            $r = Http::withoutRedirecting()->withHeaders(['x-api-key' => config('chell.claude_key'), 'anthropic-version' => '2023-06-01'])->timeout(50)->post('https://api.anthropic.com/v1/messages', [
                'model' => config('chell.claude_model'), 'max_tokens' => $data['max_output_tokens'], 'system' => $data['instructions'], 'messages' => [['role' => 'user', 'content' => $data['input']]]]);

            return $r->successful() ? collect($r->json('content'))->firstWhere('type', 'text')['text'] ?? null : null;
        }
        $r = Http::withToken(config('chell.key'))->withoutRedirecting()->timeout(50)->post('https://api.openai.com/v1/responses', $data);

        return $r->successful() ? collect($r->json('output'))->pluck('content')->flatten(1)->firstWhere('type', 'output_text')['text'] ?? null : null;
    }
}
