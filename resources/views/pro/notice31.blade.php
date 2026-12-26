@php($release31=App\Services\Notice31::current())
@php($unread31=App\Services\Notice31::unread($b->id,$release31))
@if($release31&&($unread31||request('page')==='perfil'))
<aside id="version31" style="margin:12px 0 18px;padding:16px;border-left:4px solid #148a86;border-radius:12px;background:var(--paper)" role="status">
<strong>{{$release31['title']}} · ChellSocial {{App\Services\Launch::label($release31['version'])}}</strong>
<p>@if($release31['state']==='Pendiente')El {{$release31['date']}} (hora de Bogotá) se realizará una actualización general. No necesitas iniciar la instalación.
@elseif($release31['state']==='Instalada')Instalación confirmada el {{$release31['date']}} (hora de Bogotá).
@elseif($release31['state']==='Instalando')Estamos actualizando la plataforma. Guarda tu trabajo.
@else Te informaremos cuando haya una nueva fecha.
@endif</p>
@if($b->role==='Admin')
<details><summary style="cursor:pointer">Consultar versión y detalles</summary>
<p>Versión instalada · {{App\Services\Launch::label(App\Services\ReleaseLibrary::VERSION)}}</p>
<ul>@foreach($release31['details'] as $note31)<li>{{$note31}}</li>@endforeach</ul>
</details>
@endif
@if($unread31)
<form method="post" action="/empresa/{{$b->id}}/preferencias/version">@csrf<input type="hidden" name="event" value="{{$release31['id']}}"><button class="soft">Marcar como leída</button></form>
@endif
</aside>
@endif
