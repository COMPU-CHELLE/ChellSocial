@php
$sample30=$c->postsAll()->where('delivery','Publicada')->whereIn('network',['LinkedIn','TikTok'])->orderByDesc('slot')->limit(100)->get(['network','metrics','slot'])->groupBy('network');
@endphp
<details class="box"><summary>Cobertura de métricas · TikTok y LinkedIn</summary>
<p>Últimas 100 publicaciones confirmadas entre ambas redes. Las lecturas ausentes no se cuentan como cero.</p>
@foreach(['TikTok','LinkedIn'] as $name30)
@php
$posts30=$sample30->get($name30,collect());
$stats30=$posts30->map(fn($p)=>json_decode($p->metrics??'{}',true)?:[])->filter(fn($m)=>!empty($m['checked']));
@endphp
<div class="entry"><b>{{$name30}}</b> · {{$stats30->count()}} de {{$posts30->count()}} con medición
@if(!in_array($name30,$nets))<p>Sin conexión. <a href="{{$base}}?page=redes">Gestionar redes</a></p>
@elseif($name30==='LinkedIn'&&empty((new App\Services\LinkedChannel($b->id))->active()['read']))<p>La cuenta no informa permiso de lectura.</p>
@elseif(!$stats30->count())<p>Aún no hay lecturas confirmadas. Revisa los permisos de la aplicación y la sincronización.</p>
@endif
@if($stats30->count())
<p>Última lectura · {{$stats30->max('checked')}}</p>
@foreach(['views'=>'Vistas','likes'=>'Reacciones','comments'=>'Comentarios','shares'=>'Compartidos'] as $key30=>$text30)
@php($values30=$stats30->pluck($key30)->filter(fn($v)=>is_numeric($v)))
@if($values30->count())<span>{{$text30}} · {{number_format($values30->sum(),0,',','.')}} ({{$values30->count()}} piezas) </span>@endif
@endforeach
@endif</div>
@endforeach
</details>
