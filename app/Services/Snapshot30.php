<?php
namespace App\Services;

use Illuminate\Support\Facades\{DB,Crypt,File};

final class Snapshot30
{
    const TABLES=['users','brands','brand_members','brand_files','social_posts','meta_pages','draft_runs','channels','social_credentials','cs_centro','cs_platform'];

    public static function folder():string
    {
        return storage_path('app/private/snapshots');
    }

    public static function create():string
    {
        $dir=self::folder();
        File::ensureDirectoryExists($dir,0700);
        if(is_link($dir)||!config('app.key'))throw new \RuntimeException('Comprueba el almacenamiento privado y APP_KEY.');
        $id=gmdate('Ymd-His').'-'.bin2hex(random_bytes(6));
        $path="$dir/$id.chell";
        $f=fopen($path.'.part','xb');
        if(!$f)throw new \RuntimeException;
        try{
            $n=0;
            $write=function($payload)use(&$n,$f,$id){
                $line=Crypt::encryptString(json_encode([$id,$n++,$payload],JSON_THROW_ON_ERROR))."\n";
                if(fwrite($f,$line)!==strlen($line))throw new \RuntimeException('Espacio insuficiente para la copia.');
            };
            DB::transaction(function()use($write){
                foreach(self::TABLES as $table){
                    $write(['table'=>$table]);
                    foreach(DB::table($table)->cursor() as $row){
                        $write(['data'=>array_map(fn($v)=>$v===null?null:base64_encode((string)$v),(array)$row)]);
                    }
                }
                $write(['complete'=>true]);
            });
            if(!fflush($f))throw new \RuntimeException;
            fclose($f);
            self::verify($path.'.part',$id);
            if(!rename($path.'.part',$path))throw new \RuntimeException;
            return $id;
        }finally{
            if(is_resource($f))fclose($f);
            if(is_file($path.'.part'))unlink($path.'.part');
        }
    }

    public static function verify(string $file,string $id,?callable $consume=null):int
    {
        $n=$count=0;$tables=[];$end=false;
        $f=fopen($file,'rb');
        if(!$f)throw new \RuntimeException;
        try{
            while(($line=fgets($f))!==false){
                [$key,$seq,$p]=json_decode(Crypt::decryptString(trim($line)),true,16,JSON_THROW_ON_ERROR);
                if($end||$key!==$id||$seq!==$n++)throw new \RuntimeException('Secuencia inválida.');
                if(isset($p['table']))$tables[]=$table=$p['table'];
                elseif(isset($p['data'])){
                    if(!isset($table))throw new \RuntimeException;
                    if($consume)$consume($table,array_map(fn($v)=>$v===null?null:base64_decode($v,true),$p['data']));
                    $count++;
                }else $end=($p['complete']??false)===true;
            }
            if(!$end||$tables!==self::TABLES)throw new \RuntimeException('Copia incompleta.');
            return $count;
        }finally{fclose($f);}
    }
}
