<details class="box"><summary>Renovar suscripción · {{$selected->name}}</summary>
<p>Se suman meses desde la fecha de vencimiento o desde hoy si ya venció. Sin cobro automático. Las cuentas suspendidas siguen suspendidas.</p>
<form class="fields28" action="/soporte/operaciones/renew" method="post">@csrf
<input type="hidden" name="brand" value="{{$id}}"><input type="hidden" name="previous" value="{{$selected->paid_until}}">
<label>Plan<select name="plan">@foreach(App\Services\Platform::PLANS as $plan)<option @selected($selected->plan===$plan)>{{$plan}}</option>@endforeach</select></label>
<label>Meses<input name="months" type="number" min="1" max="24" value="1" required></label>
<label><input style="width:auto" type="checkbox" name="confirm" required> Confirmo el nuevo plazo</label><button>Renovar</button></form></details>
@if(DB::table('brand_members')->where(['brand_id'=>$id,'user_id'=>auth()->id(),'role'=>'Admin'])->exists())
<details id="separar30" class="box" open><summary>Separar Soporte del administrador de {{$selected->name}}</summary>
<p>Esta acción transfiere tu puesto de administrador a una cuenta nueva. Conservarás el acceso global de Soporte. Revisa las automatizaciones y vuelve a activar los informes mensuales con la nueva cuenta.</p>
<form class="fields28" action="/soporte/operaciones/transfer" method="post">@csrf
<input type="hidden" name="brand" value="{{$id}}">
<label>Administrador<input value="Administrador de {{$selected->name}}" name="owner" maxlength="90" required></label>
<label>Correo nuevo del administrador<input name="email" type="email" required></label>
<label>Contraseña nueva<input name="password" type="password" minlength="12" autocomplete="new-password" required></label>
<label>Confirmar nueva contraseña<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
<label>Contraseña actual de Soporte<input name="current_password" type="password" autocomplete="current-password" required></label>
<label><input style="width:auto" type="checkbox" name="confirm" required> Transferir mi acceso local</label><button>Separar cuentas</button></form></details>
@endif
<details class="box"><summary>Actividad de {{$selected->name}} · últimos 200 registros</summary>
@forelse((new App\Services\Pro($id))->rows('activity')->sortByDesc('at') as $entry29)
<div class="line29"><small>{{date_create('@'.$entry29['at'])->setTimezone($today->timezone)->format('d/m/Y H:i')}}</small> {{$entry29['text']}}</div>
@empty<p>Sin actividad registrada.</p>@endforelse</details>
