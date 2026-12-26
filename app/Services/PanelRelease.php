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
        return ReleaseLibrary::candidate($notice);
    }

    public static function panel()
    {
        $job = Platform::get('release.status');
        $notice=null;
        $pkg = in_array($job['state']??'',['Pendiente','Instalando'])?null:self::inspect($notice);
        $state = $job['state'] ?? '';
        $busy = in_array($state, ['Pendiente', 'Instalando'], true);
        $same = $pkg && ($job['fingerprint'] ?? null) === $pkg['fingerprint'];
        $done = ($same || ! $pkg) && $state === 'Instalada';
        $stale = $busy && time() - ($job['started'] ?? $job['scheduled'] ?? $job['at'] ?? time()) > ($state === 'Pendiente' ? 300 : 360);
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
        $v = $request->validate(['scheduled'=>'required|date_format:Y-m-d\TH:i','ticket' => 'required|string|size:64', 'confirm' => 'accepted', 'password' => 'required|current_password']);
        $scheduled=\Carbon\CarbonImmutable::createFromFormat('!Y-m-d\TH:i',$v['scheduled'],'America/Bogota')->timestamp;
        if($scheduled<time()+300||$scheduled>time()+90*86400)return back()->withErrors(['scheduled'=>'Programa entre 5 minutos y 90 días de antelación.']);
        $pkg = self::inspect();
        if (! $pkg || ! hash_equals(hash_hmac('sha256', $pkg['fingerprint'], session()->token()), $v['ticket'])) {
            return back()->withErrors(['update' => 'Paquete modificado o incompleto. Vuelve a comprobarlo.']);
        }

        return Cache::lock('release.guard', 660)->get(function () use ($pkg,$scheduled) {
            $old = Platform::get('release.status');
            if (in_array($old['state'] ?? '', ['Pendiente', 'Instalando']) || (($old['state'] ?? '') === 'Instalada' && $old['fingerprint'] === $pkg['fingerprint'])) {
                return back()->withErrors(['update' => 'Ya hay una actualización pendiente o aplicada.']);
            }
            ReleaseLibrary::remember($old, $pkg + ['scheduled'=>$scheduled,'at' => time(), 'requested' => time(), 'state' => 'Pendiente', 'actor' => auth()->id(), 'who' => auth()->user()->name]);

            return back()->with('notice', 'Aviso publicado para todas las empresas. El servidor iniciará la actualización en la fecha indicada.');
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
            if(empty($job['rollback'])&&time()<($job['scheduled']??0))return;
            $job['started'] = time();
            $job['state'] = 'Instalando';
            if(!empty($job['rollback'])){
                Recovery29::run($job);
                return;
            }
            $job['phase'] = 'Verificando archivos';
            Platform::put('release.status', $job);
            try {
                $pkg = self::inspect();
                if (! $pkg || ! hash_equals($job['fingerprint'], $pkg['fingerprint']) || $job['actor'] !== config('studio.superuser') || empty($job['scheduled']) || time() - $job['scheduled'] > 1800) {
                    throw new \RuntimeException;
                }
                if (! function_exists('proc_open')) {
                    $job['note'] = 'PHP CLI no dispone de proc_open.';
                    throw new \RuntimeException;
                }
                $job['phase'] = 'Aplicando cambios';
                Platform::put('release.status', $job);
                $stage = ReleaseLibrary::stage($job);
                if($stage)Recovery29::keep($job);
                $job['phase']='Verificando copia privada de los datos';
                Platform::put('release.status',$job);
                $job['snapshot']=Snapshot30::create();
                $job['phase']='Instalando código';
                Platform::put('release.status',$job);
                $signed=Security31::signed(Recovery29::path($job),$stage);
                if(!hash_equals($job['fingerprint'],$signed['fingerprint']))throw new \RuntimeException;
                $manifest=json_decode(file_get_contents($stage.'/manifest.json'),true,16,JSON_THROW_ON_ERROR);
                $process = new Process([PHP_BINARY, $stage.'/instalar.php'], base_path());
                $process->setTimeout(300);
                $process->mustRun();
                foreach($manifest as $path=>$pair){
                    if(str_starts_with($path,'tests/')&&!is_file(base_path('tests/Feature/DecemberTest.php')))continue;
                    if(!is_file(base_path($path))||hash('sha256',rtrim(str_replace("\r\n","\n",file_get_contents(base_path($path)))))!==$pair[1])throw new \RuntimeException;
                }
                $check=new Process([PHP_BINARY,'-r','require "vendor/autoload.php"; echo App\\Services\\ReleaseLibrary::VERSION;'],base_path());
                if(trim($check->setTimeout(20)->mustRun()->getOutput())!==$job['version'])throw new \RuntimeException;
                $job['state'] = 'Instalada';
            } catch (\Throwable) {
                Security31::alert('Actualización sin confirmar. Revisa el paquete, la fecha y el respaldo.');
                $job['state'] = 'Revisar paquete, programador y respaldo';
                $job['note'] ??= isset($process) ? 'El instalador no confirmó el resultado. Comprueba los archivos antes de reintentar.' : 'Revisa la firma, el respaldo, el usuario y el plazo de 30 minutos desde la hora prevista.';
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
