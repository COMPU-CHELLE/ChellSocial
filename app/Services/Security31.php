<?php
namespace App\Services;

use Illuminate\Support\Facades\{Cache,File,Mail};
use Symfony\Component\Process\Process;

final class Security31
{
    public static function key():string
    {
        return storage_path('app/private/releases-public.pem');
    }

    public static function alert(string $reason,?string $path=null):void
    {
        try{
            $id=bin2hex(random_bytes(10));
            $held=false;
            if($path&&is_file($path)&&!is_link($path)&&filesize($path)<=16777216){
                $dir=storage_path('app/private/quarantine');
                File::ensureDirectoryExists($dir,0700);
                if(!is_link($dir)&&count(glob($dir.'/*.blocked')?:[])<8){
                    $held=@rename($path,$dir.'/'.$id.'.blocked');
                    if($held&&is_file($path.'.sig')&&!is_link($path.'.sig'))@unlink($path.'.sig');
                }
            }
            $events=Platform::get('security31');
            array_unshift($events,['reason'=>$reason,'time'=>time(),'held'=>$held,'id'=>$id]);
            Platform::put('security31',array_slice($events,0,50));
            if(config('mail.default')==='smtp'&&Cache::add('sec31.mail',true,300)){
                $to=\App\Models\User::find(config('studio.superuser'))?->email;
                if($to)Mail::raw('Revisa Soporte y Seguridad. '.$reason,fn($m)=>$m->to($to)->subject('ChellSocial · Alerta de seguridad'));
            }
        }catch(\Throwable $e){report($e);}
    }

    public static function antivirus(string $file):void
    {
        $bin=storage_path('app/private/clamav.enabled');
        if(!is_file($bin))return;
        $p=new Process(['/usr/bin/clamscan','--no-summary','--',$file]);
        $p->setTimeout(30)->mustRun();
    }

    public static function signed(string $file,?string $out=null,?string $signature=null):array
    {
        $key=self::key();
        $sig=$signature??$file.'.sig';
        if(!is_file($file)||filesize($file)>16777216||is_link($file)||!is_file($key)||is_link($key)||!is_file($sig)||is_link($sig)||filesize($sig)>4096)throw new \RuntimeException;
        $bytes=file_get_contents($file);
        if(!$bytes||openssl_verify($bytes,file_get_contents($sig),file_get_contents($key),OPENSSL_ALGO_SHA256)!==1)throw new \RuntimeException;
        $tmp=tempnam(storage_path('app/private'),'verify-');
        if(!$tmp)throw new \RuntimeException;
        try{
            if(file_put_contents($tmp,$bytes)!==strlen($bytes))throw new \RuntimeException;
            if($out||$signature)self::antivirus($tmp);
            $info=ReleaseLibrary::read($tmp,$out);
            $info['archive']=basename($file);
            return $info;
        }finally{@unlink($tmp);}
    }

    public static function checkCode(string $src):void
    {
        foreach(token_get_all($src) as $t){
            if(is_array($t)&&($t[0]===T_EVAL||in_array(strtolower(ltrim($t[1],'\\')),['shell_exec','passthru','popen','assert_options'],true)&&in_array($t[0],[T_STRING,T_NAME_FULLY_QUALIFIED],true)))throw new \RuntimeException;
        }
    }

    public static function integrity():int
    {
        $job=Platform::get('release.status');
        if(($job['state']??'')!=='Instalada'||($job['version']??'')!==ReleaseLibrary::VERSION)throw new \RuntimeException;
        $dir=storage_path('app/private/check-'.bin2hex(random_bytes(12)));
        File::ensureDirectoryExists($dir,0700);
        try{
            $pkg=self::signed(Recovery29::path($job),$dir);
            if(!hash_equals($job['fingerprint'],$pkg['fingerprint']))throw new \RuntimeException;
            $count=0;
            foreach(json_decode(file_get_contents($dir.'/manifest.json'),true,16,JSON_THROW_ON_ERROR) as $path=>$pair){
                if(str_starts_with($path,'tests/')&&!is_file(base_path('tests/Feature/DecemberTest.php')))continue;
                $full=base_path($path);
                if(!is_file($full)||is_link($full)||hash('sha256',rtrim(str_replace("\r\n","\n",file_get_contents($full))))!==$pair[1])throw new \RuntimeException;
                $count++;
            }
            return $count;
        }finally{File::deleteDirectory($dir);}
    }

    public static function media($r):void
    {
        foreach(['file','image','mark','photo','foto'] as $field){
            if(!$r->hasFile($field))continue;
            $f=$r->file($field);
            try{
                if(is_array($f)||!$f->isValid()||$f->getSize()>20971520)throw new \RuntimeException;
                $ext=strtolower($f->getClientOriginalExtension());
                $types=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
                if($field==='file'&&$r->is('empresa/*/upload'))$types+=['mp4'=>'video/mp4','webm'=>'video/webm'];
                if(!isset($types[$ext])||$types[$ext]!==$f->getMimeType()||preg_match('/\.(php\d*|phtml|phar|exe|js)\./i',$f->getClientOriginalName()))throw new \RuntimeException;
                if(str_starts_with($types[$ext],'image/')){
                    $size=@getimagesize($f->path());
                    if(!$size||$size['mime']!==$types[$ext]||$size[0]*$size[1]>24000000)throw new \RuntimeException;
                }
                if(preg_match('/<\?(?:php\b|=)/i',file_get_contents($f->path())))throw new \RuntimeException;
                self::antivirus($f->path());
            }catch(\Throwable){
                self::alert('Carga multimedia rechazada.');
                throw \Illuminate\Validation\ValidationException::withMessages([$field=>'Archivo rechazado. Revisa el contenido, tamaño, formato y estado del antivirus.']);
            }
        }
    }
}
