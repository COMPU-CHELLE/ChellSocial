@if($write)
@php($removed30=(new App\Services\Workspace27($b->id))->rows('mediaBin30'))
<details class="box"><summary>Papelera multimedia · {{$removed30->count()}}</summary>
<p>Los archivos se conservan y ocupan espacio hasta que un administrador los elimine definitivamente.</p>
@forelse($removed30 as $key30=>$entry30)
<article style="padding:12px 0;border-top:1px solid #8794af44">
<div class="row"><div class="grow" style="overflow-wrap:anywhere"><strong>{{$entry30['file']['name']}}</strong><br>
<small>{{$entry30['at']}} · {{$entry30['by']}} · {{$entry30['folder']?:'Sin carpeta'}}</small></div>
<form method="post" action="{{$base}}/multimedia/papelera/{{$key30}}">@csrf<button name="operation" value="restore">Recuperar</button></form></div>
@if($b->role==='Admin')
<details><summary>Eliminar definitivamente</summary>
<form class="row" method="post" action="{{$base}}/multimedia/papelera/{{$key30}}">@csrf
<label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
<label><input style="width:auto" name="confirm" type="checkbox" required> Entiendo que se borrará el archivo</label>
<button name="operation" value="purge">Borrar definitivamente</button></form></details>
@endif</article>
@empty<p>No hay archivos retirados.</p>@endforelse
</details>
@endif
