<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

final class PanelRelease
{
    public static function inspect(?string &$notice = null): ?array
    {
        $archive = ReleaseLibrary::candidate($notice);
        if ($archive || $notice) {
            return $archive;
        }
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
        $entryText = file_get_contents($entry);
        $digest = hash('sha256', $entryText).hash_file('sha256', $manifest);
        $info = [];
        if (preg_match('~^// ChellRelease (.+)$~m', $entryText, $match)) {
            $meta = json_decode(trim($match[1]), true);
            if (is_array($meta) && is_string($meta['version'] ?? null) && preg_match('/^[0-9]+(?:[.][0-9]+){1,3}$/D', $meta['version'])) {
                $info['version'] = $meta['version'];
                $info['notes'] = array_values(array_slice(array_filter((array) ($meta['notes'] ?? []), fn ($v) => is_string($v) && mb_strlen($v) <= 220), 0, 12));
            }
        }
        if (isset($info['version']) && version_compare($info['version'], ReleaseLibrary::VERSION, '<')) {
            return null;
        }
        $sections = [];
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
            $part = explode('/', $path)[0];
            $sections[$part] = ($sections[$part] ?? 0) + 1;
        }

        return ['fingerprint' => hash('sha256', $digest), 'count' => count($list), 'sections' => $sections] + $info;
    }

    public static function panel()
    {
        $pkg = self::inspect($notice);
        $job = Platform::get('release.status');
        $state = $job['state'] ?? '';
        $busy = in_array($state, ['Pendiente', 'Instalando'], true);
        $same = $pkg && ($job['fingerprint'] ?? null) === $pkg['fingerprint'];
        $done = ($same || ! $pkg) && $state === 'Instalada';
        $stale = $busy && time() - ($job['started'] ?? $job['at'] ?? time()) > ($state === 'Pendiente' ? 300 : 360);
        $ticket = null;
        if ($pkg && ! $busy && ! $done) {
            $ticket = hash_hmac('sha256', $pkg['fingerprint'], session()->token());
        }

        return compact('notice', 'pkg', 'job', 'state', 'busy', 'same', 'done', 'stale', 'ticket');
    }

    public static function cancel()
    {
        abort_unless(auth()->id() === config('studio.superuser'), 403);

        return Cache::lock('release.guard', 660)->get(function () {
            $job = Platform::get('release.status');
            if (($job['state'] ?? '') !== 'Pendiente') {
                return back()->withErrors(['update' => 'La solicitud ya no está pendiente.']);
            }
            $job['state'] = 'Cancelada';
            $job['at'] = time();
            Platform::put('release.status', $job);

            return back()->with('notice', 'Solicitud cancelada antes de iniciar.');
        }) ?: back()->withErrors(['update' => 'La instalación está en curso.']);
    }

    public static function queue($request)
    {
        abort_unless(auth()->id() === config('studio.superuser'), 403);
        $v = $request->validate(['ticket' => 'required|string|size:64', 'confirm' => 'accepted', 'password' => 'required|current_password']);
        $pkg = self::inspect();
        if (! $pkg || ! hash_equals(hash_hmac('sha256', $pkg['fingerprint'], session()->token()), $v['ticket'])) {
            return back()->withErrors(['update' => 'Paquete modificado o incompleto. Vuelve a comprobarlo.']);
        }

        return Cache::lock('release.guard', 660)->get(function () use ($pkg) {
            $old = Platform::get('release.status');
            if (in_array($old['state'] ?? '', ['Pendiente', 'Instalando']) || (($old['state'] ?? '') === 'Instalada' && $old['fingerprint'] === $pkg['fingerprint'])) {
                return back()->withErrors(['update' => 'Ya hay una actualización pendiente o aplicada.']);
            }
            ReleaseLibrary::remember($old, $pkg + ['at' => time(), 'requested' => time(), 'state' => 'Pendiente', 'actor' => auth()->id(), 'who' => auth()->user()->name]);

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
            $job['started'] = time();
            $job['state'] = 'Instalando';
            $job['phase'] = 'Verificando archivos';
            Platform::put('release.status', $job);
            try {
                $pkg = self::inspect();
                if (! $pkg || ! hash_equals($job['fingerprint'], $pkg['fingerprint']) || $job['actor'] !== config('studio.superuser') || time() - $job['at'] > 1800) {
                    throw new \RuntimeException;
                }
                if (! function_exists('proc_open')) {
                    $job['note'] = 'PHP CLI no dispone de proc_open.';
                    throw new \RuntimeException;
                }
                $job['phase'] = 'Aplicando cambios';
                Platform::put('release.status', $job);
                $stage = isset($job['archive']) ? ReleaseLibrary::stage($job) : null;
                $process = new Process([PHP_BINARY, ($stage ?? base_path('ChellSiguiente')).'/instalar.php'], base_path());
                $process->setTimeout(300);
                $process->mustRun();
                $job['state'] = 'Instalada';
            } catch (\Throwable) {
                $job['state'] = 'Revisar paquete, programador y respaldo';
                $job['note'] ??= isset($process) ? 'El instalador no confirmó el resultado. Comprueba los archivos antes de reintentar.' : 'Comprueba la huella, el usuario y el plazo de 30 minutos.';
            } finally {
                if (! empty($stage)) {
                    File::deleteDirectory($stage);
                }
            }
            $job['at'] = time();
            Platform::put('release.status', $job);
        });
    }
}
