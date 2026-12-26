<style>
.d24 .toolbar24,.d24 .dtiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(138px,1fr));align-items:end;gap:10px;margin-bottom:14px}
.d24 .dtiles a{display:grid;gap:6px;min-height:87px;padding:13px;background:var(--paper);border:1px solid var(--line);color:var(--ink);border-radius:14px}
.d24 .dtiles a[aria-current=true]{box-shadow:inset 0 -4px var(--accent);border-color:var(--accent)}
.d24 .dtiles strong{font-size:24px}.d24 .delivery24{display:grid;grid-template-columns:110px minmax(0,1fr) 130px;align-items:center;gap:12px;padding:14px 0;border-bottom:1px solid var(--line);color:var(--ink);overflow-wrap:anywhere}
.d24 .delivery24 small{display:block;margin-top:4px}.d24 .delivery24:hover{background:var(--bg)}
@media(max-width:630px){.d24 .delivery24{grid-template-columns:1fr;gap:4px}.d24 .dtiles{grid-template-columns:1fr 1fr}}
</style>
<section class="box d24">
<div class="row"><h2 class="grow">Control de entregas</h2><a href="{{$base}}?page=agenda">Ver calendario →</a></div>
<p>Por fecha programada en {{$today->timezoneName}}. Las tarjetas incluyen todo el período filtrado. Elige una para ver el detalle.</p>
<form class="toolbar24"><input type="hidden" name="page" value="envios">
<label>Período<select name="range">@foreach(['hoy'=>'Hoy','semana'=>'Últimos 7 días','todo'=>'Todas las fechas'] as $code=>$title)<option value="{{$code}}" @selected($outbox['range']===$code)>{{$title}}</option>@endforeach</select></label>
<label>Red<select name="network"><option value="">Todas</option>@foreach($networks as $n)<option @selected(request('network')===$n)>{{$n}}</option>@endforeach</select></label>
<label>Buscar<input name="needle" value="{{request('needle')}}" placeholder="Texto o #ID"></label><button>Aplicar filtros</button><a href="{{$base}}?page=envios">Limpiar</a></form>
<div class="dtiles">
@foreach(App\Services\DeliveryOverview::GROUPS as $key=>[$title,$states])
@if($key!=='other'||$outbox['counts'][$key])
<a aria-current="{{$outbox['filter']===$key?'true':'false'}}" href="{{$base}}?{{http_build_query(['page'=>'envios','bucket'=>$outbox['filter']===$key?'':$key]+request()->only(['network','needle','range']))}}"><span>{{$title}}</span><strong>{{$outbox['counts'][$key]}}</strong></a>
@endif
@endforeach
</div>
@php($rows24=$outbox['rows'])
<div class="row"><b class="grow">{{$rows24->total()}} resultados</b><small>Página {{$rows24->currentPage()}} de {{$rows24->lastPage()}}</small></div>
@forelse($rows24 as $p)
<a class="delivery24" href="{{$base}}?page=agenda&day={{substr($p->slot,0,10)}}&edit={{$p->id}}">
<span><b>{{$p->network}}</b><small>#{{$p->id}}</small></span>
<span>{{Str::limit($p->body,95)}}<small>{{Str::limit($p->result??'',145)}} {{$p->remote_id}}</small></span>
<span><b>{{$p->delivery??'Sin autorización'}}</b><small>{{substr($p->slot,0,16)}}</small></span>
</a>
@empty<p>Sin entregas para esta selección.</p>@endforelse
<div class="row">@if($rows24->previousPageUrl())<a href="{{$rows24->previousPageUrl()}}">← Anterior</a>@endif @if($rows24->nextPageUrl())<a href="{{$rows24->nextPageUrl()}}">Siguiente →</a>@endif</div>
</section>
