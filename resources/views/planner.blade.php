@extends('base')
@section('content')
@php
$base='/empresa/'.$b->id;
$inactive=$b->suspended||($b->paid_until&&$b->paid_until<$today->toDateString());
$write=$b->role!=='Lectura'&&!$inactive;
$mayCompose29=$b->role==='Admin'||!in_array('compose',(new App\Services\Workspace27($b->id))->personal('deny27'));
$showCreate=$write&&$mayCompose29&&(!request()->attributes->get('limited28')||!in_array('agenda',App\Services\Access28::hidden($b->id)))&&in_array($page,['inicio','agenda','campana','archivos'],true);
$link=fn($args=[])=>$base.'?'.http_build_query(array_merge(['day'=>$day->toDateString(),'view'=>$view,'page'=>$page],request()->only(['network','q','state']),$args));
$week=fn($date)=>$link(['day'=>$date->toDateString()]);
$dates=collect(range(0,$days-1))->map(fn($i)=>$start->addDays($i));
$groups=$posts->groupBy(fn($p)=>substr($p->slot,0,10));
$names=['campana'=>'Campañas','admin'=>'Administración','envios'=>'Envíos','inicio'=>'Resumen','agenda'=>'Planificación','archivos'=>'Multimedia','marca'=>'Identidad de empresa','planes'=>'Automatizaciones','datos'=>'Analítica local','redes'=>'Redes sociales','perfil'=>'Mi perfil','ia'=>'Asistente IA'];
$labels=['Instagram'=>'◎','Facebook'=>'f','LinkedIn'=>'in','YouTube'=>'▶','TikTok'=>'♪'];
@endphp
<div class="row heading"><div class="grow"><small>{{$today->timezoneName}} · {{mb_strtoupper($today->locale('es')->isoFormat('ddd D MMM YYYY'))}}</small><h1>{{$names[$page]}}</h1></div>
@if($showCreate)<a class="btn" href="{{$link(['new'=>1])}}">＋ Nueva publicación</a>@endif</div>
@if($inactive)<aside>Plan inactivo. La edición del calendario y las entregas están bloqueadas.</aside>@endif
@if($page==='inicio') @include('pro.home') @endif
@if($page==='ia') @include('pro.style') @include('pro.ideas') @endif
@if($page==='datos') @include('results') @endif
@if(in_array($page,['inicio','agenda','datos']))
@if($page==='inicio')<details class="box" @if(request()->hasAny(['day','view'])) open @endif><summary>Agenda del periodo</summary>@endif
<div class="row controls"><h2 class="grow">{{$view==='mes'?$start->locale('es')->isoFormat('MMMM YYYY'):($view==='dia'?$start->locale('es')->isoFormat('ddd D MMM YYYY'):$start->locale('es')->isoFormat('D MMM').' – '.$end->subDay()->locale('es')->isoFormat('D MMM YYYY'))}}</h2>
<div class="tabs">@foreach(['dia'=>'Día','semana'=>'Semana','mes'=>'Mes'] as $k=>$txt)<a href="{{$link(['view'=>$k])}}" class="{{$view===$k?'selected':''}}">{{$txt}}</a>@endforeach</div>
<a class="soft" href="{{$week($prev)}}" aria-label="Anterior">←</a><a class="soft" href="{{$week($today)}}">Hoy</a><a class="soft" href="{{$week($end)}}" aria-label="Siguiente">→</a></div>
@if($page==='agenda')
<form class="row filters"><input type="hidden" name="day" value="{{$day->toDateString()}}"><input type="hidden" name="view" value="{{$view}}">
<input type="search" placeholder="Buscar en el texto" name="q" value="{{request('q')}}" aria-label="Buscar">
@foreach(['network'=>['Todas las redes',$networks],'state'=>['Todos los estados',['Borrador','Planificada']]] as $k=>[$title,$options])
<select aria-label="{{$title}}" name="{{$k}}" onchange="this.form.requestSubmit()"><option value="">{{$title}}</option>@foreach($options as $n)<option @selected(request($k)===$n)>{{$n}}</option>@endforeach</select>
@endforeach<button class="soft">Buscar</button><a href="{{$link(['q'=>null,'network'=>null,'state'=>null])}}">Limpiar</a></form>
@include('pro.calendar')
@include('pro.organizer')
<div class="gridcal {{$view}}">
@if($view==='mes')@for($j=1;$j<$start->dayOfWeekIso;$j++)<div class="blank"></div>@endfor @endif
@foreach($dates as $date)
@php($ds=$date->toDateString())
<section data-drop="{{$ds}}" class="column {{$ds===$today->toDateString()?'today':''}}">
<div class="row"><a href="{{$link(['view'=>'dia','day'=>$ds])}}">{{$date->locale('es')->isoFormat('ddd D')}}</a>@if($showCreate)<a class="plus" href="{{$link(['day'=>$ds,'new'=>1])}}">＋</a>@endif</div>
@php($daily=collect($groups->get($ds,[])))
<div class="day23">@foreach($daily->countBy('network') as $net23=>$amount23)<a href="{{$link(['network'=>$net23,'view'=>'dia','day'=>$ds])}}">{{$net23}} · {{$amount23}}</a>@endforeach</div>
@forelse($daily as $post)
<a @if(!$post->delivery&&!$post->remote_id&&$write) data-movable="{{$post->id}}" data-original="{{$post->slot}}" @endif style="border-left:4px solid {{['Facebook'=>'#1877f2','Instagram'=>'#db427c','YouTube'=>'#df3434','TikTok'=>'#0c9996','LinkedIn'=>'#0967a1'][$post->network]??'#8791aa'}}" class="card post"  href="{{$link(['day'=>$ds,'edit'=>$post->id])}}" title="{{$post->network}} · {{$post->state}}">
<div class="row"><b class="net {{$post->network}}">{{$labels[$post->network]}}</b><b>{{substr($post->slot,11,5)}}</b></div>
@if($view!=='mes'&&$post->image)<img loading="lazy" src="{{$base}}/imagen/{{$post->id}}" alt="Vista previa">@endif
@if($post->video_id)<small>▶ Video</small>@endif<div class="excerpt">{{Str::limit($post->body,$view==='dia'?5000:110)}}</div><em class="{{$post->state==='Planificada'?'ready':''}}">{{$post->delivery??$post->state}}</em></a>
@empty<div class="empty">Sin contenido</div>@endforelse</section>
@endforeach</div>
@else
<div class="stats">
@foreach(['Publicaciones locales'=>$posts->count(),'Borradores'=>$posts->where('state','Borrador')->count(),'Planificadas'=>$posts->where('state','Planificada')->count(),'Redes con contenido'=>$posts->pluck('network')->unique()->count()] as $label=>$value)
<div class="box"><small>{{$label}}</small><strong>{{$value}}</strong></div>
@endforeach</div>
<div class="split"><article class="box"><div class="row"><h2 class="grow">Contenido por día</h2><a href="{{$link(['page'=>'agenda'])}}">Ver calendario →</a></div>

<div class="chart">@foreach($dates as $dt)
@php($v=count($groups->get($dt->toDateString(),[])))
<a title="{{$dt->format('d/m')}} · {{$v}} publicaciones" href="{{$link(['page'=>'agenda','day'=>$dt->toDateString(),'view'=>'dia'])}}"><b>{{$v}}</b><span style="height:{{max(3,135*$v/max(1,$groups->max(fn($g)=>count($g))))}}px"></span><small>{{$days>7?$dt->day:$dt->locale('es')->isoFormat('ddd')}}</small></a>
@endforeach</div></article>
<article class="box"><h2>Por red social</h2>
@foreach($networks as $net)<a class="row network" href="{{$link(['page'=>'agenda','network'=>$net])}}"><b class="net {{$net}}">{{$labels[$net]}}</b><span class="grow">{{$net}}</span><b>{{$posts->where('network',$net)->count()}}</b></a>@endforeach
</article></div>
<article class="box list" data-csp="a.line"><h2>{{$page==='datos'?'Detalle del periodo':'Agenda del periodo'}}</h2>
@forelse($posts->take($page==='datos'?$posts->count():5) as $p)
<a class="row line" href="{{$base}}?day={{substr($p->slot,0,10)}}&edit={{$p->id}}">@if($p->image)<img src="{{$base}}/imagen/{{$p->id}}" alt="">@endif
<b class="net {{$p->network}}">{{$labels[$p->network]}}</b><span class="grow">{{Str::limit($p->body,85)}}</span><small>{{substr($p->slot,8,2)}}/{{substr($p->slot,5,2)}} · {{substr($p->slot,11,5)}}</small><em class="{{$p->state==='Planificada'?'ready':''}}">{{$p->delivery??$p->state}}</em></a>
@empty<p>Este periodo está vacío. Crea una publicación o elige otra fecha.</p>@endforelse</article>
@endif
@if($page==='inicio')</details>@endif
@else
@if($page==='campana') @include('pro.campaign101') @else @include('tools') @endif
@endif
<dialog id="team"><button class="close soft" onclick="this.closest('dialog').close()">Cerrar</button>

@if($b->role==='Admin')<h2>Equipo de {{$b->name}}</h2>
@foreach($team as $member)<p>{{$member->email}} · {{$member->role}}</p>
@if($member->role!=='Admin')
@php($hide28=App\Services\Access28::selection($b->id,$member->user_id))
<details><summary>Visibilidad del usuario</summary><form method="post" action="{{$base}}/visibilidad">@csrf
<input type="hidden" name="member" value="{{$member->user_id}}">
<p>Marca los módulos que quieres ocultar. Al limitar el acceso, el usuario inicia en Mi perfil sin resumen general ni campana.</p>
@foreach(App\Services\Access28::GROUPS as $k28=>$group28)
<label><input style="width:auto" type="checkbox" name="hide[]" value="{{$k28}}" @checked(in_array($k28,$hide28))> {{$group28[0]}}</label>
@endforeach
<button>Guardar visibilidad</button></form></details>
@endif
@if($member->role==='Editor')
@php($denied=(new App\Services\Workspace27($b->id))->personal('deny27',$member->user_id))
<details><summary>Restricciones del editor</summary><form method="post" action="{{$base}}/preferencias/permissions">@csrf
<input type="hidden" name="member" value="{{$member->user_id}}">
<p>Marca las acciones que quieres bloquear en esta empresa.</p>
@foreach(App\Services\Workspace27::MODULES as $key27=>$label27)
<label><input style="width:auto" type="checkbox" name="off[]" value="{{$key27}}" @checked(in_array($key27,$denied))> {{$label27}}</label>
@endforeach
<button>Guardar restricciones</button></form></details>
@endif
@endforeach
<form method="post" action="{{$base}}/invitar">@csrf<label>Invitar por correo<input type="email" name="email" required></label><label>Permisos<select name="role"><option>Lectura</option><option>Editor</option></select></label><button>Enviar invitación</button><small>Válida durante 48 horas. Requiere correo saliente.</small></form>
<form method="post" action="{{$base}}/equipo">@csrf<label>Correo de una cuenta registrada<input type="email" name="email" required></label><label>Acceso<select name="role"><option>Lectura</option><option>Editor</option><option>Retirar</option></select></label><button>Actualizar acceso</button></form>@endif
</dialog>
@if($edit||request('new'))
<dialog id="editor"><a class="close soft" href="{{$week($day)}}">Cerrar</a><h2>{{$edit?'Publicación':'Crear publicación'}}</h2>
@if($edit?->image)<a href="{{$base}}/imagen/{{$edit->id}}" target="_blank"><img class="thumb" src="{{$base}}/imagen/{{$edit->id}}" alt="Abrir imagen completa"></a>@endif
<form enctype="multipart/form-data" method="post" action="{{$base}}/guardar{{$edit?'/'.$edit->id:''}}">@csrf
<fieldset @disabled(!$write||$edit?->delivery)>
@if(!$edit&&preg_match("/^[fp][0-9]+$/",(string)request("source")))<input type="hidden" name="source" value="{{request("source")}}"><img class="thumb" alt="Imagen seleccionada" src="{{$base}}/{{request("source")[0]==="f"?"file":"imagen"}}/{{substr(request("source"),1)}}">@endif
<label>Red<select name="network">@foreach($networks as $n)<option @selected(old('network',$edit?->network??request('network'))===$n)>{{$n}}</option>@endforeach</select></label>
<label>Fecha y hora · {{$today->timezoneName}}<input type="datetime-local" name="slot" required value="{{old('slot',$edit?str_replace(' ','T',substr($edit->slot,0,16)):$day->toDateString().'T08:00')}}"></label>
@php($copies100=(new App\Services\Centro($b->id))->rows('copy100'))
@if($copies100->count())
<label>Usar plantilla<select onchange="if(this.value&&confirm('¿Reemplazar el texto actual?'))this.form.querySelector('textarea[name=body]').value=this.value;this.selectedIndex=0"><option value="">Seleccionar</option>
@foreach($copies100 as $copy100)<option value="{{$copy100['text']}}">{{$copy100['title']}}</option>@endforeach
</select></label>
@endif
<label>Texto<textarea name="body"  rows="5" required maxlength="5000">{{old('body',$edit?->body)}}</textarea></label>
<details @if($edit?->video_id||in_array(request('network'),['YouTube','TikTok'])) open @endif><summary>Video para YouTube o TikTok</summary><p>Sube el MP4 desde Multimedia. Usa una publicación sin imagen adjunta.</p>
<label>Título de YouTube<input name="headline" maxlength="100" value="{{old('headline',$edit?->headline)}}"></label>
<label>Video<select name="video_id"><option value="">Sin video</option>@foreach($videos as $vid)<option value="{{$vid->id}}" @selected(old('video_id',$edit?->video_id)==$vid->id)>{{$vid->name}}</option>@endforeach</select></label>
@if($edit?->video_id)<video style="width:100%;max-height:260px" src="{{$base}}/file/{{$edit->video_id}}" controls preload="metadata"></video>@endif
</details>
<label>Imagen · JPG, PNG o WebP hasta 5 MB<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
@if($edit?->image)<label><input type="checkbox" name="clear_image" value="1"> Quitar imagen</label>@endif
<label>Estado local<select name="state">@foreach(['Borrador','Planificada'] as $state)<option @selected(old('state',$edit?->state)===$state)>{{$state}}</option>@endforeach</select></label>
@if($write&&!$edit?->delivery)<button>Guardar en calendario</button>@endif
</fieldset></form>
@include('pro.preview')
@if($edit&&in_array($edit->network,['Instagram','Facebook','TikTok','YouTube','LinkedIn'])) @include('delivery') @endif
@if($edit&&$write&&!$edit->delivery)<form method="post" action="{{$base}}/retirar/{{$edit->id}}" onsubmit="return confirm('¿Mover a la papelera? Se recuperará como borrador.')">@csrf<button class="soft">Mover a la papelera</button></form>@endif
</dialog><script>const editor=document.querySelector('#editor');editor.showModal();
</script>
@endif
@if($errors->any())<script>const d=document.querySelector('dialog[open]');if(d)d.prepend(document.querySelector('[role=alert]'))</script>@endif
@endsection
