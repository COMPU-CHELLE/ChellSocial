@php
$campaigns101=(new App\Services\Centro($b->id))->rows('campaign101');
$can101=$write&&$mayCompose29&&($b->role==='Admin'||!in_array('agenda',(new App\Services\Workspace27($b->id))->personal('deny27')));
@endphp
@if($can101)
<details class="box" @if($errors->any()||!$campaigns101->count()&&!$pieces->count()) open @endif>
<summary>＋ Nueva campaña</summary>
<form action="{{$base}}/campanas" method="post" style="display:grid;gap:16px;margin-top:16px">@csrf
<div class="duo101">
<label>Nombre<input required name="name" maxlength="80" value="{{old('name')}}" placeholder="Lanzamiento de temporada"></label>
<label>Objetivo<input name="goal" maxlength="150" value="{{old('goal')}}" placeholder="Ej. conseguir solicitudes de cotización"></label>
</div>
<fieldset><legend>Redes de destino</legend><div class="row">
@foreach($networks as $net101)
<label><input type="checkbox" name="channels[]" value="{{$net101}}" @checked(in_array($net101,(array)old('channels',[])))> {{$net101}}</label>
@endforeach
</div></fieldset>
<div class="row" style="align-items:end">
<label class="grow">Inicio<input name="start" type="date" required value="{{old('start',$today->copy()->addDay()->toDateString())}}"></label>
<label class="grow">Hora · {{$today->timezoneName}}<input type="time" name="time" required value="{{old('time','09:00')}}"></label>
<label class="grow">Publicaciones por red<input type="number" name="count" value="{{old('count',1)}}" min="1" max="40" required></label>
<label class="grow">Intervalo en días<input type="number" name="interval" value="{{old('interval',1)}}" min="1" max="30" required></label>
</div>
<label>Texto base<textarea rows="3" name="body" maxlength="4000" placeholder="Publicación {numero} para {red} · {fecha}" required>{{old('body')}}</textarea></label>
<div class="row"><strong class="grow" data-count101></strong><button>Crear borradores</button></div>
<script>
(()=>{const f=document.currentScript.closest('form'),out=f.querySelector('[data-count101]');function count(){const n=f.querySelectorAll('input:checked').length*Number(f.elements.namedItem('count').value);out.textContent=n+' borradores · Sin envíos automáticos'}f.addEventListener('input',count);count()})()
</script>
</form></details>
@endif
@foreach($campaigns101 as $key101=>$item101)
@php($list101=DB::table('social_posts')->where('brand_id',$b->id)->whereIn('id',$item101['ids'])->orderBy('slot')->get())
<article class="box"><div class="row"><h2 class="grow">{{$item101['name']}}</h2><b>{{$list101->count()}} publicaciones</b></div>
@if(!empty($item101['goal']))<p>{{$item101['goal']}}</p>@endif
<p>{{$item101['start']}} — {{$item101['end']}} · {{implode(' · ',$item101['channels'])}}</p>
@include("pro.copy103")
<details><summary>Ver publicaciones</summary>
@foreach($list101 as $piece101)
<a class="row line" href="{{$base}}?page=agenda&day={{substr($piece101->slot,0,10)}}&view=dia{{$can101&&!$piece101->delivery?'&edit='.$piece101->id:''}}"><span>{{$piece101->slot}} · {{$piece101->network}}</span><span class="grow">{{Str::limit($piece101->body,64)}}</span><b>{{$piece101->delivery?:$piece101->state}}</b></a>
@endforeach
</details></article>
@endforeach
@if($pieces->count())
<details class="box" @if(request('legacy')) open @endif><summary>Campaña de diciembre · {{$pieces->count()}} publicaciones</summary>
@include('december')
</details>
@elseif(!$can101 && !$campaigns101->count())
<p class="box">Aún no hay campañas.</p>
@endif
