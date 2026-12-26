@php($audit29=App\Services\Audit29::list(request()))
<article class="box">
<h2>Actividad · {{$audit29->count()}} resultados</h2><p>Últimas 500 solicitudes registradas en la plataforma. Procesada indica que la solicitud terminó sin errores HTTP ni de formulario.</p>
<form class="fields28"><input type="hidden" name="page" value="activity">
<label>Empresa<select name="company"><option value="">Todas</option>@foreach($companies as $co)<option value="{{$co->id}}" @selected($id===$co->id)>{{$co->name}}</option>@endforeach</select></label>
<label>ID de usuario<input type="number" name="actor" min="1" value="{{request()->integer('actor')?:''}}"></label>
<label><input style="width:auto" type="checkbox" name="errors" value="1" @checked(request()->boolean('errors'))> Solo por revisar</label><button>Filtrar</button></form>
@forelse($audit29->forPage(max(1,request()->integer('pg')),25) as $ev29)
<div class="line29"><small>{{date_create('@'.$ev29['time'])->setTimezone($today->timezone)->format('d/m/Y H:i:s')}}</small>
<b>{{$ev29['name']}} #{{$ev29['user']}}</b> · {{$companies->firstWhere('id',$ev29['brand'])?->name??'Plataforma'}} · {{$ev29['op']}} · {{$ev29['result']}} ({{$ev29['status']}})</div>
@empty<p>Sin registros para este filtro.</p>@endforelse
@for($n29=1;$n29<=ceil($audit29->count()/25);$n29++)
<a style="display:inline-block;padding:8px" href="{{request()->fullUrlWithQuery(['pg'=>$n29])}}">{{$n29}}</a>
@endfor
</article>
