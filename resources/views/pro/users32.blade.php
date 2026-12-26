@php
$counts=DB::table('brand_members')->selectRaw('brand_id, count(*) as total')->groupBy('brand_id')->pluck('total','brand_id');
$roles32=['Lectura'=>'Solo lectura','Editor'=>'Editor','Admin'=>'Administrador'];
$plans32=[];
@endphp
<section class="box">
<h2>Usuarios por empresa</h2>
<p>Selecciona una empresa para gestionar su equipo. Cada cuenta ocupa un cupo por empresa, incluidos los administradores.</p>
<div class="cards29">
@forelse($companies as $co)
@php
$plans32[$co->plan]??=App\Services\Platform::limits($co->plan);
$cap=(int)$plans32[$co->plan]['seats'];
$n=(int)($counts[$co->id]??0);
@endphp
<a class="box" href="/soporte?page=users&amp;company={{$co->id}}#equipo32" @if($co->id==$id) aria-current="true" style="outline:2px solid #148882" @endif>
<b>{{$co->name}} · {{$co->plan}}</b>
<strong>{{$n}} / {{$cap?:'Sin límite'}}</strong>
@if($cap)<progress style="width:100%;accent-color:{{$n>=$cap?'#b45309':'#148882'}}" max="{{$cap}}" value="{{min($n,$cap)}}" aria-label="Cupos utilizados"></progress>
<span>{{$n>$cap?($n-$cap).' por encima del límite':($n===$cap?'Sin cupos disponibles':($cap-$n).' cupos disponibles')}}</span>@endif
</a>
@empty
<p>Primero crea una empresa.</p>
@endforelse
</div>
</section>
@if($selected)
@php
$team32=DB::table('brand_members')->join('users','users.id','=','brand_members.user_id')->where('brand_id',$id)->orderBy('users.name')->get(['users.name','users.email','brand_members.role']);
$limit32=(int)$plans32[$selected->plan]['seats'];
$full32=$limit32 && $team32->count()>=$limit32;
$inactive32=$selected->suspended || ($selected->paid_until && $selected->paid_until<now(App\Services\BrandClock::zone($id))->toDateString());
@endphp
<section class="box" id="equipo32"><h2>Equipo de {{$selected->name}}</h2>
@foreach($team32 as $person)
<form action="/plataforma/member" method="post" class="row" style="padding:12px 0" onsubmit="return confirm('¿Confirmas el cambio de acceso a esta empresa?')">@csrf
<input type="hidden" name="brand" value="{{$id}}"><input type="hidden" name="email" value="{{$person->email}}">
<div class="grow"><b>{{$person->name}}</b><br>{{$person->email}}</div>
<select aria-label="Permiso de {{$person->name}}" name="role">@foreach($roles32+['Retirar'=>'Retirar de esta empresa'] as $k=>$label)<option value="{{$k}}" @selected($person->role===$k)>{{$label}}</option>@endforeach</select>
<button class="soft">Aplicar</button></form>
@endforeach
@if($full32 || $inactive32)
<p>{{$inactive32?'Plan suspendido o vencido.':'Sin cupos disponibles. Retira un miembro o amplía el plan.'}}</p>
<a href="/soporte?page=admin&amp;company={{$id}}">Gestionar plan →</a>
@endif
</section>
@if(!$full32 && !$inactive32)
<div class="sales29">
@foreach(['new'=>'Crear usuario','link'=>'Asignar usuario existente'] as $mode=>$title)
<form class="box" style="display:grid;gap:12px;align-content:start" method="post" action="{{$mode==='new'?'/soporte/user':'/plataforma/member'}}">@csrf
<h3>{{$title}}</h3><b>{{$selected->name}}</b>
<input type="hidden" name="brand" value="{{$id}}">
@if($mode==='new')<label>Nombre<input name="name" required maxlength="90"></label>@endif
<label>Correo electrónico<input type="email" name="email" required></label>
<label>Permiso<select name="role">@foreach($roles32 as $k=>$label)<option value="{{$k}}">{{$label}}</option>@endforeach</select></label>
@if($mode==='new')
<label>Contraseña inicial<input type="password" name="password" autocomplete="new-password" required minlength="12" maxlength="72"></label>
<label>Confirmar contraseña<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
@else
<p>Conserva su contraseña y el acceso a las demás empresas. Si ya pertenece a este equipo se actualizará su permiso.</p>
@endif
<button>{{$title}}</button></form>
@endforeach
</div>
@endif
@endif
