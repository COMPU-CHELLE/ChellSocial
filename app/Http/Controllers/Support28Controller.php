<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\{Access28,Platform,Pro,ReleaseLibrary,Workspace27};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class Support28Controller
{
    public function index(Request $r)
    {
        abort_unless(Access28::support(),403);
        $r->validate(['company'=>'nullable|integer|exists:brands,id','page'=>'nullable|in:overview,companies,admin,crm']);
        $page=$r->input('page')?:'overview';
        $id=$r->integer('company');
        $companies=DB::table('brands')->orderBy('name')->get();
        $selected=$companies->firstWhere('id',$id);
        $today=now('America/Bogota');
        if($page==='admin' && $r->header('X-Chell-Panel')==='release')
            return response()->view('pro.release',compact('today'))->header('Cache-Control','private, no-store');
        $managed=DB::table('brands')->when($id,fn($q)=>$q->where('id',$id))
            ->when($r->filled('empresaQ'),fn($q)=>$q->where('name','like','%'.$r->string('empresaQ').'%'))
            ->when($r->filled('tier'),fn($q)=>$q->where('plan',$r->string('tier')->toString()))
            ->when($r->situation==='paused',fn($q)=>$q->where('suspended',true))
            ->when($r->situation==='soon',fn($q)=>$q->where('suspended',false)->whereBetween('paid_until',[$today->toDateString(),$today->copy()->addDays(7)->toDateString()]))
            ->orderBy('name')->paginate(10,['*'],'empresas')->withQueryString();
        $deals=Platform::get('sales28');
        $base='/soporte?page=admin';
        return response()->view('support28',compact('page','companies','selected','id','managed','today','deals','base'))->header('Cache-Control','private, no-store');
    }

    public function save(Request $r,string $action)
    {
        abort_unless(Access28::support(),403);
        if($action==='upload')return $this->upload($r);
        $r->validate(['company'=>'required|string|max:90','email'=>'required|email|max:200','plan'=>['required',Rule::in(Platform::PLANS)]]);
        return DB::transaction(function()use($r,$action){
            DB::table('users')->where('id',auth()->id())->lockForUpdate()->first();
            $deals=Platform::get('sales28');
            $key=hash('sha256',strtolower($r->email));
            if($action==='crm'){
                $v=$r->validate(['stage'=>['required',Rule::in(Pro::STAGES)],'amount'=>'required|integer|min:0|max:999999999999','due'=>'nullable|date','phone'=>'nullable|string|max:40']);
                $deals[$key]=$v+$r->only('company','email','plan')+($deals[$key]??[]);
                Platform::put('sales28',$deals);
                return back()->with('notice','Oportunidad actualizada.');
            }
            $r->validate(['owner'=>'required|string|max:90','password'=>'required|string|min:12|max:72|confirmed','email'=>'unique:users,email','paid_until'=>'nullable|date_format:Y-m-d|required_if:plan,Prueba']);
            $u=User::create(['name'=>$r->owner,'email'=>strtolower($r->email),'password'=>$r->password]);
            $id=PlannerController::newBrand($u->id,$r->company);
            DB::table('brands')->where('id',$id)->update(['plan'=>$r->plan,'paid_until'=>$r->paid_until]);
            $deals[$key]=$r->only('company','email','plan')+['stage'=>'Ganado','brand'=>$id,'amount'=>$deals[$key]['amount']??0]+($deals[$key]??[]);
            Platform::put('sales28',$deals);
            return redirect('/soporte?company='.$id)->with('notice','Empresa creada con administrador propio.');
        });
    }

    public function visibility(Request $r,int $brand)
    {
        $r->validate(['member'=>'required|integer','hide'=>'sometimes|array','hide.*'=>[Rule::in(array_keys(Access28::GROUPS)),'string']]);
        $b=DB::table('brands')->find($brand);
        abort_unless($b && !$b->suspended && (!$b->paid_until||$b->paid_until>=now(\App\Services\BrandClock::zone($brand))->toDateString()) && DB::table('brand_members')->where(['brand_id'=>$brand,'user_id'=>auth()->id(),'role'=>'Admin'])->exists(),403);
        abort_unless(DB::table('brand_members')->where(['brand_id'=>$brand,'user_id'=>$r->integer('member')])->whereIn('role',['Lectura','Editor'])->exists(),404);
        (new Workspace27($brand))->put('hide28',(string)$r->integer('member'),array_values($r->input('hide',[])));
        return back()->with('notice','Visibilidad guardada.');
    }

    private function upload(Request $r)
    {
        $r->validate(['password'=>'required|current_password','package'=>'required|file|max:16384','signature'=>'required|file|max:4']);
        $dir=ReleaseLibrary::folder();
        $key=storage_path('app/private/releases-public.pem');
        if(!is_file($key)||is_link($dir)||!is_dir($dir))return back()->withErrors(['package'=>'Configura la clave pública de versiones y la carpeta de actualizaciones.']);
        $tmp=tempnam($dir,'.incoming-');
        try{
            if(!$tmp||!copy($r->file('package')->getRealPath(),$tmp))throw new \RuntimeException;
            if(openssl_verify(file_get_contents($tmp),$r->file('signature')->get(),file_get_contents($key),OPENSSL_ALGO_SHA256)!==1)throw new \RuntimeException;
            $release=ReleaseLibrary::read($tmp);
            $version=$release['version'];
            if(!is_string($version)||!preg_match('/^\d+(?:\.\d+){1,3}$/D',$version)||$release['from']!==ReleaseLibrary::VERSION||version_compare($version,ReleaseLibrary::VERSION,'<='))throw new \RuntimeException;
            $target=$dir.'/ChellSocial-'.$version.'.zip';
            if(file_exists($target)||!@link($tmp,$target))throw new \RuntimeException;
            return back()->with('notice','Paquete verificado. Revisa los detalles antes de instalar.');
        }catch(\Throwable){
            return back()->withErrors(['package'=>'Revisa la firma, la versión de origen y si ya existe el ZIP.']);
        }finally{if($tmp&&is_file($tmp))unlink($tmp);}
    }
}
