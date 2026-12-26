@php
$base='/empresa/'.$b->id;
$menu=['inicio'=>'Inicio','agenda'=>'Planificación','campana'=>'Campañas','envios'=>'Envíos','archivos'=>'Multimedia','ia'=>'Asistente IA','planes'=>'Automatizaciones','datos'=>'Métricas','analisis'=>'Analítica','informes'=>'Reportes','bandeja'=>'Bandeja','redes'=>'Redes sociales','marca'=>'Empresa','perfil'=>'Mi perfil'];
if(auth()->id()===config('studio.superuser'))$menu['admin']='Administración';
$paths=['campana'=>'M3 3h7v7H3zM14 14h7v7h-7zM17 3v7m-3-4h7M3 17h7','admin'=>'M12 2L3 6v6l9 10 9-10V6zM8 11l3 3 5-6','envios'=>'M2 10l20-8-8 20-4-8zM10 14 22 2','inicio'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z','agenda'=>'M3 6h18v15H3z M7 3v5m10-5v5M3 11h18M7 15h3m4 0h3','archivos'=>'M3 4h18v16H3z M3 18l6-6 4 4 3-3 5 5 M15 8h1v1h-1z','ia'=>'M10 3Q10 12 2 12Q10 12 10 21Q10 12 18 12Q10 12 10 3M19 2v6m-3-3h6','planes'=>'M14 2 4 14h7l-1 8 10-12h-7z','datos'=>'M4 20V12m8 8V4m8 16V8','redes'=>'M9 8l3-3q7-5 8 3l-4 5M15 16l-3 3q-7 5-8-3l4-5M8 15l8-7','marca'=>'M4 21V3h12v18M9 8h2m-2 5h2m5-3h5v11H2','perfil'=>'M8 7a4 4 0 1 0 8 0a4 4 0 1 0-8 0M3 21q0-8 9-8t9 8','team'=>'M5 20v-2q0-5 6-5t6 5v2M7 7a4 4 0 1 0 8 0a4 4 0 1 0-8 0M20 8v6m-3-3h6'];
$paths+=['analisis'=>'M3 20h18M6 16V9m6 7V4m6 12v-5','informes'=>'M5 2h10l4 4v16H5zM9 11h6M9 15h6','bandeja'=>'M3 4h18v14H9l-6 4zM7 9h10M7 13h5'];
if($b->role==='Lectura')unset($menu['bandeja']);
$menu['salud']='Salud del sistema'; $menu['crm']='CRM comercial';
if($b->role!=='Admin')unset($menu['salud']);
if($b->role==='Lectura')unset($menu['crm']);
$paths+=['salud'=>'M2 12h5l3-8 4 16 3-8h5','crm'=>'M4 21v-3a5 5 0 015-5h6a5 5 0 015 5v3M16 7a4 4 0 11-8 0 4 4 0 018 0'];
foreach(App\Services\Platform::limits($b->plan??"Local")["off"]??[] as $disabled103)unset($menu[$disabled103]);
$limited28=request()->attributes->get('limited28');
if($limited28){
    unset($menu['inicio']);
    foreach(App\Services\Access28::hidden($b->id) as $denied28)unset($menu[$denied28]);
}
@endphp
<script>document.body.classList.add('workspace');if(localStorage.fold==='1'&&innerWidth>900)document.body.classList.add('fold')</script>
<nav class="rail"><a class="logo" href="{{$base}}"><i>C</i><span>{{$details['short_brand']??'ChellSocial'}}</span></a>
@if(App\Services\Access28::support())<a href="/soporte">Soporte</a>@endif
@foreach($menu+(isset($centerMode)||$b->role!=='Admin'?[]:['team'=>'Equipo']) as $key=>$label)
@if(isset(['inicio'=>'General','agenda'=>'Contenido','datos'=>'Resultados','bandeja'=>'Atención','redes'=>'Gestión'][$key]))<small>{{['inicio'=>'General','agenda'=>'Contenido','datos'=>'Resultados','bandeja'=>'Atención','redes'=>'Gestión'][$key]}}</small>@endif
<a title="{{$label}}" class="{{$page===$key?'active':''}}" href="{{$key==='team'?'#team':$base.(in_array($key,['salud','crm'])?'/pro/':(in_array($key,['analisis','informes','bandeja'])?'/centro/':'?page=')).$key}}" @if($key==='team') onclick="document.querySelector('#team').showModal();return false" @endif><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="{{$paths[$key]}}"/></svg><span>{{$label}}</span>@if($key==='bandeja')<b class="csDot" id="csSide" hidden></b>@endif</a>
@endforeach
<div class="grow"></div><a href="{{$base}}?page=perfil">@if(is_file(storage_path('app/private/perfil/'.auth()->id().'.jpg')))
<img src="/mi-foto" alt="Mi perfil" style="border-radius:50%;width:36px;height:36px;object-fit:cover">
@else
<i class="avatar">{{mb_strtoupper(mb_substr(auth()->user()->name,0,1))}}</i>
@endif
<span>{{auth()->user()->name}}<br><small>{{['Admin'=>'Administrador','Editor'=>'Usuario · Editor','Lectura'=>'Usuario · Lectura'][$b->role]??$b->role}}</small></span></a></nav>
<header><button class="soft" aria-label="Menú" onclick="localStorage.fold=document.body.classList.toggle('fold')?'1':'0'">☰</button>
@if(!empty($details['logo']))<img alt="Logotipo de la empresa" width="34" height="34" style="width:34px;object-fit:contain;margin:0" src="{{$base}}/file/{{$details['logo']}}">@endif
<strong>{{$b->name}}</strong><div class="grow"></div>
@if($b->role==="Admin")<a class="soft" href="/ayuda">Ayuda {{(new App\Services\Centro($b->id))->query("toAdmin105")->count()?:""}}</a>@endif
<button class="soft" title="Cambiar tema" onclick="localStorage.chell=document.body.classList.toggle('dark')?'dark':'light'">◐</button>
@unless($limited28)
<button class="soft" type="button" id="csBell" aria-label="Notificaciones" aria-haspopup="dialog"><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 9a6 6 0 0 0-12 0c0 5-2 6-3 8h18c-1-2-3-3-3-8M10 21h4M12 2v1"/></svg><span>Avisos</span><b id="csTotal" aria-live="polite" hidden></b></button>
@endunless
<form action="/salir" method="post">@csrf<button class="soft">Salir</button></form></header>
@unless($limited28)
@include('centro.avisos')
@endunless
