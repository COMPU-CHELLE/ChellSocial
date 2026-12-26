@include('pro.style')
@php
$pro=new App\Services\Pro($b->id);
$dash=$pro->dashboard($write);
$curr=$dash['current'];$prev=$dash['past'];$tot=$curr['total'];
@endphp
<div class="pro">
@if($b->role==="Admin" && $b->paid_until && $b->paid_until<=$today->copy()->addDays(7)->toDateString())
<article class="box"><strong>Revisar renovación · {{$b->plan}}</strong><p>Fin de vigencia {{$b->paid_until}}</p><a href="{{$base}}?page=perfil">Consultar pagos</a></article>
@endif
<div class="proGrid">
@foreach(['count'=>'Publicaciones confirmadas','actions'=>'Interacciones','views'=>'Vistas'] as $k=>$name)
<article class="box"><b>{{$name}}</b><strong class="metric">{{$tot[$k]??'—'}}</strong><small>Mes anterior · {{$prev['total'][$k]??'—'}} @if(isset($tot[$k],$prev['total'][$k])) · {{sprintf('%+d',$tot[$k]-$prev['total'][$k])}} @endif</small>
@foreach([$prev['total'][$k],$tot[$k]] as $val)<div class="track" title="{{$loop->first?'Mes anterior':'Mes actual'}} · {{$val??'Sin medición'}}"><i style="width:{{100*$val/max(1,$tot[$k],$prev['total'][$k])}}%"></i></div>@endforeach</article>
@endforeach
<article class="box"><b>Por atender</b><a class="entry" href="{{$base}}?page=envios">{{$dash['pending']}} entregas por revisar</a>
@if($write)<a class="entry" href="{{$base}}/centro/bandeja">{{$dash['waiting']}} conversaciones sin respuesta</a><a href="{{$base}}/pro/crm">{{$dash['due']}} seguimientos vencidos o para hoy</a>@endif</article>
</div>
<div class="row"><a class="soft" href="{{$base}}?page=envios&range=hoy">Entregas de hoy →</a><a href="{{$base}}?page=envios&range=hoy&bucket=local">Ver planificadas sin autorización</a></div>
<div class="duo101">
@include('pro.compare')
@include('pro.trends27')
</div>
<details class="box"><summary>Comunidad, destacados y próximos envíos</summary>
<div class="proGrid"><article class="box"><h3>Comunidad</h3>
@forelse($dash['growth'] as $net=>[$count,$delta,$basis])<div class="entry"><span class="netRow">@include('pro.icon') {{$net}}</span><b>{{$count}}</b><small>{{is_null($delta)?'Falta una segunda medición':sprintf('%+d',$delta).' '.$basis}}</small></div>@empty<p>Sin mediciones este mes.</p>@endforelse</article>
<article class="box"><h3>Contenido destacado</h3>@forelse($curr['top'] as $r)<a class="entry" href="{{$base}}?edit={{$r['id']}}">{{$r['net']}} · {{$r['actions']}} interacciones<small>{{$r['body']}}</small></a>@empty<p>Aún no hay interacciones positivas.</p>@endforelse</article>
<article class="box"><h3>Horas con más interacciones</h3>@forelse(array_slice(array_filter($curr['hours'],fn($h)=>$h['avg']>0),0,3,true) as $hr=>$data)<div class="entry">{{$hr}} · {{$data['avg']}} en promedio<small>{{$data['n']}} publicaciones medidas</small></div>@empty<p>Sin evidencia suficiente para recomendar un horario.</p>@endforelse</article>
<article class="box"><h3>Próximas de hoy</h3>@forelse($dash['next'] as $p)<a class="entry" href="{{$base}}?edit={{$p->id}}">{{substr($p->slot,11,5)}} · {{$p->network}}<small>{{$p->delivery??'Sin autorizar'}} · {{Str::limit($p->body,55)}}</small></a>@empty<p>No quedan publicaciones planificadas para hoy.</p>@endforelse</article></div>
</details>
<details class="box"><summary>Rendimiento por red y día</summary><div class="duo101">
@if($b->role==='Admin')
<article class="box">
<h2>Rendimiento por red</h2>
<form action="{{$base}}/centro/analisis" class="row"><label>Desde<input type="date" name="from" value="{{$curr['from']}}"></label><label>Hasta<input type="date" name="to" value="{{$curr['to']}}"></label><button>Analizar periodo</button></form>
@foreach(collect($curr['rows'])->groupBy('net') as $net100=>$pieces100)
<p><b>{{$net100}}</b> · {{$pieces100->count()}} publicaciones · {{$pieces100->whereNotNull('actions')->count()?$pieces100->sum('actions'):'—'}} interacciones</p>
<progress style="width:100%;accent-color:#127c83" max="{{max(1,count($curr['rows']))}}" value="{{$pieces100->count()}}"></progress>
@endforeach
</article>
@endif
<article class="box"><h2>Publicaciones confirmadas por día</h2>
@php($peak=max([1,...array_column($curr['days'],'count')]))
<div style="display:flex;gap:4px;overflow:auto;align-items:end">
@for($i=1;$i<=$today->day;$i++)
@php($n=$curr['days'][$today->format('Y-m-').sprintf('%02d',$i)]['count']??0)
<a style="flex:1;min-width:25px;text-align:center" href="{{$base}}?page=agenda&view=dia&day={{$today->format('Y-m-').sprintf('%02d',$i)}}" title="{{$i}} · {{$n}} publicaciones">{{$n?:''}}<div style="background:linear-gradient(#7963ee,#166e93);height:{{2+72*$n/$peak}}px;border-radius:5px 5px 0 0"></div>{{$i}}</a>
@endfor
</div></article>
</div></details></div>
