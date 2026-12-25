@php($ln=(new App\Services\LinkedChannel($b->id))->active())
<article class="box cs-net"><div class="row"><b class="net LinkedIn" style="background:#0a66c2">in</b><h3>LinkedIn</h3></div>
@if($ln)<b>{{$ln['label']}}</b><small>{{time()>=$ln['expires']?'Renovar autorización':'Vigente hasta '.gmdate('d/m/Y',$ln['expires'])}} · {{$ln['read']?'Lectura solicitada':'Solo publicación'}}</small>
@else<p>Sin conectar</p>@endif
<p>Programa texto con una imagen opcional. Cada envío necesita tu autorización.</p>
@if($b->role==='Admin')
<details><summary>Configurar LinkedIn</summary>
@if(filled(App\Services\SocialKeys::read($b->id,'LinkedIn')['secret']??null))
<form method="post" action="{{$base}}/linkedin">@csrf


<label>ID de organización · vacío para publicar en tu perfil<input name="org" pattern="[1-9][0-9]*" inputmode="numeric"></label>
<p><label><input type="checkbox" name="read" value="1"> Solicitar métricas y comentarios solo si LinkedIn concedió permisos de lectura social.</label></p>
<button>Autorizar LinkedIn</button></form>
@else<p>Disponible cuando se habilite LinkedIn.</p>@endif
@if($ln)<form method="post" action="{{$base}}/linkedin" onsubmit="return confirm('¿Quitar la conexión local de LinkedIn?')">@csrf<button class="soft" name="mode" value="unlink">Desconectar</button></form>@endif
</details>@endif</article>
