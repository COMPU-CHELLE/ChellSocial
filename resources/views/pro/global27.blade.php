@php
$all27=DB::table('brands')->selectRaw('plan, count(*) as n')->groupBy('plan')->get();
@endphp
<article class="box"><h2>Resumen global de la plataforma</h2>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px">
@foreach(['Empresas'=>$all27->sum('n'),'Suspendidas'=>DB::table('brands')->where('suspended',true)->count(),'Usuarios únicos'=>DB::table('brand_members')->distinct()->count('user_id'),'Publicaciones locales'=>DB::table('social_posts')->count(),'Conexiones'=>DB::table('channels')->count()+DB::table('meta_pages')->count()+DB::table('meta_pages')->whereNotNull('instagram')->where('instagram','!=','')->count()+DB::table('cs_centro')->where(['kind'=>'linkedin','code'=>'active'])->count()] as $label27=>$n27)
<div style="border-left:3px solid #139891;padding-left:12px"><small>{{$label27}}</small><br><strong style="font-size:1.45rem">{{$n27}}</strong></div>
@endforeach
</div><p>Empresas por plan @foreach($all27 as $plan27) · {{$plan27->plan?:'Local'}} <b>{{$plan27->n}}</b>@endforeach</p></article>
