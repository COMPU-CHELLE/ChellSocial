@extends('base')
@section('content')
@include('centro.style')
@php
$channels=[...$networks,'WhatsApp','Correo'];
$sample=App\Services\Attention::stats($threads,$sinceStamp,$untilStamp)['total']['wait'];
$avg=collect($sample)->avg();
@endphp
<style>
.cx .chat{align-items:start}.cx #csList{display:block;padding:5px;max-height:72vh;min-width:0;overflow-y:auto}.cx .csLine{display:grid;grid-template-columns:46px minmax(0,1fr);align-items:center;gap:10px;padding:11px 10px 10px 5px;border-bottom:1px solid var(--line);text-decoration:none;color:var(--ink);border-radius:9px}.csLine:hover{background:var(--bg)}.cx .csLine.chosen{background:color-mix(in srgb,var(--accent) 9%,var(--paper));box-shadow:inset 3px 0 var(--accent)}.csLeft{display:grid;justify-items:center;gap:4px}.csIcon,.csIcon svg{display:block;width:29px;height:29px;border-radius:8px}.csIcon b{display:grid;place-items:center;height:100%;background:#263554;color:white;border-radius:8px}.csLine time{font:500 11px/1.2 system-ui;color:var(--mute);white-space:nowrap}.csName{display:flex;align-items:center;gap:7px}.csName strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:14px}.csName i{width:8px;height:8px;flex:none;background:#14ac96;border-radius:50%}.csName time{margin-left:auto}.csCopy{min-width:0}.csExcerpt{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;color:var(--mute);font-size:13px;line-height:1.4;margin-top:3px}.cx #csSync{display:block;font-size:13px;letter-spacing:normal;margin-top:8px;white-space:pre-wrap;color:#a3efde}.cx #csSync.warn{color:#ffdfa1}
@media(max-width:800px){.cx #csList{max-height:34vh}}
</style>
@php
$localZone=new DateTimeZone(App\Services\BrandClock::zone($b->id));
$threads=$threads->sortByDesc(fn($t)=>$t['items']->reject(fn($m)=>($m['mode']??'')==='note')->last()['time']??$t['time']);
@endphp
<div class="cx">
<div class="hero"><small>{{mb_strtoupper($b->name)}} · ATENCIÓN</small><h1>Bandeja unificada</h1><p>{{ $admin?'Mensajes de Facebook e Instagram y comentarios de publicaciones recientes. Actualización automática.':'Las conversaciones guardadas se actualizan cada minuto.' }} Los registros internos y las notas se comparten con administradores y editores de la empresa.</p>
<small id="csSync" role="status" aria-live="polite">{{$autoStatus??"Actualizando…"}}</small><div class="row" id="csTotals"><b>{{$threads->count()}} conversaciones</b> · {{$threads->where('state','Nuevo')->count()}} nuevas · {{$threads->where('state','Resuelto')->count()}} resueltas · Primera respuesta media {{is_null($avg)?'—':round($avg).' min'}}</div></div>
<div class="box">
@if($admin)
<a class="pill" href="{{$url}}?export=leads">Exportar oportunidades · CSV</a><details><summary>Configurar conexión de Meta</summary>
@if($metaPage)
<div class="row"><form method="post" action="{{$base}}/facebook">@csrf<input type="hidden" name="page" value="{{$metaPage}}"><input type="hidden" name="inbox" value="1"><label><input type="checkbox" name="insights" value="1"> Incluir estadísticas de Meta</label><button class="soft">Autorizar bandeja de Meta</button></form>
<form method="post" action="{{$url}}">@csrf<button class="soft" name="action" value="unlink">Desconectar bandeja</button></form></div>
<p>Se conserva la conexión de publicación. Autoriza los mensajes y comentarios de la misma página.</p>
@else<p>Para usar Meta primero conecta tu página desde Redes sociales.</p>@endif
<p>Los mensajes se consultan en segundo plano y los comentarios de las publicaciones recientes se revisan por turnos. La disponibilidad depende de los permisos de cada red.</p></details>
@endif
<details><summary>Registrar una consulta de otro canal</summary><form action="{{$url}}" method="post" class="ctrl">@csrf<label>Canal<select name="channel">@foreach($channels as $n)<option>{{$n}}</option>@endforeach</select></label><label>Contacto<input required name="name" maxlength="100"></label><label>Mensaje<textarea required name="body" maxlength="1000"></textarea></label><button name="action" value="manual">Guardar registro interno</button></form></details>
<form class="ctrl"><label>Período<select name="period" onchange="this.form.querySelectorAll('.customDate').forEach(x=>x.hidden=this.value!=='custom')">@foreach(['all'=>'Todo el historial','today'=>'Hoy','week'=>'Últimos 7 días','month'=>'Últimos 30 días','custom'=>'Personalizado'] as $key=>$text)<option value="{{$key}}" @selected($period===$key)>{{$text}}</option>@endforeach</select></label>
<label class="customDate" @if($period!=='custom') hidden @endif>Desde<input type="date" name="since" value="{{$period==='custom'?$sinceLabel:$today}}"></label>
<label class="customDate" @if($period!=='custom') hidden @endif>Hasta<input type="date" name="until" value="{{$untilLabel}}"></label>
<label>Tipo<select name="kind"><option value="">Todos</option>@foreach(['Mensaje','Comentario','Registro'] as $kind)<option @selected(request('kind')===$kind)>{{$kind}}</option>@endforeach</select></label>
<label>Atención<select name="focus"><option value="">Todas</option>
@foreach(['unread'=>'Sin leer','waiting'=>'Sin respuesta','leads'=>'Oportunidades'] as $code27=>$text27)
<option value="{{$code27}}" @selected(request('focus')===$code27)>{{$text27}}</option>
@endforeach
</select></label><label>Buscar<input name="q" placeholder="Nombre, texto o etiqueta" value="{{request('q')}}"></label>
<label>Canal<select name="channel"><option value="">Todos</option>@foreach($channels as $n)<option @selected(request('channel')===$n)>{{$n}}</option>@endforeach</select></label>
<label>Estado<select name="state"><option value="">Todos</option>@foreach(['Nuevo','Pendiente','En curso','Resuelto'] as $v)<option @selected(request('state')===$v)>{{$v}}</option>@endforeach</select></label>
<label>Responsable<select name="owner"><option value="">Equipo</option>@foreach($team as $id=>$name)<option value="{{$id}}" @selected(request('owner')==$id)>{{$name}}</option>@endforeach</select></label><button>Filtrar</button><a href="{{$url}}">Limpiar</a></form></div>
<div class="box row"><strong>{{$waiting27}} sin respuesta</strong> · {{$threads->count()}} conversaciones
@foreach($threads->countBy('net') as $network27=>$n27)
<a class="soft" href="{{request()->fullUrlWithQuery(['channel'=>$network27,'thread'=>null,'pg'=>1])}}">{{$network27}} · {{$n27}}</a>
@endforeach
</div>
@include('centro.attention')
<label>Buscar entre las conversaciones visibles<input type="search" placeholder="Nombre o mensaje" oninput="document.querySelectorAll('#csList .csLine').forEach(el=>el.style.display=el.textContent.toLowerCase().includes(this.value.toLowerCase())?'':'none')" id="filter103"></label>
<div class="chat">
<section class="box scroll" data-csp="a.csLine" id="csList" aria-label="Conversaciones">
@forelse($threads as $k=>$t)
@php
$recent=$t['items']->reject(fn($m)=>($m['mode']??'')==='note')->last()??$t;
$stamp=date_create('@'.$recent['time'])->setTimezone($localZone);
@endphp
<a class="csLine {{$thread['thread']===$k?'chosen':''}}" href="{{$url}}?{{http_build_query(['thread'=>$k]+request()->only(['focus','channel','kind','state','q','owner','period','since','until']))}}" title="{{$t['net']}} · {{$t['state']}} · {{$team[$t['meta']['owner']??0]??'Sin asignar'}}">
<span class="csLeft">
<span class="csIcon" role="img" aria-label="{{$t['net']}}">
@if($t['net']==='Instagram')
<svg viewBox="0 0 32 32" style="background:radial-gradient(circle at 25% 105%,#ffd35a 4%,#f74c40 34%,#ce2080 62%,#6542cd 94%)" fill="none" stroke="white" stroke-width="2.1"><rect x="5.8" y="5.8" width="20.4" height="20.4" rx="6"/><circle cx="16" cy="16" r="5"/><circle cx="22.4" cy="9.8" r="1.4" fill="white" stroke="none"/></svg>
@elseif($t['net']==='Facebook')
<svg viewBox="0 0 32 32" style="background:#1877f2" fill="white"><path d="M18.9 32V20h4.3l.7-5h-5V11c0-1.5.6-2.6 2.7-2.6h2.6V4a32 32 0 0 0-4-.3c-4.2 0-7 2.5-7 7.1V15H9v5h4.2v12z"/></svg>
@elseif($t['net']==='YouTube')
<svg viewBox="0 0 32 32"><rect y="5" width="32" height="22" rx="6" fill="#f01436"/><path d="M13 11v10l9-5z" fill="white"/></svg>
@elseif($t['net']==='LinkedIn')<b style="background:#0a66c2">in</b>
@else <b>{{mb_substr($t['net'],0,2)}}</b> @endif
</span>
<time title="{{$stamp->format('d/m/Y H:i')}}">{{$stamp->format('d/m')}}</time>
</span>
<span class="csCopy"><span class="csName"><strong>{{$t['name']}}</strong>@if(($lastRead[$k]??0)<$t['time']&&$t['state']==='Nuevo')<i aria-label="Sin leer" title="Sin leer"></i>@endif<time>{{$stamp->format('H:i')}}</time></span>
<span class="csExcerpt"><b>{{$t['type']}} · </b>{{isset($recent['agent'])?'Equipo · ':''}}{{Str::limit(Str::squish($recent['body']),100)}}</span></span>
</a>
@empty<p style="padding:16px">No hay conversaciones con estos filtros.</p>@endforelse
</section>
<section class="box" id="csActive" data-thread="{{$thread['thread']??''}}">
@if($thread)
@php($meta=$thread['meta'])
<a href="{{$base}}/pro/crm?contact={{$thread['thread']}}#ficha">Abrir ficha CRM →</a>
@if($thread['type']==='Mensaje'&&in_array($thread['net'],['Facebook','Instagram'])&&$admin)
<img alt="" width="42" height="42" style="border-radius:50%;object-fit:cover" referrerpolicy="no-referrer" src="{{$base}}/avatar/{{$thread['thread']}}" onerror="this.hidden=true">
@endif
<h2>{{$thread['name']}} · {{$thread['net']}}</h2>
@if($original)
<details class="box"><summary>Publicación original #{{$original->id}} · {{$original->slot}}</summary><b>{{$original->headline}}</b><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{Str::limit($original->body,600)}}</p></details>
@endif
@if($admin && $thread['net']==='YouTube' && $thread['type']==='Comentario' && !$ytReady)
<small>Respuesta pública no disponible. Verifica la publicación original, el canal, el permiso de comentarios y el modo real de YouTube.</small>
@endif
<p id="csThreadState">{{$thread['type']}} · {{$thread['state']}} {{!empty($meta['lead'])?'· Oportunidad comercial':''}}</p>
<form class="ctrl" method="post" action="{{$url}}">@csrf<input type="hidden" name="thread" value="{{$thread['thread']}}">
<label>Asignar<select name="owner"><option value="">Sin asignar</option>@foreach($team as $id=>$name)<option value="{{$id}}" @selected(($meta['owner']??null)==$id)>{{$name}}</option>@endforeach</select></label>
<label>Estado<select name="state">@foreach(['Pendiente','En curso','Resuelto'] as $v)<option @selected($thread['state']===$v)>{{$v}}</option>@endforeach</select></label>
<label>Etiqueta<input name="tag" value="{{$meta['tag']??''}}" maxlength="50"></label><label @if(request()->attributes->get("noCrm29")) hidden @endif><input type="checkbox" name="lead" value="1" @checked($meta['lead']??false)> Oportunidad</label><button name="action" value="organize">Actualizar</button></form>
<div class="scroll" id="dialogue">@foreach($thread['items'] as $m)
<div class="bubble {{isset($m['agent'])?($m['mode']==='note'?'note':'out'):''}}"><small>{{$m['agent']??$m['name']}} · {{date_create('@'.$m['time'])->setTimezone($localZone)->format('d/m/Y H:i')}} {{isset($m['agent'])?($m['mode']==='note'?'· Nota interna':(!empty($m['external'])?'· Respuesta externa registrada':'· Enviado')):''}}</small><br>{{$m['body']}}
@foreach($m['photos']??[] as $img)
@if(App\Services\Bandeja::mediaUrl($img))<br><img loading="lazy" referrerpolicy="no-referrer" style="max-width:min(280px,100%)" src="{{$img}}" alt="Imagen de Meta no disponible o vencida">@endif
@endforeach
@if(!empty($m['photoId']))<br><img loading="lazy" style="max-width:min(280px,100%)" src="{{$base}}/foto/{{$m['photoId']}}" alt="Imagen enviada">@endif
</div>
@endforeach</div><script>const dialogue=document.getElementById('dialogue');dialogue.scrollTop=dialogue.scrollHeight</script>
@if($thread['url'])<a href="{{$thread['url']}}" target="_blank" rel="noopener">Abrir en {{$thread['net']}} ↗</a>@endif
@if($templates->count())<label>Respuestas rápidas<select onchange="if(this.value)document.getElementById('response').value=this.value"><option value="">Seleccionar</option>@foreach($templates as $text)<option value="{{$text}}">{{Str::limit($text,55)}}</option>@endforeach</select></label>@endif
@if($admin&&$thread['type']==='Mensaje'&&in_array($thread['net'],['Facebook','Instagram'])&&time()-$thread['time']<86400)
<details><summary>Enviar imagen por mensaje privado</summary>
<form method="post" enctype="multipart/form-data" action="{{$url}}">@csrf<input type="hidden" name="thread" value="{{$thread['thread']}}">
<label>JPG o PNG · hasta 4 MB<input name="photo" type="file" accept="image/png,image/jpeg" required></label>
<label><input type="checkbox" name="confirm" value="1" required> Confirmo el envío real de esta imagen a {{$thread['name']}}.</label>
<button name="action" value="reply">Enviar imagen</button></form></details>@endif
<form method="post" action="{{$url}}">@csrf<input type="hidden" name="thread" value="{{$thread['thread']}}"><label>Texto<textarea id="response" name="body" rows="4" required maxlength="1000">{{session('draft')}}</textarea></label>
<div class="row"><button name="action" value="note">Guardar nota interna</button><button class="soft" name="action" value="external">Registrar respuesta ya enviada fuera</button><button name="action" class="soft" value="template">Guardar como plantilla del equipo</button></div>
@if($admin&&$thread['account']&&($ytReady||in_array($thread['net'],['Facebook','Instagram'])))
@if($thread['type']==='Mensaje'&&time()-$thread['time']>=86400)<p>Plazo de 24 horas agotado. Consulta el canal original.</p>
@else
<p><label><input type="checkbox" name="confirm" value="1"> Confirmo el envío real a {{$thread['name']}} como {{$thread['type']==='Mensaje'?'mensaje privado':'comentario público'}}.</label></p>
<button name="action" value="reply" onclick="return confirm('¿Enviar este texto a {{$ytReady?'YouTube como respuesta pública':'Meta'}} ahora?')">Enviar por {{$thread['net']}}</button>
@endif
@endif</form>
@if($ai)<form method="post">@csrf<input type="hidden" name="thread" value="{{$thread['thread']}}"><button class="soft" name="action" value="suggest" onclick="return confirm('¿Compartir el último mensaje entrante con el proveedor de IA para redactar un borrador?')">Sugerir respuesta con IA</button></form>@endif
@else<h2>Comienza una conversación</h2><p>Consulta los canales conectados o registra una consulta que recibiste por otro medio. Las notas internas nunca se envían a las redes.</p>@endif</section></div></div>
<script>
(()=>{
const get=id=>document.getElementById(id), status=get('csSync');
const csrf=document.querySelector('input[name="_token"]').value;
const page=new URL(location.href);
page.searchParams.delete('export');
let busy=false, timer, stopped=false;
function update(id,source){
 const current=get(id),fresh=source.getElementById(id);
 if(!current||!fresh||current.innerHTML===fresh.innerHTML)return;
 const top=current.scrollTop, bottom=current.scrollHeight-current.clientHeight-top<55;
 current.replaceChildren(...fresh.childNodes);if(id==='csList')get('filter103')?.dispatchEvent(new Event('input'));
 current.scrollTop=id==='dialogue'&&bottom?current.scrollHeight:top;
}
async function sync(){
 clearTimeout(timer);
 if(stopped||busy||document.hidden)return;
 busy=true;
 const controller=new AbortController(),limit=setTimeout(()=>controller.abort(),32000);
 try{
 const selected=get('csActive').dataset.thread;
 const body=new URLSearchParams({action:'autoInbox',_token:csrf});
 if(selected)body.set('thread',selected);
 const r=await fetch(page,{method:'POST',body,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'text/html'},cache:'no-store',signal:controller.signal});
 if(r.redirected||[401,403,419].includes(r.status)){stopped=true;throw Error();}
 if(!r.ok)throw Error();
 const doc=new DOMParser().parseFromString(await r.text(),'text/html');
 const result=doc.getElementById('csSync'),active=doc.getElementById('csActive');
 if(!result||!active||!doc.getElementById('csList'))throw Error();
 update('csStats',doc);update('csTotals',doc);update('csList',doc);
 if(!selected&&active.dataset.thread){
 get('csActive').replaceWith(active);
 const box=get('dialogue');if(box)box.scrollTop=box.scrollHeight;
 }else if(selected&&active.dataset.thread===selected){
 update('dialogue',doc);update('csThreadState',doc);
 }
 status.textContent=result.textContent.trim()+'  ·  '+new Date().toLocaleTimeString('es-CO',{hour:'2-digit',minute:'2-digit'});
 status.classList.toggle('warn',/revisar|pendiente/.test(status.textContent));
 }catch(e){
 status.textContent=stopped?'Revisa tu sesión y vuelve a abrir la bandeja.':'No se pudo actualizar. Reintentando en un minuto.';
 status.classList.add('warn');
 }finally{
 clearTimeout(limit);busy=false;
 if(!stopped&&!document.hidden)timer=setTimeout(sync,60000);
 }
}
document.addEventListener('visibilitychange',()=>{if(document.hidden)clearTimeout(timer);else sync()});
sync();
})();
</script>
@endsection
