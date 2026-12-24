<article class="box"><h2>Planes y vigencias</h2><p>Administración manual. El vencimiento o la suspensión bloquean la escritura de publicaciones y los envíos. No se realizan cobros.</p>
@foreach($managed as $company)<form method="post" class="row network" action="/empresa/{{$company->id}}/plan">@csrf<b class="grow">#{{$company->id}} {{$company->name}}</b>
<label>Plan<select name="plan">@foreach(['Local','Prueba','Profesional','Empresa'] as $plan)<option @selected($company->plan===$plan)>{{$plan}}</option>@endforeach</select></label>
<label>Vigencia opcional<input name="paid_until" type="date" value="{{$company->paid_until}}"></label>
<label>Estado<select name="suspended"><option value="0">Activa</option><option value="1" @selected($company->suspended)>Suspendida</option></select></label><button>Guardar</button></form>@endforeach</article>
