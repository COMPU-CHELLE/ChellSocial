<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

final class Access28
{
    const GROUPS=[
        'agenda'=>['Planificación y publicaciones','agenda','campana','envios','datos'],
        'media'=>['Biblioteca multimedia','archivos'],
        'ia'=>['Asistente de contenido','ia'],
        'planes'=>['Automatizaciones','planes'],
        'stats'=>['Analítica e informes','analisis','informes'],
        'clients'=>['Clientes y conversaciones','bandeja','crm'],
        'onlycrm'=>['Solo CRM comercial','crm'],
        'onlyinbox'=>['Solo bandeja','bandeja'],
        'redes'=>['Redes sociales','redes'],
        'marca'=>['Información de empresa','marca'],
    ];

    public static function support(): bool
    {
        return auth()->check() && auth()->id()===config('studio.superuser');
    }

    public static function company(): int
    {
        if (session()->has('company32')) {
            $id=(int)session('company32');
            return DB::table('brand_members')->where(['brand_id'=>$id,'user_id'=>auth()->id()])->exists()?$id:0;
        }
        return (int) DB::table('brand_members')->where('user_id',auth()->id())->orderByRaw("case when role='Admin' then 0 else 1 end")->orderBy('brand_id')->value('brand_id');
    }

    public static function selection(int $id,?int $uid=null):array
    {
        $scope=new Workspace27($id);
        $base=$scope->personal('hide28',$uid);
        $separate=$scope->personal('hide29',$uid);
        if($separate && in_array('clients',$base,true))
            return array_merge(array_diff($base,['clients']),$separate);
        return $base;
    }

    public static function hidden(int $id): array
    {
        $list=[];
        foreach(self::selection($id) as $group)
            $list=array_merge($list,array_slice(self::GROUPS[$group],1));
        return $list;
    }

    public function handle($r,$next)
    {
        if(!auth()->check() || self::support() || !$r->is('empresa/*'))return $next($r);
        $id=(int)$r->route('brand');
        if(!$id)return $next($r);
        abort_unless($id===self::company(),in_array($r->segment(3),['foto','avatar','quitar-meta'])?403:404);
        $role=DB::table('brand_members')->where(['brand_id'=>$id,'user_id'=>auth()->id()])->value('role');
        if(in_array($r->segment(3),['centro','pro'],true)){
            $plan=DB::table('brands')->where('id',$id)->value('plan');
            if($plan)abort_if(in_array($r->segment(4),Platform::limits($plan)['off']??[],true),403,'Módulo no disponible en tu plan.');
        }
        if($r->segment(3)==="campanas" || (!$r->segment(3) && $r->input("page")==="campana")){
            $plan=DB::table("brands")->where("id",$id)->value("plan");
            abort_if(in_array("campana",Platform::limits($plan)["off"]??[],true),403);
            if($r->segment(3)==="campanas" && $role!=="Admin") {
                abort_if(in_array("campana",self::hidden($id),true),403);
                Workspace27::check($id,"compose",$role);
            }
        }
        if($role==='Admin')return $next($r);
        $op=$r->segment(3);
        $rule=match($op){
            'guardar','batch','replicar'=>'compose',
            'retirar','papelera'=>'delete',
            'envio','facebook-diciembre','instagram-diciembre','tiktok-lote','youtube-lote'=>'send',
            'generate','arte'=>'ai',
            'informe'=>'export',
            'pro'=>match($r->segment(4)){'ideas'=>'ai','copy','excel','batch100','template100'=>'compose',default=>null},
            'centro'=>match(true){
                $r->input('action')==='reply'=>'reply',
                $r->filled('format')||$r->filled('export')=>'export',
                $r->input('action')==='suggest'=>'ai',default=>null},
            default=>null
        };
        if($op==='centro'&&($r->filled('format')||$r->filled('export')))Workspace27::check($id,'export',$role);
        if($op==='centro'&&$r->input('action')==='suggest')Workspace27::check($id,'ai',$role);
        if($rule)Workspace27::check($id,$rule,$role);
        $hidden=self::hidden($id);
        if(!$hidden)return $next($r);
        $part=match($op){
            null=>$r->input('page',$r->hasAny(['new','edit','day','view','network'])?'agenda':'inicio'),
            'centro','pro'=>match($r->segment(4)){
                'ideas'=>'ia','move','excel','copy','plantilla','batch100','template100'=>'agenda',default=>$r->segment(4)
            },
            'multimedia','upload','file'=>'archivos','arte','generate'=>'ia','plan'=>'planes',
            'informe','medir'=>'informes','avatar','foto'=>'bandeja',
            'quitar-meta','canal','facebook','conexion','linkedin'=>'redes','settings'=>'marca',
            'profile'=>'perfil','preferencias'=>$r->segment(4)==='folder'?'archivos':'perfil',
            'avisos'=>'avisos',default=>'agenda'
        };
        if(!$op && $part==='inicio' && !$r->hasAny(['new','edit','day','view','network']))
            return redirect("/empresa/$id?page=perfil");
        if(!$op && ($part==='inicio'||$r->hasAny(['new','edit','source'])))abort_if(in_array('agenda',$hidden),403);
        abort_if(in_array($part,$hidden,true)||$part==='inicio'||$part==='avisos',403);
        if(in_array('crm',$hidden))$r->attributes->set('noCrm29',true);
        if($r->input('action')==='suggest')abort_if(in_array('ia',$hidden),403);
        if(in_array('archivos',$hidden)){
            abort_if($r->filled('video_id') || str_starts_with((string)$r->input('source',''),'f'),403);
            $r->attributes->set('noMedia28',true);
        }
        $r->attributes->set('limited28',true);
        return $next($r);
    }
}
