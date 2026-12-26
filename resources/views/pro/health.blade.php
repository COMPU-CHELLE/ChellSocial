@php
$worker=Cache::get('chell_worker');$stamp=fn($t)=>$t?date_create('@'.(int)$t)->setTimezone($day->timezone)->format('d/m/Y H:i'):'Sin registro';
$nets=App\Services\Platform::networks($b->id);$channels=DB::table('channels')->where('brand_id',$b->id)->get()->keyBy('network');$sync=$c->rows('syncLog');
$limit=App\Services\Platform::limits($b->plan)['mb']??0;$used=round($c->diskUsage()/1048576,2);
$failed=$c->postsAll()->whereIn('delivery',['Revisar','Fallida'])->latest('updated_at')->limit(25)->get();$queue=$c->postsAll()->whereIn('delivery',['En cola','Enviando','Esperando','Procesando']);
@endphp
<div class="proGrid"><article class="box"><h3>Procesador</h3><b class="{{$worker?'good':'warn'}}">{{$worker?'Señal reciente':'Sin señal en 5 minutos'}}</b><p>Métricas externas · {{config('studio.stats')?'activas':'desactivadas'}}</p><p>Último ciclo de sincronización · {{$stamp(Cache::get('cs:sync:'.$b->id.':last'))}}</p></article>
<article class="box"><h3>Entregas activas</h3><strong class="metric">{{(clone $queue)->count()}}</strong><a href="{{$base}}?page=envios">{{$queue->where('slot','<',now($day->timezoneName)->subMinutes(30))->count()}} con más de 30 minutos de retraso</a></article>
<article class="box"><h3>Almacenamiento</h3><strong class="metric">{{$used}} MB</strong>{{$limit?$limit.' MB de cuota':'Sin cuota adicional'}}@if($limit)<progress value="{{$used}}" max="{{$limit}}"></progress>@if($used>=.85*$limit)<b class="warn">Espacio próximo a agotarse</b>@endif @endif</article>
<article class="box"><h3>{{$b->plan}}</h3>Vigencia · {{$b->paid_until??'Sin fecha límite'}} @if($b->suspended||($b->paid_until&&$b->paid_until<=$day->addDays(7)->toDateString()))<p class="warn">Revisa tu suscripción.</p>@endif</article></div>
<div class="bar101" aria-label="Secciones">
<button type="button" data-show="networks">Conexiones</button><button type="button" data-show="delivery">Entregas</button><button type="button" data-show="prefs">Preferencias</button><button type="button" data-show="events">Historial</button></div>
<section class="module101" data-pane="networks">
<article class="box"><div class="row"><h2 class="grow">Conexiones</h2><a href="{{$base}}?page=redes">Gestionar redes</a></div>
<div class="proGrid">@foreach(['Facebook','Instagram','YouTube','TikTok','LinkedIn'] as $net)
@php($expires=$net==='LinkedIn'?((new App\Services\LinkedChannel($b->id))->active()['expires']??null):($channels->get($net)?->expires))
@php($auto=filled($channels->get($net)?->renewal))
@php($failedRenew=$auto&&Cache::has("renew-failed:{$b->id}:$net:$expires"))
<div class="entry"><div class="netRow">@include('pro.icon') <b>{{$net}}</b></div>
<span class="signal {{in_array($net,$nets)?'good':'idle'}}">{{in_array($net,$nets)?'Vinculada':'Sin vincular'}}</span>
@if($expires)<small class="{{$failedRenew?'fault':(!$auto&&$expires<time()+604800?'warn':'')}}">Token · {{$stamp($expires)}}<br>{{$failedRenew?'Falló la renovación. Revisa la conexión.':($auto?'Renovación automática al usar':'Renovación manual')}}</small>@endif
@foreach($sync->where('net',$net) as $row)
@php($oldDisabled=$net==='YouTube'&&str_contains($row['detail']??'','Comentarios desactivados'))
@if($oldDisabled)
<small>Comentarios · última lectura correcta · {{$stamp($row['last'])}}</small>
@else
<small class="{{$row['ok']?'':'warn'}}">{{$row['ok']?'✓':'⚠'}} {{$row['what']}} · {{$stamp($row['last'])}} @if($row['last']) · hace {{max(0,intdiv(time()-$row['last'],60))}} min @endif @if(!$row['ok'])<br>Último intento · {{$stamp($row['date']??null)}}<br>{{$row['detail']??'Consulta fallida'}}@endif</small>
@endif
@endforeach
</div>@endforeach</div></article>
@php($checks=$c->rows('ytCheck')->take(15))
@if($checks->isNotEmpty())
<details class="box"><summary>YouTube · últimas consultas de comentarios por publicación</summary>
@if($checks->contains(fn($x)=>str_contains($x['detail']??'', 'Permisos de lectura insuficientes')))
<p>Google denegó la lectura. En YouTube elige Renovar acceso con el mismo canal y permite gestionar contenido. Verifica el resultado tras la siguiente consulta.</p><a href="{{$base}}?page=redes">Revisar permisos de YouTube →</a>
@endif
@foreach($checks as $check)
@if(($check['disabled']??false)||str_contains($check['detail']??'','Comentarios desactivados'))
<a class="entry" href="{{$base}}?page=agenda&edit={{$check['post']}}">#{{$check['post']}} · {{$stamp($check['date'])}}<small>Comentarios desactivados en este video · aviso informativo. Nueva consulta automática en ciclos de 6 horas.</small></a>
@continue
@endif
<a class="entry" href="{{$base}}?page=agenda&edit={{$check['post']}}"><b>#{{$check['post']}}</b> · {{$stamp($check['date'])}}<small class="{{$check['ok']?'good':'warn'}}">{{$check['ok']?'Lectura correcta':($check['detail']??'Consulta fallida')}}</small></a>
@endforeach
</details>
@endif

</section>
<section class="module101" data-pane="delivery">
<article class="box"><h2>Entregas por revisar</h2><p>Comprueba el canal antes de liberar un envío. El reintento requiere nueva autorización.</p>
@forelse($failed as $p)<a class="entry" href="{{$base}}?page=agenda&edit={{$p->id}}&day={{substr($p->slot,0,10)}}">{{$p->network}} · #{{$p->id}} · {{$p->slot}}<small>{{Str::limit($p->result,180)}}</small></a>@empty<p>Sin incidencias de entrega abiertas.</p>@endforelse</article>
@include('pro.coverage30')

</section>
<section class="module101" data-pane="prefs">
<article class="box"><h2>Preferencias de empresa</h2>
@if(auth()->id()===config('studio.superuser'))<a href="{{$base}}?page=admin">Configurar correo e IA en Administración →</a>@endif
@if(in_array(config('mail.default'),['log','array']))<p class="warn">El envío de informes por correo está pendiente de activación.</p>@endif
<form method="post">@csrf<label>Tono e identidad para IA<textarea name="tone" maxlength="300">{{$settings['tone']??''}}</textarea></label>
<label><input type="checkbox" name="mail" value="1" @checked(!empty($settings['mail']))> Enviar el resumen el día 1 a mi correo de administrador ({{auth()->user()->email}})</label>
<button>Guardar preferencias</button></form>
@foreach($c->rows('mailLog')->take(3) as $month=>$doc)<small>{{$month}} · {{$doc['state']}}</small>@endforeach</article>

</section>
<section class="module101" data-pane="events">
@foreach(['incident'=>'Incidencias','activity'=>'Actividad del equipo'] as $kind=>$label)
<details class="box"><summary>{{$label}} · últimos 50 registros</summary><label>Buscar en el historial<input type="search" oninput="this.closest('details').querySelectorAll('.entry').forEach(el=>el.hidden=!el.textContent.toLowerCase().includes(this.value.toLowerCase()))"></label>@forelse($c->rows($kind)->take(50) as $log)<div class="entry">{{$stamp($log['at'])}} · {{$log['text']}}</div>@empty<p>Sin registros desde la instalación.</p>@endforelse</details>
@endforeach

</section>
