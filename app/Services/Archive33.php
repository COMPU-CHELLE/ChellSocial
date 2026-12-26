<?php
namespace App\Services;

use Illuminate\Support\Facades\{Cache,File};
use Illuminate\Http\Request;
use RuntimeException;
use ZipArchive;

final class Archive33
{
    private static function root(): string
    {
        $base=storage_path('app/private');
        $dir=$base.'/actualizaciones';
        foreach([storage_path('app'),$base,$dir,ReleaseLibrary::folder()] as $path)
            if(is_link($path)) throw new RuntimeException;
        return $dir;
    }

    private static function tree(string $dir): \Generator
    {
        foreach(new \FilesystemIterator($dir) as $item){
            if($item->isLink()) throw new RuntimeException;
            if($item->isDir()) yield from self::tree($item->getPathname());
            elseif($item->isFile()) yield $item->getPathname();
            else throw new RuntimeException;
        }
    }

    public static function report(): array
    {
        $root=self::root();
        $rows=[];
        $job=Platform::get('release.status');
        $ready=($job['state']??'')==='Instalada' && ($job['version']??'')===ReleaseLibrary::VERSION
            && preg_match('/^\d+\.\d+(?:\.\d+)*$/D',$job['from']??'') && empty($job['rollback']);
        foreach(glob(ReleaseLibrary::folder().'/ChellSocial-*.zip*')?:[] as $path){
            if(preg_match('/^ChellSocial-(\d+(?:\.\d+)+)\.zip(?:\.sig)?$/D',basename($path),$m))
                $rows[$m[1]]['files'][]=$path;
        }
        foreach(glob(storage_path('app/chellsuite*-respaldo-v1'))?:[] as $path){
            if(!preg_match('/^chellsuite(\d+(?:\.\d+)*)-respaldo-v1$/D',basename($path),$m))continue;
            $v=$m[1];
            if(preg_match('/^[23]\d$/D',$v))$v=$v[0].'.'.$v[1];
            if(str_contains($v,'.'))$rows[$v]['files'][]=$path;
        }
        foreach(glob($root.'/*')?:[] as $path)
            if(preg_match('/^\d+(?:\.\d+)+$/D',basename($path)))$rows[basename($path)]['dir']=$path;
        uksort($rows,fn($a,$b)=>version_compare($b,$a));
        $keep=max(2,(int)(Platform::get('archive100')['keep']??2));
        $rank=0;
        foreach($rows as $v=>&$r){
            if(version_compare($v,ReleaseLibrary::VERSION,'<='))$rank++;
            $r+=['files'=>[],'bytes'=>0,'backup'=>null,'dir'=>null];
            $r['allowed']=$ready && ($keep===2 || $rank>$keep) && version_compare($v,$job['from'],'<') && version_compare($v,ReleaseLibrary::VERSION,'<');
            try{
                foreach(array_merge($r['files'],$r['dir']?[$r['dir']]:[]) as $path){
                    if(is_link($path))throw new RuntimeException;
                    if(is_file($path))$r['bytes']+=filesize($path);
                    else foreach(self::tree($path) as $file)$r['bytes']+=filesize($file);
                }
                if($r['dir'])foreach(glob($r['dir'].'/chellsuite*-respaldo-v1')?:[] as $d)
                    if(is_dir($d)&&preg_match('/^chellsuite[0-9.]+-respaldo-v1$/D',basename($d)))$r['backup']=$d;
            }catch(\Throwable){$r['allowed']=false;$r['error']=true;}
        }
        unset($r);
        uksort($rows,fn($a,$b)=>version_compare($b,$a));
        return $rows;
    }

    private static function compress(string $dir): int
    {
        $out=$dir.'.zip';
        if(file_exists($out)||is_link($out))throw new RuntimeException;
        $tmp=$out.'.'.bin2hex(random_bytes(8));
        $z=new ZipArchive;
        $hashes=[];$size=0;
        try{
            if($z->open($tmp,ZipArchive::CREATE|ZipArchive::EXCL)!==true)throw new RuntimeException;
            foreach(self::tree($dir) as $path){
                $key=substr($path,strlen($dir)+1);
                $size+=filesize($path);
                if($size>134217728 || count($hashes)>=5000 || str_contains($key,'\\') || !$z->addFile($path,$key))throw new RuntimeException;
                $hashes[$key]=hash_file('sha256',$path);
            }
            if(!$hashes||!$z->close()||$z->open($tmp,ZipArchive::RDONLY)!==true||$z->numFiles!==count($hashes))throw new RuntimeException;
            foreach($hashes as $key=>$hash){
                $stream=$z->getStream($key);
                if(!$stream)throw new RuntimeException;
                $ctx=hash_init('sha256'); hash_update_stream($ctx,$stream); fclose($stream);
                if(hash_final($ctx)!==$hash)throw new RuntimeException;
            }
            $z->close();
            $saved=$size-filesize($tmp);
            if($saved<=0) return 0;
            if(!rename($tmp,$out))throw new RuntimeException;
            foreach(self::tree($dir) as $path)
                if(($hashes[substr($path,strlen($dir)+1)]??null)!==hash_file('sha256',$path))throw new RuntimeException;
            foreach($hashes as $key=>$hash)if(!unlink($dir.'/'.$key))throw new RuntimeException;
            foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST) as $item)
                if($item->isDir()&&!$item->isLink())rmdir($item->getPathname());
            rmdir($dir);
            return $saved;
        }finally{unset($z);if(is_file($tmp))unlink($tmp);}
    }

    private static function group(array $rows):int
    {
                $count=0;
                foreach($rows as $v=>$r){
                    if(!$r['allowed']||!$r['files'])continue;
                    $dest=self::root().'/'.$v;
                    if(is_link($dest))throw new RuntimeException;
                    File::ensureDirectoryExists($dest,0700);
                    foreach($r['files'] as $src){
                        $target=$dest.'/'.basename($src);
                        if(file_exists($target)||is_link($target)||is_link($src)||!rename($src,$target))throw new RuntimeException;
                        $count++;
                    }
                }
        return $count;
    }

    public static function automatic():void
    {
        if(empty(Platform::get('archive100')['automatic']))return;
        Cache::lock('release.guard',660)->get(fn()=>self::group(self::report()));
    }

    public function __invoke(Request $request)
    {
        abort_unless(Access28::support(),403);
        if($request->isMethod('get'))return response()->view('pro.archive33',['rows'=>self::report()])->header('Cache-Control','private, no-store');
        if($request->input('operation')==='policy'){
            $v=$request->validate(['password'=>'required|current_password','keep'=>'required|integer|between:2,50']);
            Platform::put('archive100',['keep'=>$v['keep'],'automatic'=>$request->boolean('automatic')]);
            return back()->with('notice','Política guardada.');
        }
        $data=$request->validate(['password'=>'required|current_password','operation'=>'required|in:group,compress,bulk','version'=>'required_if:operation,compress','confirm'=>'required_if:operation,compress,bulk|accepted_if:operation,compress,bulk']);
        $back=redirect('/soporte/archivo');
        try{
            return Cache::lock('release.guard',660)->get(function()use($data,$back){
                $rows=self::report();
                if($data['operation']==='bulk'){
                    if(!in_array($data['confirm']??null,[1,"1",true,"yes","on"],true))throw new RuntimeException;
                    $n=$saved=0;
                    foreach($rows as $r){
                        if(!$r['allowed']||!$r['backup'])continue;
                        $saved+=self::compress($r['backup']);
                        if(++$n>=5)break;
                    }
                    return $back->with('notice',"Respaldos revisados: $n. Ahorro de ".number_format($saved/1024,1).' KB.');
                }
                if($data['operation']==='compress'){
                    $r=$rows[$data['version']]??null;
                    if(empty($r['allowed'])||empty($r['backup']))throw new RuntimeException;
                    $saved=self::compress($r['backup']);
                    return $back->with('notice',$saved?'Respaldo verificado. Ahorro de '.number_format($saved/1024,1).' KB.':'Se conserva el original porque comprimirlo no ahorra espacio.');
                }
                $count=self::group($rows);
                return $back->with('notice',"Elementos agrupados: $count. Se conservan los originales en su nueva ubicación.");
            })?:$back->withErrors(['archive'=>'Hay otra operación en curso.']);
        }catch(\Throwable){return $back->withErrors(['archive'=>'Se detuvo la operación. Revisa las rutas, los permisos y el espacio antes de continuar.']);}
    }
}
