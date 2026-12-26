@php
$idea=(new App\Services\Pro($b->id))->rows('idea')->get((string)auth()->id());
$available=App\Services\Writer::ready($details['writer']??'OpenAI')&&((int)config('chell.admin')===auth()->id()||!empty(App\Services\Platform::limits($b->plan)['ai']));
@endphp
<article class="box pro"><h2>Estudio de contenido</h2>
@if($available&&$write)
@php($ai103=App\Services\Launch::usage($b->id))
<p>Solicitudes de este mes · {{$ai103['used']}} / {{$ai103['cap']?:'sin límite'}}</p>
<form method="post" action="{{$base}}/pro/ideas">@csrf
<div class="proGrid"><label>Tarea<select name="task">@foreach(['Publicación','Corrección','Hashtags','Adaptación','Campaña completa','Calendario mensual','Recomendaciones'] as $task)<option>{{$task}}</option>@endforeach</select></label>
<label>Red<select name="net">@foreach($networks as $n)<option>{{$n}}</option>@endforeach</select></label>
<label>Mes<input type="month" name="month" required value="{{$today->format('Y-m')}}"></label></div>
<label>Objetivo o texto<textarea name="brief" required maxlength="3000"></textarea></label>
<p>Se envían al proveedor el texto, nombre y tono de marca, junto con totales y horarios de los últimos 90 días. El resultado queda para revisión.</p><button>Generar propuesta</button></form>
@else<p>El asistente aún no está disponible para tu cuenta.</p>@endif
@if($idea)<h3>Última propuesta · {{$idea['net']}}</h3><textarea rows="9" readonly onclick="this.select()">{{$idea['answer']}}</textarea><a href="{{$base}}?page=agenda&new=1&network={{$idea['net']}}">Abrir editor</a>@endif</article>
