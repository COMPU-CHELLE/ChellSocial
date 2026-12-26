@include('youtubebatch')
@include('tiktokbatch')
@include('igcampaign')
<section class="box launch launch102"><small>24 – 30 DIC 2026 · {{$today->timezoneName}}</small>
<h2>Una campaña en cuatro redes</h2>
<p>Gestiona las cuatro redes desde ChellSocial. Cada canal mantiene su propia autorización.</p>
@if($b->role==='Admin')
<form method="post" action="{{$base}}/replicar">@csrf<button>{{$pieces->count()?'Completar copias faltantes':'Preparar las 60 copias'}}</button></form>
@endif</section>
<div class="stats">@foreach($summary as $net=>$s)<a class="box" href="{{$base}}?day=2026-12-24&view=mes&network={{$net}}"><div class="row"><b class="net {{$net}}">{{$labels[$net]}}</b>{{$net}}</div><strong>{{$s['total']}} / 20</strong><small>ChellSocial · Calendario</small></a>@endforeach</div>
@if($pieces->count())
<section class="box"><div class="row"><h2 class="grow">Cumplimiento de entregas</h2><button class="soft" onclick="window.print()">Imprimir / PDF</button></div>
<p>Se cuentan solo los horarios vencidos. Puntualidad significa una diferencia de hasta cinco minutos con la hora prevista. Sin hora real registrada se usa la confirmación de la API, que puede diferir de la aparición pública.</p>
<div class="tablewrap"><table><thead><tr><th>Red</th><th>Confirmadas / previstas hasta ahora</th><th>Puntuales / con hora</th><th>Fallos o revisión</th><th>Promedio de reacciones + comentarios</th></tr></thead><tbody>
@foreach($summary as $net=>$s)<tr><td>{{$net}}</td><td>{{$s['due']?$s['published'].' / '.$s['due']:'—'}}</td><td>{{$s['timed']?$s['ontime'].' / '.$s['timed']:'—'}}</td><td>{{$s['failed']}}</td><td>{{$s['samples']?round($s['interactions']/$s['samples'],1).' ('.$s['samples'].' piezas)':'—'}}</td></tr>@endforeach
</tbody></table></div>
<p>Usa la misma ventana de medición por pieza. Las diferencias entre redes y formatos no aíslan el efecto de la herramienta.</p></section>
@if($b->role==='Admin')
<section class="box list"><h2>Activar la distribución</h2>
@php($facebookRows=$pieces->where('network','Facebook'))
<div class="row"><b>Facebook</b><span>En cola · {{$facebookRows->where('delivery','En cola')->count()}}</span><span>Publicadas · {{$facebookRows->where('delivery','Publicada')->count()}}</span><span>Por autorizar · {{$facebookRows->whereNull('delivery')->where('slot','>',now($today->timezoneName)->format('Y-m-d H:i:s'))->where('state','Planificada')->count()}}</span></div>
@if($connection&&config('delivery.live'))
<form method="post" action="{{$base}}/facebook-diciembre" onsubmit="return confirm('¿Autorizar todas las piezas futuras originales de esta campaña en Facebook?')">@csrf<input type="hidden" name="page" value="{{$connection->page}}"><label><input type="checkbox" name="confirm" value="1" required> Verifiqué que no hay duplicados externos en {{$connection->name}} ({{$connection->page}}).</label> <button>Autorizar Facebook</button></form>
@else<p>Facebook necesita una página vinculada y el modo real activo. <a href="{{$base}}?page=redes">Revisar conexiones →</a></p>@endif
<p>Revisa la privacidad y las declaraciones de cada lote. Mantén el programador activo. Los horarios pasados no se recuperan automáticamente.</p></section>
@endif
<section class="box list"><h2>Agenda y medición</h2><p>Abre una ficha pulsando su estado. En Medir puedes completar datos de cada red. Deja en blanco los datos que desconozcas.</p>
@foreach($pieces->groupBy('dec_piece') as $num=>$group)
<div class="row line"><b class="grow">{{substr($group->first()->slot,8,2)}} dic · {{substr($group->first()->slot,11,5)}}　{{Str::limit($group->first()->body,42)}}</b>
@foreach($group as $post)
@php($rep=json_decode($post->dec_report??'{}',true))
<a class="row" title="{{$post->network}}" href="{{$base}}?day={{substr($post->slot,0,10)}}&edit={{$post->id}}"><b class="net {{$post->network}}">{{$labels[$post->network]}}</b><small>{{$post->delivery??$rep['status']??$post->state}}</small></a>
@endforeach</div>
@if($b->role==='Admin')
<details><summary>Medir · pieza {{$num}}</summary>
@foreach($group as $p)
@php($rep=json_decode($p->dec_report??'{}',true))
<form class="row" action="{{$base}}/medir/{{$p->id}}" method="post">@csrf<b>{{$p->network}}</b>
<input type="hidden" name="status" value="Pendiente">
<label>Hora real · {{$today->timezoneName}}<input type="datetime-local" name="actual" value="{{str_replace(' ','T',$rep['actual']??'')}}"></label>
<label>Reacciones<input type="number" min="0" name="likes" value="{{$rep['likes']??''}}" style="width:100px"></label>
<label>Comentarios<input type="number" min="0" name="comments" value="{{$rep['comments']??''}}" style="width:110px"></label>
<button>Guardar</button></form>
@endforeach</details>
@endif
@endforeach</section>
@endif
@include('agenda-estados')
@include('tiktok-revision')
