<details class="box"><summary>Reprogramar varias publicaciones</summary>
<form method="post" action="{{$base}}/pro/batch100">@csrf
<p>Selecciona hasta 100 piezas visibles. Conservan la hora local y su estado. Usa días negativos para adelantar.</p>
@foreach($posts as $p100)
@if(!$p100->delivery && !$p100->remote_id && !$p100->container_id && in_array($p100->state,['Borrador','Planificada']))
<label style="display:block;margin:8px 0"><input style="width:auto" type="checkbox" name="slots[{{$p100->id}}]" value="{{$p100->slot}}"> {{$p100->slot}} · {{$p100->network}} · {{Str::limit($p100->body,65)}}</label>
@endif
@endforeach
<label>Desplazar días<input type="number" min="-365" max="365" name="days" required value="1"></label><button>Reprogramar sin enviar</button>
</form></details>
<details class="box"><summary>Guardar plantilla de texto</summary><form method="post" action="{{$base}}/pro/template100">@csrf
<label>Título · repetirlo reemplaza la plantilla<input name="title" maxlength="70" required></label><label>Contenido<textarea required name="text" rows="4" maxlength="5000"></textarea></label><button>Guardar para el equipo</button></form></details>
