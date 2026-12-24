<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class BrandClock
{
    public static function zone(int $id): string
    {
        $zone = json_decode(DB::table('brands')->where('id', $id)->value('details') ?? '{}', true)['timezone'] ?? '';

        return in_array($zone, timezone_identifiers_list(), true) ? $zone : MetaPublisher::TZ;
    }

    public static function zones(): array
    {
        $list = [];
        foreach (timezone_identifiers_list() as $zone) {
            $country = (new \DateTimeZone($zone))->getLocation()['country_code'] ?? '';
            $label = class_exists(\Locale::class) && $country ? \Locale::getDisplayRegion('es_'.$country, 'es') : $country;
            $list[$zone] = $label.' · '.str_replace('_', ' ', $zone);
        }
        asort($list);

        return $list;
    }

    public static function color($file): string
    {
        $im = imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $im) {
            throw ValidationException::withMessages(['mark' => 'Imagen no válida.']);
        }
        $bins = [];
        for ($x = 0; $x < imagesx($im); $x += max(1, intdiv(imagesx($im), 64))) {
            for ($y = 0; $y < imagesy($im); $y += max(1, intdiv(imagesy($im), 64))) {
                $c = imagecolorsforindex($im, imagecolorat($im, $x, $y));
                if ($c['alpha'] > 60) {
                    continue;
                }
                $rgb = [$c['red'], $c['green'], $c['blue']];
                if (max($rgb) - min($rgb) < 32) {
                    continue;
                }
                $k = sprintf('#%02x%02x%02x', ...array_map(fn ($v) => min(255, 16 + 32 * intdiv($v, 32)), $rgb));
                $bins[$k] = ($bins[$k] ?? 0) + 1;
            }
        }
        arsort($bins);

        return array_key_first($bins) ?? '#475569';
    }
}
