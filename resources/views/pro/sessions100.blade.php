<details class="box"><summary>Accesos y sesiones</summary>
@if(config('session.driver')==='database')
@foreach(DB::connection(config('session.connection'))->table(config('session.table','sessions'))->where('user_id',auth()->id())->latest('last_activity')->limit(25)->get() as $s100)
<p>{{$s100->id===session()->getId()?'Este dispositivo':'Otra sesión'}} · {{date('Y-m-d H:i',$s100->last_activity)}} · {{Str::limit($s100->user_agent,95)}}</p>
@endforeach
<form method="post" action="/cuenta/sesiones/cerrar">@csrf<label>Contraseña actual<input type="password" required name="current_password"></label><button>Cerrar las otras sesiones</button></form>
@else <p>El cierre remoto requiere sesiones en base de datos.</p> @endif
<h3>Últimos ingresos</h3>
@foreach(App\Services\Platform::get('login100.'.auth()->id()) as $access100)<p>{{$access100['at']}} · {{$access100['device']}}</p>@endforeach
</details>
