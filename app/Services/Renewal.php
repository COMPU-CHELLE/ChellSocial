<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class Renewal extends \RuntimeException
{
    public const WARNING = 'Hay envíos pendientes. Solo puedes renovar la misma cuenta. Se conservan la conexión local y la cola.';

    public static function lock(int $brand): void
    {
        DB::table('brands')->where('id', $brand)->lockForUpdate()->first();
    }

    public static function jobs(int $brand, string $net)
    {
        return DB::table('social_posts')->where(['brand_id' => $brand, 'network' => $net])->whereIn('delivery', ['En cola', 'Enviando', 'Esperando', 'Procesando']);
    }

    public static function check(int $brand, string $net, ?string $old, ?string $new): void
    {
        foreach (self::jobs($brand, $net)->lockForUpdate()->get(['destination']) as $p) {
            if (! $new || $new !== $old || $new !== $p->destination) {
                throw new self(self::WARNING);
            }
        }
    }
}
