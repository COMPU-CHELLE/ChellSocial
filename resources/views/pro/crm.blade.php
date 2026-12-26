@php
$leads=$c->leads();$threads=$c->threads();$stages=App\Services\Pro::STAGES;
$key=request('contact','');$one=$leads->get($key);$t=$threads->get($key);
$visible=$leads->filter(fn($l)=>(!request('stage')||$l['stage']===request('stage'))&&(!request('search')||Str::contains(implode(' ',[$l['name'],$l['phone']??'',$l['email']??'',$l['net']]),request('search'),true)));
$pg=max(1,(int)request('pg',1));
@endphp
<div class="row"><a href="{{$base}}/pro/crm?xlsx=1">Exportar contactos a Excel</a>
@if($one)
<details><summary>Historial de {{ $one['name'] }}</summary>
@forelse($c->rows('crm100')->whereStrict('key',$key) as $h100)
<p>{{$h100['at']}} · {{$h100['actor']}} · {{$h100['stage']}} · {{$h100['assigned']}} {{$h100['due']}}</p>
@empty <p>Sin cambios registrados desde 1.00.</p> @endforelse
</details>
@endif
</div><div class="proGrid stageGrid">
@foreach($stages as $stage)
@php($group=$leads->where('stage',$stage))
<a class="box" aria-current="{{request('stage')===$stage?'true':'false'}}" style="border-top:3px solid {{['#139974','#1975ce','#dea017','#835abd','#078357','#d64e49'][$loop->index]}}" href="{{$base}}/pro/crm?stage={{urlencode($stage)}}">{{$stage}}<strong class="metric">{{$group->count()}}</strong><small>$ {{number_format($group->sum('amount'),0,',','.')}} COP</small></a>
@endforeach
</div>
@include("pro.funnel27")
@include("pro.board")
<div class="proGrid crmLayout"><article class="box"><div class="row"><h2 class="grow">Contactos</h2><a href="{{$base}}/pro/crm#ficha">＋ Nuevo</a></div>
<form class="crmFilter"><input name="search" placeholder="Nombre, teléfono, correo o canal" value="{{request('search')}}"><select name="stage"><option value="">Todas las etapas</option>@foreach($stages as $stage)<option @selected(request('stage')===$stage)>{{$stage}}</option>@endforeach</select><button>Filtrar</button></form>
@forelse($visible->sortBy(fn($l)=>$l['due']??'9999')->forPage($pg,12) as $id=>$l)
<a class="entry" href="{{request()->fullUrlWithQuery(['contact'=>$id])}}#ficha"><b>{{$l['name']}}</b> · {{$l['net']}}<small>{{$l['stage']}} · $ {{number_format($l['amount']??0,0,',','.')}} COP</small>
@if(!empty($l['due'])&&!in_array($l['stage'],['Ganado','Perdido']))<small class="{{$l['due']<=$day->toDateString()?'warn':''}}">Seguimiento · {{$l['due']}}</small>@endif</a>
@empty
@if(request('search')||request('stage'))<p>Sin resultados. <a href="{{$base}}/pro/crm">Quitar filtros</a></p>@else<p>Para iniciar una oportunidad, abre una conversación y marca «Oportunidad» o completa la ficha de contacto.</p><a href="{{$base}}/centro/bandeja">Abrir bandeja →</a>@endif
@endforelse
@if($pg>1)<a href="{{request()->fullUrlWithQuery(['pg'=>$pg-1])}}">Anterior</a>@endif
@if($visible->count()>$pg*12)<a href="{{request()->fullUrlWithQuery(['pg'=>$pg+1])}}">Siguiente</a>@endif</article>
<article class="box" id="ficha"><h2>{{$one||$t?'Ficha del cliente':'Nuevo contacto'}}</h2>
@if($t)<a href="{{$base}}/centro/bandeja?thread={{$key}}">Ver historial de conversación →</a>@endif
<form method="post" action="{{$base}}/pro/crm">@csrf<input type="hidden" name="code" value="{{$one||$t?$key:''}}">
<div class="proGrid">
@foreach(['name'=>'Nombre','phone'=>'Teléfono','email'=>'Correo','net'=>'Canal de origen','due'=>'Próximo seguimiento','amount'=>'Valor en COP'] as $field=>$label)
<label>{{$label}}<input type="{{['email'=>'email','due'=>'date','amount'=>'number'][$field]??'text'}}" name="{{$field}}" value="{{old($field,$one[$field]??$t[$field]??'')}}" @if($field==='net') list="origenes" @endif @if($field==='amount') min="0" step="1" @endif @required(in_array($field,['name','net'])) @readonly($field==='net'&&$t)></label>
@endforeach</div><datalist id="origenes">@foreach(['Facebook','Instagram','YouTube','WhatsApp','TikTok','LinkedIn','Correo','Teléfono','Referido'] as $canal)<option value="{{$canal}}"></option>@endforeach</datalist><label>Etapa<select name="stage">@foreach($stages as $stage)<option @selected(($one['stage']??'')===$stage)>{{$stage}}</option>@endforeach</select></label>
<label>Responsable<select name="owner100"><option value="">Sin asignar</option>
@foreach(DB::table('brand_members')->join('users','users.id','=','user_id')->where('brand_id',$b->id)->pluck('users.name','user_id') as $uid100=>$name100)
<option value="{{$uid100}}" @selected(($one['owner100']??0)==$uid100)>{{$name100}}</option>
@endforeach
</select></label>
<label>Motivo de pérdida<input maxlength="250" name="lost" value="{{$one['lost']??''}}"></label>
<label>Notas del equipo<textarea name="notes" rows="4">{{old('notes',$one['notes']??'')}}</textarea></label><button>Guardar ficha</button></form></article></div>
