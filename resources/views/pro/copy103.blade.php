@php($sent103=$list101->where('delivery','Publicada')->count())
<div class="row"><progress style="accent-color:var(--accent)" max="{{max(1,count($item101['ids']))}}" value="{{$sent103}}"></progress> {{$sent103}} de {{count($item101['ids'])}} publicadas</div>
@if($can101)
<details style="margin:14px 0"><summary>Duplicar como borradores</summary>
<form action="{{$base}}/campanas" method="post">@csrf
@foreach($item101['channels'] as $channel103)<input type="hidden" name="channels[]" value="{{$channel103}}">@endforeach
@foreach(['count','interval','goal'] as $field103)<input type="hidden" name="{{$field103}}" value="{{$item101[$field103]??''}}">@endforeach
<div class="row"><label class="grow">Nombre<input name="name" maxlength="80" required value="{{Str::limit($item101['name'],70,'')}} · copia"></label>
<label>Inicio<input type="date" name="start" required></label><label>Hora<input type="time" required name="time" value="{{$item101['time']}}"></label></div>
<label>Texto base para todas las piezas<textarea name="body" required maxlength="4000">{{$item101['body']??''}}</textarea></label>
<p>Se copian redes, objetivo, cantidad e intervalo. Revisa el texto y agrega los archivos después.</p>
<button>Crear borradores</button></form></details>
@endif
