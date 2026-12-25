<details class="box"><summary>Atención al cliente · {{$sinceLabel}} — {{$untilLabel}}</summary>
<div id="csStats">
@php
$stats=App\Services\Attention::stats($threads,$sinceStamp,$untilStamp);
$tot=$stats['total'];
$mean=fn($samples)=>count($samples)?round(array_sum($samples)/count($samples),1).' min':'—';
@endphp
<div class="gridx">@foreach(['in'=>'Recibidos','out'=>'Enviados','waiting'=>'Sin respuesta al cierre','leads'=>'Oportunidades','resolved'=>'Resueltas'] as $k=>$label)<div class="tile"><small>{{$label}}</small><strong>{{$tot[$k]}}</strong></div>@endforeach
<div class="tile"><small>Resolución actual</small><strong>{{$tot['count']?round(100*$tot['resolved']/$tot['count'],1).'%':'—'}}</strong></div></div>
<div class="tablewrap"><table><thead><tr><th>Red</th><th>Recibidos</th><th>Enviados</th><th>Primera respuesta</th></tr></thead><tbody>
@foreach($stats['groups'] as $net=>$g)<tr><td>{{$net}}</td><td>{{$g['in']}}</td><td>{{$g['out']}}</td><td>{{$mean($g['wait'])}}</td></tr>@endforeach</tbody></table></div>
<h3>Respuestas por agente o canal externo</h3>@forelse($stats['agents'] as $agent=>$qty)<span class="pill">{{$agent}} · {{$qty}}</span> @empty<p>Sin respuestas en este período.</p>@endforelse
<p>Se cuentan textos registrados y comentarios, sin notas internas. El promedio considera conversaciones iniciadas y respondidas dentro del período. El estado y las oportunidades son actuales. Los mensajes externos no identifican al empleado.</p>
</div></details>
