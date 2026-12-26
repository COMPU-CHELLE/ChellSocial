<?php
namespace App\Http\Controllers;
use App\Services\{Workspace27,BrandClock};
use Illuminate\Support\Facades\{Storage,DB};
use Illuminate\Http\Request;

final class MediaBin30Controller
{
    public function __invoke(Request $r,int $brand,string $key)
    {
        $b=DB::table('brands')->join('brand_members','brand_id','=','brands.id')->where(['brand_id'=>$brand,'user_id'=>auth()->id()])->first();
        abort_unless($b&&in_array($b->role,['Admin','Editor'])&&!$b->suspended&&(!$b->paid_until||$b->paid_until>=now(BrandClock::zone($brand))->toDateString()),403);
        Workspace27::check($brand,'media',$b->role);
        $r->validate(['operation'=>'required|in:restore,purge']);
        $purge=$r->operation==='purge';
        if($purge){
            abort_unless($b->role==='Admin',403);
            $r->validate(['current_password'=>'required|current_password','confirm'=>'accepted']);
        }
        return DB::transaction(function()use($brand,$key,$purge){
            $c=new Workspace27($brand);
            $q=$c->query('mediaBin30')->where('code',$key);
            $row=$q->lockForUpdate()->first();
            abort_unless($row,404);
            $item=$c->read($row);
            $file=$item['file'];
            $path=$file['path'];
            abort_unless((int)$file['brand_id']===$brand&&str_starts_with($path,"brands/$brand/")&&!str_contains($path,'..'),409);
            $disk=Storage::disk('local');
            if($purge){
                abort_if(DB::table('brand_files')->where('path',$path)->exists()||DB::table('social_posts')->where('image',$path)->exists(),409);
                if($disk->exists($path)&&!$disk->delete($path))return back()->withErrors(['file'=>'No fue posible liberar el archivo.']);
            }else{
                if(!$disk->exists($path))return back()->withErrors(['file'=>'El archivo físico no está disponible. Revisa tu copia de almacenamiento.']);
                unset($file['id']);
                $new=DB::table('brand_files')->insertGetId($file);
                if(!empty($item['folder']))$c->put('folder27',(string)$new,$item['folder']);
            }
            $q->delete();
            return redirect("/empresa/$brand?page=archivos")->with('notice',$purge?'Archivo eliminado definitivamente.':'Archivo recuperado en la biblioteca.');
        });
    }
}
