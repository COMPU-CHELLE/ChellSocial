<div style="font:15px Arial;color:#163253;max-width:640px"><h1>{{$b->name}} · {{$month}}</h1><p>Resumen mensual de ChellSocial</p>
@foreach($d['groups'] as $net=>$row)<p><strong>{{$net}}</strong> · {{$row['count']}} publicaciones · {{$row['actions']??'—'}} interacciones · {{$row['views']??'—'}} vistas</p>@endforeach
<p>Atención · {{$s['total']['in']}} entradas · {{$s['total']['out']}} respuestas · {{$s['total']['waiting']}} pendientes al cierre</p>
@foreach($s['agents'] as $name=>$n)<p>{{$name}} · {{$n}} respuestas</p>@endforeach
<a href="{{url('/empresa/'.$b->id.'/centro/informes').'?from='.$d['from'].'&to='.$d['to']}}">Abrir informe con gráficas, Excel y PDF</a></div>
