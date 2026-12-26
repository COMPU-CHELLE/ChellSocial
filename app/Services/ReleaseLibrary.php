<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

final class ReleaseLibrary
{
    const VERSION = '4.2';

    public static function folder(): string
    {
        return base_path('actualizaciones');
    }

    public static function candidate(?string &$notice = null): ?array
    {
        $dir = self::folder();
        if (is_link($dir)) {
            $notice = 'La carpeta de actualizaciones no admite enlaces simbólicos.';

            return null;
        }
        $packages = [];
        foreach (glob($dir.'/*.zip') ?: [] as $file) {
            if (! preg_match('/^ChellSocial-([0-9]+(?:[.][0-9]+){1,3})[.]zip$/D', basename($file), $matches)) {
                $notice = 'Hay un ZIP con un nombre no reconocido. Usa ChellSocial-X.Y.zip.';

                continue;
            }
            if (version_compare($matches[1], self::VERSION, '>')) {
                $packages[$matches[1]] = $file;
            }
        }
        if (! $packages) {
            return null;
        }
        uksort($packages, fn ($a, $b) => version_compare($a, $b));
        $version = array_key_first($packages);
        if (! class_exists(ZipArchive::class)) {
            $notice = 'Activa la extensión ZIP de PHP en Hostinger.';

            return null;
        }
        try {
            $candidate=$packages[$version];
            if(!is_file(Security31::key())||!is_file($candidate.'.sig')){
                if(is_file(Security31::key())&&!is_file($candidate.'.sig')&&filemtime($candidate)<time()-1800)
                    Security31::alert('Paquete sin firma después de 30 minutos.',$candidate);
                $notice='Falta la firma .zip.sig o la clave pública. La instalación está bloqueada.';
                return null;
            }
            $pkg = Security31::signed($candidate);
            if (($pkg['version'] ?? null) !== $version) {
                throw new \RuntimeException;
            }
            if (($pkg['from'] ?? null) !== self::VERSION) {
                $notice = "La versión $version requiere otra versión de origen. Comprueba el paquete intermedio.";

                return null;
            }

            return $pkg;
        } catch (\Throwable) {
            Security31::alert('Paquete rechazado en actualizaciones.',$packages[$version]);
            $notice = "No se pudo validar ChellSocial-$version.zip. Comprueba que la carga terminó y que el archivo está completo.";

            return null;
        }
    }

    public static function read(string $file, ?string $out = null): array
    {
        if (! is_file($file) || is_link($file) || filesize($file) > 16777216) {
            throw new \RuntimeException;
        }
        $z = new ZipArchive;
        if ($z->open($file, ZipArchive::RDONLY) !== true) {
            throw new \RuntimeException;
        }
        try {
            $seen = [];
            $total = 0;
            if ($z->numFiles > 253) {
                throw new \RuntimeException;
            }
            for ($i = 0; $i < $z->numFiles; $i++) {
                $s = $z->statIndex($i);
                $name = $s['name'];
                $total += $s['size'];
                if (isset($seen[$name]) || $total > 33554432 || $s['size'] > 4194304 || ! preg_match('~^ChellSiguiente/[a-zA-Z0-9_./-]*$~D', $name) || str_contains($name, '..') || str_contains($name, '//')) {
                    throw new \RuntimeException;
                }
                if($s['size']>131072&&$s['size']>max(1,$s['comp_size'])*150)throw new \RuntimeException;
                $seen[$name] = true;
            }
            $take = function ($name) use ($z, $out) {
                $bytes = $z->getFromName('ChellSiguiente/'.$name);
                if (! is_string($bytes)) {
                    throw new \RuntimeException;
                }
                if ($out) {
                    $path = $out.'/'.$name;
                    File::ensureDirectoryExists(dirname($path), 0700);
                    if (file_put_contents($path, $bytes) !== strlen($bytes)) {
                        throw new \RuntimeException;
                    }
                }

                return $bytes;
            };
            $script = $take('instalar.php');
            $manifest = $take('manifest.json');
            $data = json_decode($manifest, true, 16, JSON_THROW_ON_ERROR);
            if (! is_array($data) || ! $data || count($data) > 250 || ! preg_match('~^// ChellRelease (.+)$~m', $script, $m)) {
                throw new \RuntimeException;
            }
            $info = json_decode($m[1], true, 8, JSON_THROW_ON_ERROR);
            $expected=['ChellSiguiente/instalar.php','ChellSiguiente/manifest.json','ChellSiguiente/LEEME.txt'];
            foreach(array_keys($data) as $p)$expected[]='ChellSiguiente/archivos/'.$p;
            if(array_diff(array_keys($seen),$expected))throw new \RuntimeException;
            Security31::checkCode($script);
            $digest = hash('sha256', $script).hash('sha256', $manifest);
            $sections = [];
            foreach ($data as $path => $pair) {
                if (! preg_match('~^(app|routes|resources/views|tests)/[a-zA-Z0-9_./-]+[.]php$~D', $path) || str_contains($path, '..') || str_contains($path, '//') || ! is_array($pair) || ! is_string($pair[1] ?? null)) {
                    throw new \RuntimeException;
                }
                $contents=$take('archivos/'.$path);
                Security31::checkCode($contents);
                $sum = hash('sha256', rtrim(str_replace("\r\n", "\n", $contents)));
                if (! hash_equals($pair[1], $sum)) {
                    throw new \RuntimeException;
                }
                $digest .= $sum;
                $part = explode('/', $path)[0];
                $sections[$part] = ($sections[$part] ?? 0) + 1;
            }

            return ['fingerprint' => hash('sha256', $digest), 'version' => $info['version'] ?? null, 'from' => $info['from'] ?? null, 'notes' => array_slice(array_values(array_filter((array) ($info['notes'] ?? []), fn ($v) => is_string($v) && mb_strlen($v) <= 220)), 0, 12), 'sections' => $sections, 'count' => count($data), 'archive' => basename($file)];
        } finally {
            $z->close();
        }
    }

    public static function stage(array $job): string
    {
        $name = $job['archive'];
        if (! preg_match('/^ChellSocial-[0-9]+(?:[.][0-9]+){1,3}[.]zip$/D', $name) || is_link(self::folder())) {
            throw new \RuntimeException;
        }
        $dir = base_path('.chell-stage-'.bin2hex(random_bytes(12)));
        if (! mkdir($dir, 0700)) {
            throw new \RuntimeException;
        }
        try {
            $pkg = Security31::signed(self::folder().'/'.$name, $dir);
            if (! hash_equals($job['fingerprint'], $pkg['fingerprint']) || $pkg['from'] !== self::VERSION || $pkg['version'] !== $job['version']) {
                throw new \RuntimeException;
            }

            return $dir;
        } catch (\Throwable $e) {
            File::deleteDirectory($dir);
            throw $e;
        }
    }

    public static function remember(array $old, array $next): void
    {
        DB::transaction(function () use ($old, $next) {
            $previous = Platform::get('release.history');
            if ($old) {
                array_unshift($previous, $old);
            }
            foreach ($previous as $record) {
                Platform::put('release.archive.'.sprintf('%012d', $record['at']).'.'.Str::uuid(), $record);
            }
            if ($previous) {
                Platform::put('release.history', []);
            }
            Platform::put('release.status', $next);
        });
    }

    public static function history(): array
    {
        $recent = Platform::get('release.history');
        $last = Platform::get('release.status');
        if ($last) {
            array_unshift($recent, $last);
        }
        $q = DB::table('cs_platform')->where('code', 'like', 'release.archive.%');
        $count = count($recent) + $q->count();
        $pages = max(1, (int) ceil($count / 10));
        $page = min($pages, max(1, request()->integer('historial', 1)));
        $start = ($page - 1) * 10;
        $rows = array_slice($recent, $start, 10);
        if (count($rows) < 10) {
            foreach ($q->orderByDesc('code')->offset(max(0, $start - count($recent)))->limit(10 - count($rows))->pluck('payload') as $value) {
                $rows[] = json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
            }
        }
        $names = DB::table('users')->whereIn('id', array_column($rows, 'actor'))->pluck('name', 'id');
        foreach ($rows as &$row) {
            $row['who'] = $row['who'] ?? $names[$row['actor']] ?? 'Usuario #'.$row['actor'];
            $row['version'] ??= match ($row['fingerprint'] ?? '') {
                '5878c5b86b470d0114f6c70ef99f538f1ee4e13f8035a0987b4d026c5e67a91c' => '2.4',
                'b0f5224c949bc48f767fa25e852c83e61940f46e2fd9791efc8ff96638ed1ec9' => '2.5',
                default => '—'
            };
        }

        return compact('rows','count','pages','page');
    }
}
