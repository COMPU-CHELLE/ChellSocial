@extends('base')
@section('content')
@include('centro.style')
@php
$filters101=(new App\Services\Centro($b->id))->rows('campaign101')->map(fn($v)=>$v['name'])->all();
if(DB::table('social_posts')->where('brand_id',$b->id)->whereNotNull('dec_piece')->exists())$filters101+=['dic'=>'Campaña de diciembre','otras'=>'Fuera de diciembre'];
$d['top']=array_values(array_filter($d['top'],fn($r)=>($r['actions']??0)>0));
$s=$d['total'];$old=$d['prior'];$fields=App\Services\Centro::FIELDS;
$fmt=fn($v)=>is_numeric($v)?number_format($v,0,',','.'):'—';
$params=$saved?['saved'=>$saved]:array_intersect_key($d,array_flip(['from','to','net','campaign']));
$title=$saved?$reports[$saved]['title']:($page==='analisis'?'Analítica':'Reportes');
$intro=$s['count'].' publicaciones confirmadas. '.$s['samples'].' con datos de reacciones y comentarios.'.($d['top']?' La pieza con más interacciones fue de '.$d['top'][0]['net'].' ('.$d['top'][0]['actions'].').':'');
@endphp
<div class="cx">
<div class="hero row">
@if(!empty($details['logo']))<img src="{{$base}}/file/{{(int)$details['logo']}}" alt="">@endif
<div class="grow"><small>{{mb_strtoupper($b->name)}} · CHELLSOCIAL</small><h1>{{$title}}</h1>
<p>{{$d['from']}} — {{$d['to']}} · {{$d['net']?:'Todas las redes'}} · {{$d['campaign']?($filters101[$d['campaign']]??'Campaña guardada'):'Todas las campañas'}}</p></div>
<div class="row noprint"><a class="pill" href="{{$base}}/centro/{{$page==='analisis'?'informes':'analisis'}}?{{http_build_query($params)}}">{{$page==='analisis'?'Crear reporte':'Ver analítica'}}</a><button onclick="window.print()">Imprimir / PDF</button></div></div>
@if(!$saved)
@include('centro.sync')
<form class="box ctrl noprint" method="get">
<label>Desde<input type="date" name="from" value="{{$d['from']}}" required></label><label>Hasta<input type="date" name="to" value="{{$d['to']}}" required></label>
<label>Red<select name="net"><option value="">Todas</option>@foreach($networks as $n)<option @selected($n===$d['net'])>{{$n}}</option>@endforeach</select></label>
@if(count($filters101))
<label>Campaña<select name="campaign"><option value="">Todas</option>
@foreach($filters101 as $key101=>$name101)
<option value="{{$key101}}" @selected($d['campaign']===$key101)>{{$name101}}</option>
@endforeach
</select></label>
@endif
<button>Aplicar</button><a class="pill" href="{{$url}}">30 días</a></form>
@endif
@if($page==='informes'||$saved)
<div class="box noprint"><div class="row"><b class="grow">Exportar este período</b>
@foreach(['xlsx'=>'Excel','csv'=>'CSV','pptx'=>'PowerPoint'] as $f=>$label)<a class="pill" href="{{$url}}?{{http_build_query($params+['format'=>$f])}}">{{$label}}</a>@endforeach
<a class="pill" href="{{$base}}/centro/informes">Nuevo informe</a></div>
@if(!$saved&&$write)
<form method="post">@csrf<label>Nombre del informe<input required name="title" maxlength="90" value="{{$b->name}} · {{$d['from']}} — {{$d['to']}}"></label>
<label>Conclusiones<textarea name="summary" maxlength="1800" rows="3">{{$intro}}</textarea></label><button name="action" value="save">Guardar copia con cifras actuales</button></form>
@elseif($saved&&$admin&&$write)
<form method="post" onsubmit="return confirm('¿Eliminar esta copia del informe?')">@csrf<button class="soft" name="action" value="delete">Eliminar copia</button></form>
@endif
<details data-csp="a.entry"><summary>Historial de informes · {{$reports->count()}}</summary>@foreach($reports as $id=>$doc)<a class="entry" href="{{$base}}/centro/informes?saved={{$id}}">{{$doc['title']}} · {{$doc['date']}}</a>@endforeach</details></div>
@endif
@if($page==='informes'&&$write&&!$saved)
@php
$box=new App\Services\Bandeja($b->id);
$att=App\Services\Attention::stats($box->threads(),$box->today()->parse($d['from'],$box->today()->timezone)->timestamp,$box->today()->parse($d['to'],$box->today()->timezone)->addDay()->timestamp);
@endphp
<section class="box"><h2>Atención y respuestas por agente · todos los canales</h2>
<p>{{$att['total']['in']}} entradas · {{$att['total']['out']}} respuestas · {{$att['total']['waiting']}} pendientes al cierre</p>
@foreach($att['agents'] as $agent=>$n)<p>{{$agent}} · {{$n}} <progress max="{{max(1,$att['total']['out'])}}" value="{{$n}}"></progress></p>@endforeach</section>
@endif
<section class="box" data-live-block><h2>Resumen del período</h2><p style="white-space:pre-line">{{$saved?($reports[$saved]['summary']?:$intro):$intro}}</p>
<small>Por fecha programada local. Cifras acumuladas por pieza, comparadas con las del período anterior desde el {{$d['before']}}. El guion indica datos desconocidos. Los totales pueden ser parciales.</small></section>
<div class="gridx" data-live-block>
@foreach(['count'=>'Publicadas','actions'=>'Interacciones','views'=>'Vistas','shares'=>'Compartidos','likes'=>'Reacciones','comments'=>'Comentarios','impressions'=>'Impresiones','reach'=>'Alcance sumado'] as $k=>$label)
<div class="box tile"><span class="stamp">{{$label}}</span><strong>{{$fmt($s[$k])}}</strong>
@if(isset($old[$k],$s[$k]))
<span class="{{$s[$k]>=$old[$k]?'plus':'minus'}}">{{$s[$k]>$old[$k]?'+':''}}{{$fmt($s[$k]-$old[$k])}} · antes {{$fmt($old[$k])}}</span>
@else <small>Sin comparación</small> @endif</div>
@endforeach</div>
@include('centro.charts')
<div class="box" data-live-block><h2>Rendimiento por red</h2><div class="tablewrap"><table><thead><tr><th>Red</th><th>Medidas / publicadas</th>@foreach($fields as $l)<th>{{$l}}</th>@endforeach<th>Tasa</th></tr></thead><tbody>
@forelse($d['groups'] as $n=>$g)<tr><td><b>{{$n}}</b></td><td>{{$g['samples']}} / {{$g['count']}}</td>@foreach($fields as $k=>$l)<td>{{$fmt($g[$k])}}</td>@endforeach<td>{{isset($g['rate'])?$g['rate'].' %':'—'}}</td></tr>@empty<tr><td colspan="10">No hay publicaciones confirmadas para estos filtros.</td></tr>@endforelse
</tbody></table></div><small>Interacciones = reacciones + comentarios. Tasa = interacciones / alcance × 100 en piezas con ambas cifras y alcance positivo. Una misma persona puede contar en varias piezas.</small></div>
<div class="duo" data-live-block style="align-items:start">
<section class="box"><h2>Interacciones por hora programada</h2>
@php($max=max(1,collect($d['hours'])->max('avg')))
@if(($s['actions']??0)>0)
@foreach($d['hours'] as $when=>$v)<div class="row"><span class="grow">{{$when}} · {{$v['n']}} medidas</span><b>{{$v['avg']}} en promedio</b></div><div class="bar"><i style="width:{{100*$v['avg']/$max}}%"></i></div>@endforeach
@else<p>Todavía no hay interacciones para comparar horarios.</p>@endif</section>
<section class="box csHighlights"><h2>Contenido destacado</h2>@forelse($d['top'] as $i=>$row)<div class="entry"><b>{{1+$i}} · {{$row['net']}} · {{$row['actions']}} interacciones</b><br>{{$row['body']}}</div>@empty<p>Aún no hay suficientes interacciones para determinar el contenido destacado.</p>@endforelse</section>
<section class="box"><h2>Comunidad por red</h2><p>Seguidores registrados por fecha, independientes de la campaña.</p>
@forelse($d['audience'] as $n=>$v)<b>{{$n}} · {{$fmt(end($v))}} seguidores</b><p>{{array_key_first($v)}} → {{array_key_last($v)}} · Variación {{count($v)>1?$fmt(end($v)-reset($v)):'—'}}</p>
@foreach($v as $date=>$f)<small>{{$date}} · {{$fmt($f)}}</small><div class="bar"><i style="width:{{100*$f/max(1,max($v))}}%"></i></div>@endforeach
@empty<p>Aún no hay registros de seguidores.</p>@endforelse
@if($admin&&$write&&!$saved)<details class="noprint"><summary>Registrar o corregir seguidores</summary><form method="post" class="ctrl">@csrf<label>Red<select name="network">@foreach($networks as $n)<option @selected($d['net']===$n)>{{$n}}</option>@endforeach</select></label><label>Fecha<input type="date" required name="date" max="{{$today}}" value="{{$today}}"></label><label>Seguidores<input type="number" min="0" name="followers" required></label><button name="action" value="audience">Guardar</button></form></details>@endif</section></div>
@if(!$saved&&$page==='analisis')
<details class="box"><summary>Historial diario de la empresa · últimos 14 cortes</summary><p>Cada corte incluye las publicaciones de los últimos 30 días, incluido el día del corte. Se consideran todas las redes y campañas.</p>
@forelse($history as $date=>$groups)<p>{{$date}} · {{collect($groups)->sum('count')}} publicadas · {{collect($groups)->sum('samples')?collect($groups)->sum('actions'):'—'}} interacciones</p>@empty<p>El primer corte aparecerá al ejecutarse la tarea diaria.</p>@endforelse</details>
<section data-live-block data-csp="details.entry" class="box noprint"><h2>Medición por publicación</h2><p>Se priorizan los datos de la API. TikTok requiere un video público y permiso de lectura. Puedes completar el alcance y las impresiones manualmente.</p>
@foreach($d['rows'] as $row)<details class="entry"><summary>{{$row['slot']}} · {{$row['net']}} · {{$row['body']}}</summary>
<p>Última consulta con datos · {{$row['checked']??'Sin registro'}} · Interacciones {{$fmt($row['actions'])}}</p>
@if($admin&&$write)<form class="ctrl" method="post">@csrf<input type="hidden" name="id" value="{{$row['id']}}"><label>Alcance<input type="number" min="0" name="reach" value="{{$row['reach']??''}}"></label><label>Impresiones<input type="number" min="0" name="impressions" value="{{$row['impressions']??''}}"></label><button name="action" value="extra">Guardar</button></form>@endif</details>@endforeach</section>
@endif
</div>
@endsection
