<?php
namespace App\Services;

use Illuminate\Support\Facades\{Cache,File};
use Symfony\Component\Process\Process;

final class Recovery29
{
    public static function path(array $job):string
    {
        if(!preg_match('/^[a-f0-9]{64}$/D',$job['fingerprint']??''))throw new \RuntimeException;
        return storage_path('app/private/versions/'.$job['fingerprint'].'.zip');
    }

    public static function keep(array $job):void
    {
        $target=self::path($job);
        File::ensureDirectoryExists(dirname($target),0700);
        $tmp=$target.'.'.bin2hex(random_bytes(6));
        try{
            if(!copy(ReleaseLibrary::folder().'/'.basename($job['archive']),$tmp) ||
                Security31::signed($tmp,null,ReleaseLibrary::folder().'/'.basename($job['archive']).'.sig')['fingerprint']!==$job['fingerprint'] || !copy(ReleaseLibrary::folder().'/'.basename($job['archive']).'.sig',$target.'.sig') || !rename($tmp,$target))throw new \RuntimeException;
        }finally{if(is_file($tmp))unlink($tmp);}
    }

    public static function available():array
    {
        $job=Platform::get('release.status');
        if(($job['state']??'')!=='Instalada'||($job['version']??'')!==ReleaseLibrary::VERSION||empty($job['from'])||empty($job['archive']))return [];
        try{$target=self::path($job);
            if(!is_file($target.'.sig')&&is_file(ReleaseLibrary::folder().'/'.basename($job['archive']).'.sig')){
                $source=ReleaseLibrary::folder().'/'.basename($job['archive']).'.sig';
                if(Security31::signed($target,null,$source)['fingerprint']===$job['fingerprint'])copy($source,$target.'.sig');
            }
            return is_file($target)&&is_file($target.'.sig')?$job:[];}catch(\Throwable){return [];}
    }

    public static function queue($r)
    {
        abort_unless(Access28::support(),403);
        $r->validate(['password'=>'required|current_password','confirmed'=>'accepted','target'=>'required|string']);
        return Cache::lock('release.guard',660)->get(function()use($r){
            $old=self::available();
            if(!$old||$old['from']!==$r->target)return back()->withErrors(['restore'=>'La versión disponible cambió.']);
            ReleaseLibrary::remember($old,['rollback'=>true,'state'=>'Pendiente','actor'=>auth()->id(),'who'=>auth()->user()->name,'at'=>time(),'requested'=>time(),'version'=>$old['from'],'from'=>$old['version'],'notes'=>['Restauración de código solicitada por Soporte.']]+$old);
            return back()->with('notice','Restauración solicitada para el siguiente ciclo.');
        })?:back()->withErrors(['restore'=>'Otra operación está en curso.']);
    }

    public static function run(array $job):void
    {
        $dir=base_path('.chell-undo-'.bin2hex(random_bytes(10)));
        try{
            if($job['actor']!==config('studio.superuser')||time()-$job['at']>1800||$job['from']!==ReleaseLibrary::VERSION||!mkdir($dir,0700))throw new \RuntimeException;
            $pkg=Security31::signed(self::path($job),$dir);
            if(!hash_equals($job['fingerprint'],$pkg['fingerprint'])||$pkg['version']!==$job['from']||$pkg['from']!==$job['version'])throw new \RuntimeException;
            $job['phase']='Restaurando código verificado';
            Platform::put('release.status',$job);
            $process=new Process([PHP_BINARY,$dir.'/instalar.php','revertir'],base_path());
            $process->setTimeout(300)->mustRun();
            $job['state']='Restaurada';
            $job['note']='Código restaurado. Se conservaron los datos.';
        }catch(\Throwable){
            $job['state']='Revisar restauración';
            $job['note']='Comprueba el respaldo y los cambios locales antes de continuar.';
        }finally{
            if(is_dir($dir))File::deleteDirectory($dir);
            $job['at']=time();
            Platform::put('release.status',$job);
        }
    }
}
