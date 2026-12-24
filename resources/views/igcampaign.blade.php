@if($b->role==='Admin')
@php
$igRows=$pieces->where('network','Instagram');
$igPending=$igRows->whereNull('delivery')->whereIn('state',['Borrador','Planificada'])->where('slot','>',now($today->timezoneName)->format('Y-m-d H:i:s'));
$firstIG=$igPending->first();
@endphp
<section class="box list">
<h2>Instagram · publicación directa</h2>
<p>{{ $igRows->count() }} imágenes · {{ $igPending->count() }} futuras pendientes · {{ $igRows->where('delivery','En cola')->count() }} en cola · {{ $igRows->where('delivery','Publicada')->count() }} publicadas</p>
<form method="post" action="{{$base}}/instagram-diciembre">@csrf
<button class="soft" name="mode" value="check" formnovalidate>Comprobar imágenes sin enviar</button>
@if($connection?->instagram && config('delivery.live') && $firstIG)
<input type="hidden" name="destination" value="{{$connection->instagram}}">
<input type="hidden" name="first" value="{{$firstIG->id}}">
<p>Destino de Instagram · {{$connection->instagram}}. Se convertirán los borradores elegidos en publicaciones programadas. Se omiten piezas modificadas, vencidas o con envíos registrados.</p>
<label><input type="checkbox" value="1" name="confirm" required> Revisé el contenido y comprobé que no está publicado ni programado en otra herramienta.</label>
<div class="row"><button name="mode" value="first" onclick="return confirm('¿Autorizar una publicación real en Instagram?')">Autorizar solo #{{$firstIG->dec_piece}} · {{$firstIG->slot}}</button>
<button name="mode" value="all" onclick="return confirm('¿Autorizar todas las imágenes futuras originales aptas para publicación real en Instagram?')">Autorizar todas las aptas</button></div>
@elseif(!$connection?->instagram || !config('delivery.live'))
<p>Revisa la conexión en <a href="{{$base}}?page=redes">Redes sociales</a>. El envío necesita un dominio HTTPS público.</p>
@endif
</form></section>
@endif
