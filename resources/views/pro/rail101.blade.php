<script>document.body.classList.add('workspace','support101')</script>
@php
$icons101=[
'overview'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
'companies'=>'M4 21V3h12v18M16 10h5v11H2M8 7h4M8 11h4M8 15h4',
'users'=>'M15 21v-2a6 6 0 0 0-12 0v2 M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M19 8v6m-3-3h6',
'crm'=>'M3 21h18M5 17v-5m6 5V9m6 8V5M3 8l6-5 5 2 6-3',
'activity'=>'M2 12h5l4-9 4 18 3-9h4',
'admin'=>'M3 6h4m4 0h10M3 18h10m4 0h4M7 4h4v4H7zM13 16h4v4h-4z'];
@endphp
<nav class="rail" aria-label="Soporte">
<a href="/soporte" class="logo"><i>C</i><span>ChellSocial</span></a>
@foreach(['overview'=>'Resumen','companies'=>'Empresas','users'=>'Usuarios','crm'=>'CRM comercial','activity'=>'Actividad','admin'=>'Administración'] as $item101=>$name101)
@if($item101==='overview'||$item101==='activity')<small>{{$item101==='overview'?'NEGOCIO':'PLATAFORMA'}}</small>@endif
<a title="{{$name101}}" href="/soporte?page={{$item101}}" class="{{!request()->is('ayuda')&&($page??'admin')===$item101?'active':''}}"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"><path d="{{$icons101[$item101]}}"/></svg><span>{{$name101}}</span></a>
@endforeach
<a href="/ayuda" class="{{request()->is('ayuda')?'active':''}}" title="Tickets">◉ <span>Tickets {{DB::table("cs_centro")->where("kind","toSupport105")->count()?:""}}</span></a>
<div class="grow"></div>
<a href="/soporte?page=admin&section=access" title="Accesos"><i class="avatar">{{mb_substr(auth()->user()->name,0,1)}}</i><span>{{auth()->user()->name}}<br><small>Soporte</small></span></a>
</nav>
