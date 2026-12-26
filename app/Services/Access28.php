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
        'redes'=>['Redes sociales','redes'],
        'marca'=>['Información de empresa','marca'],
    ];

    public static function support(): bool
    {
        return auth()->check() && auth()->id()===config('studio.superuser');
    }

    public static function company(): int
    {
        return (int) DB::table('brand_members')->where('user_id',auth()->id())->orderByRaw("case when role='Admin' then 0 else 1 end")->orderBy('brand_id')->value('brand_id');
    }

    public static function hidden(int $id): array
    {
        $list=[];
        foreach((new Workspace27($id))->personal('hide28') as $group)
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
        if($role==='Admin')return $next($r);
        $hidden=self::hidden($id);
        if(!$hidden)return $next($r);
        $op=$r->segment(3);
        $part=match($op){
            null=>$r->input('page',$r->hasAny(['new','edit','day','view','network'])?'agenda':'inicio'),
            'centro','pro'=>match($r->segment(4)){
                'ideas'=>'ia','move','excel','copy','plantilla'=>'agenda',default=>$r->segment(4)
            },
            'upload','file'=>'archivos','arte','generate'=>'ia','plan'=>'planes',
            'informe','medir'=>'informes','avatar','foto'=>'bandeja',
            'quitar-meta','canal','facebook','conexion','linkedin'=>'redes','settings'=>'marca',
            'profile'=>'perfil','preferencias'=>$r->segment(4)==='folder'?'archivos':'perfil',
            'avisos'=>'avisos',default=>'agenda'
        };
        if(!$op && $part==='inicio' && !$r->hasAny(['new','edit','day','view','network']))
            return redirect("/empresa/$id?page=perfil");
        if(!$op && ($part==='inicio'||$r->hasAny(['new','edit','source'])))abort_if(in_array('agenda',$hidden),403);
        abort_if(in_array($part,$hidden,true)||$part==='inicio'||$part==='avisos',403);
        if($r->input('action')==='suggest')abort_if(in_array('ia',$hidden),403);
        if(in_array('archivos',$hidden)){
            abort_if($r->filled('video_id') || str_starts_with((string)$r->input('source',''),'f'),403);
            $r->attributes->set('noMedia28',true);
        }
        $r->attributes->set('limited28',true);
        return $next($r);
    }
}
