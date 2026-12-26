@php
$prefs27=new App\Services\Workspace27($b->id);
$off27=$prefs27->personal('mute27');
@endphp
<article class="box" id="avisos27"><h2>Mis notificaciones · {{$b->name}}</h2>
<form method="post" action="{{$base}}/preferencias/alerts">@csrf
<p>Silenciar en la campana de esta empresa</p><div class="row">
@foreach($prefs27::ALERTS as $code27=>$title27)
<label><input style="width:auto" type="checkbox" name="off[]" value="{{$code27}}" @checked(in_array($code27,$off27))> {{$title27}}</label>
@endforeach
<button>Guardar preferencias</button></div></form>
@if($write)
<details><summary>Historial personal · últimos 50 avisos detectados</summary>
@forelse($prefs27->personal('log27') as [$kind27,$net27,$date27,$type27])
<p><small>{{$date27}}</small> · <b>{{$prefs27::ALERTS[$kind27]}}</b> · {{$net27}} {{$type27}}</p>
@empty<p>Los avisos aparecerán aquí cuando la campana los reciba.</p>@endforelse
</details>
@endif
</article>
