@if($b->role==='Admin')
@php
$ttChannel=App\Services\VideoService::channel($b->id,'TikTok');
$ttLive=$ttChannel && App\Services\VideoService::enabled('TikTok');
$ttAll=$pieces->where('network','TikTok');
$ttRows=$ttAll->where('state','Planificada')->whereNull('delivery')->where('slot','>',now($today->timezoneName)->format('Y-m-d H:i:s'));
@endphp
<section class="box list">
<h2>TikTok · campaña en video</h2>
<p>{{ $ttChannel?->account ?? 'Sin vincular' }} · {{ $ttAll->count() }} piezas · {{ $ttRows->count() }} futuras pendientes · {{ $ttAll->where('delivery','En cola')->count() }} en cola</p>
@if($ttRows->count())
<form method="post" action="{{$base}}/tiktok-lote">
@csrf
<input type="hidden" name="account" value="{{$ttChannel?->account}}">
<button name="mode" value="check">Comprobar todos los MP4 pendientes sin enviar</button>
<p>Revisa cada pieza. Para editar el texto o la hora usa Planificación. Solo se incluyen piezas futuras. Horario de {{ $today->timezoneName }}.</p>
@foreach($ttRows as $tt)
<details><summary>#{{$tt->dec_piece}} · {{$tt->slot}} · {{$tt->headline}} · {{$tt->video_id?'MP4 asociado':'Falta video'}}</summary>
<input type="hidden" name="items[{{$tt->id}}][rev]" value="{{App\Services\MetaPublisher::revision($tt)}}">
@if($tt->video_id)
<video controls preload="none" style="max-height:360px;max-width:100%" src="{{$base}}/file/{{$tt->video_id}}"></video>
@endif
<p style="white-space:pre-wrap">{{$tt->body}}</p>
@if($ttLive)
<label>Visibilidad<select name="items[{{$tt->id}}][privacy]"><option value="">Elegir</option><option value="SELF_ONLY">Solo yo</option></select></label>
<label>Contenido comercial<select name="items[{{$tt->id}}][brand]"><option value="">Elegir</option><option value="own">Promociono mi marca</option><option value="none">Sin promoción comercial</option></select></label>
<label>Contenido sintético o generado con IA<select name="items[{{$tt->id}}][ai]"><option value="">Elegir</option><option value="yes">Sí</option><option value="no">No</option></select></label>
<label><input type="checkbox" name="items[{{$tt->id}}][consent]" value="1"> Revisé este video y su texto. Autorizo su envío privado a {{ $ttChannel->account }} en la fecha indicada.</label>
@endif
</details>
@endforeach
@if($ttLive)
<p>Solo pruebas privadas. Comentarios, Dúo y Pegar desactivados. Excluye promociones de terceros. Al enviar aceptas la <a href="https://www.tiktok.com/legal/page/global/music-usage-confirmation/en" target="_blank" rel="noopener">confirmación de uso de música de TikTok</a>.</p>
<label><input type="checkbox" value="1" name="confirm"> Comprobé que no hay duplicados externos y confirmo los envíos seleccionados.</label>
<button name="mode" value="queue">Programar seleccionados en privado</button>
@else
<p>Solo comprobación local. No se programarán envíos.</p>
@endif
</form>
@endif
</section>
@endif
