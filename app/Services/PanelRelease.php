<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

final class PanelRelease
{
    public static function inspect(): ?array
    {
        $dir = base_path('ChellSiguiente');
        if (! is_dir($dir) || is_link($dir)) {
            return null;
        }
        $manifest = $dir.'/manifest.json';
        $entry = $dir.'/instalar.php';
        if (! is_file($manifest) || ! is_file($entry) || is_link($entry) || is_link($manifest) || is_link($dir.'/archivos')) {
            return null;
        }
        $list = json_decode(file_get_contents($manifest), true);
        if (! is_array($list) || ! $list || count($list) > 250) {
            return null;
        }
        $digest = hash_file('sha256', $entry).hash_file('sha256', $manifest);
        foreach ($list as $path => $pair) {
            if (! preg_match('~^(app|routes|resources/views|tests)/[a-zA-Z0-9_./-]+\.php$~D', $path) || str_contains($path, '..') || ! is_array($pair) || ! is_string($pair[1] ?? null)) {
                return null;
            }
            $file = $dir.'/archivos/'.$path;
            if (! is_file($file) || realpath($file) !== $file) {
                return null;
            }
            $sum = hash('sha256', rtrim(str_replace("\r\n", "\n", file_get_contents($file))));
            if (! hash_equals($pair[1], $sum)) {
                return null;
            }
            $digest .= $sum;
        }

        return ['fingerprint' => hash('sha256', $digest), 'count' => count($list)];
    }

    public static function queue($request)
    {
        abort_unless(auth()->id() === config('studio.superuser'), 403);
        $v = $request->validate(['fingerprint' => 'required|string|size:64', 'confirm' => 'accepted', 'password' => 'required|current_password']);
        $pkg = self::inspect();
        if (! $pkg || ! hash_equals($pkg['fingerprint'], $v['fingerprint'])) {
            return back()->withErrors(['update' => 'Paquete modificado o incompleto. Vuelve a comprobarlo.']);
        }

        return Cache::lock('release.guard', 660)->get(function () use ($pkg) {
            $old = Platform::get('release.status');
            if (in_array($old['state'] ?? '', ['Pendiente', 'Instalando']) || (($old['state'] ?? '') === 'Instalada' && $old['fingerprint'] === $pkg['fingerprint'])) {
                return back()->withErrors(['update' => 'Ya hay una actualización pendiente o aplicada.']);
            }
            Platform::put('release.status', $pkg + ['at' => time(), 'state' => 'Pendiente', 'actor' => auth()->id()]);

            return back()->with('notice', 'Actualización programada para el siguiente ciclo del servidor.');
        }) ?: back()->withErrors(['update' => 'Actualización en curso.']);
    }

    public static function run(): void
    {
        if (PHP_SAPI !== 'cli' || ! Schema::hasTable('cs_platform')) {
            return;
        }
        $job = Platform::get('release.status');
        if (($job['state'] ?? '') !== 'Pendiente') {
            return;
        }
        Cache::lock('release.guard', 660)->get(function () {
            $job = Platform::get('release.status');
            if (($job['state'] ?? '') !== 'Pendiente') {
                return;
            }
            $job['state'] = 'Instalando';
            Platform::put('release.status', $job);
            try {
                $pkg = self::inspect();
                if (! $pkg || ! hash_equals($job['fingerprint'], $pkg['fingerprint']) || $job['actor'] !== config('studio.superuser') || time() - $job['at'] > 1800) {
                    throw new \RuntimeException;
                }
                $process = new Process([PHP_BINARY, base_path('ChellSiguiente/instalar.php')], base_path());
                $process->setTimeout(300);
                $process->mustRun();
                $job['state'] = 'Instalada';
            } catch (\Throwable) {
                $job['state'] = 'Revisar paquete, programador y respaldo';
            }
            $job['at'] = time();
            Platform::put('release.status',$job);
        });
    }
}
