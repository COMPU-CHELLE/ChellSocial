@if($b->role==='Admin')
@php
$ytChannel=App\Services\VideoService::channel($b->id,'YouTube');
$ytLive=$ytChannel && App\Services\VideoService::enabled('YouTube');
$ytAll=$pieces->where('network','YouTube');
$ytRows=$ytAll->where('state','Planificada')->whereNull('delivery')->where('slot','>',now($today->timezoneName)->format('Y-m-d H:i:s'));
@endphp
<section class="box list">
<h2>YouTube · videos de diciembre</h2>
<p>{{ $ytChannel?->label ?? 'Sin vincular' }} · {{ $ytChannel?->account }} · {{ $ytAll->count() }} piezas · {{ $ytRows->count() }} futuras pendientes · {{ $ytAll->where('delivery','En cola')->count() }} en cola</p>
@if($ytRows->count())
<form method="post" action="{{$base}}/youtube-lote">
@csrf
<input type="hidden" name="account" value="{{$ytChannel?->account}}">
<button type="submit" name="mode" value="check" formnovalidate>Comprobar títulos y MP4 sin enviar</button>
<p>Se conservan los horarios de {{ $today->timezoneName }}. Despliega el título para ver el video y la descripción. Puedes editar cada pieza desde Planificación.</p>
@foreach($ytRows as $yt)
<input type="hidden" name="items[{{$yt->id}}][rev]" value="{{App\Services\MetaPublisher::revision($yt)}}">
<div class="row">
@if($ytLive)
<label><input type="checkbox" name="items[{{$yt->id}}][consent]" value="1"> Pieza {{$yt->dec_piece}}</label>
@endif
<details><summary>{{$yt->slot}} · {{$yt->headline}} · {{$yt->video_id?'MP4 asociado':'Falta video'}}</summary>
@if($yt->video_id)
<video controls preload="none" style="max-height:340px;max-width:100%" src="{{$base}}/file/{{$yt->video_id}}"></video>
@endif
<p style="white-space:pre-wrap">{{$yt->body}}</p>
</details></div>
@endforeach
@if($ytLive)
<h3>Autorización de YouTube</h3>
<p>Las declaraciones se aplican a toda la selección. Si cambian entre videos, prográmalos en grupos separados.</p>
<label>Videos<select name="selection" required><option value="marked">Solo los marcados</option><option value="all">Todos los {{$ytRows->count()}} videos de esta lista, incluso sin marcar</option></select></label>
<label>Visibilidad<select name="privacy" required><option value="">Elegir</option><option value="private">Privado</option><option value="unlisted">No listado</option><option value="public">Público</option></select></label>
<label>¿Dirigido a niños?<select name="kids" required><option value="">Elegir</option><option value="yes">Sí</option><option value="no">No</option></select></label>
<label>¿Contiene material realista alterado o sintético que deba declararse?<select name="ai" required><option value="">Elegir</option><option value="yes">Sí</option><option value="no">No</option></select></label>
<label><input type="checkbox" name="duplicates" value="1" required> Verifiqué que no hay duplicados en YouTube.</label><br>
<label><input type="checkbox" name="confirm" value="1" required> Revisé el contenido y autorizo los envíos seleccionados al canal {{ $ytChannel->label }} en los horarios indicados.</label>
<button name="mode" value="queue" type="submit">Autorizar y programar en YouTube</button>
@else
<p>Comprobación local disponible. Para programar necesitas un canal vinculado y YouTube activo.</p>
@endif
</form>
@endif
</section>
@endif
