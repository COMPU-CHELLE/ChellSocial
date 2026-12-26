@php
$owners30=DB::table('brand_members')->join('users','users.id','=','brand_members.user_id')->where('role','Admin')->get(['brand_id','user_id','users.name','users.email']);
$pending30=$owners30->where('user_id',auth()->id());
@endphp
@if($selected)
<article class="box"><h2>Accesos de {{$selected->name}}</h2>
<p>Soporte global · {{auth()->user()->email}}</p>
@forelse($owners30->where('brand_id',$id)->where('user_id','!=',auth()->id()) as $owner30)
<div class="line29"><strong>Administrador de empresa</strong> {{$owner30->name}} · {{$owner30->email}}</div>
@empty<p>Falta asignar una cuenta administrativa independiente.</p>@endforelse
@if($pending30->where('brand_id',$id)->count())<a class="btn" href="#separar30">Configurar administrador independiente</a>@endif
</article>
@elseif($pending30->count())
<article class="box"><h2>Termina de separar tus cuentas</h2><p>Tu correo actual seguirá siendo el de Soporte global. Asigna otro correo para administrar la empresa y su equipo.</p>
@foreach($pending30 as $own30)
<a class="btn" href="/soporte?company={{$own30->brand_id}}#separar30">Configurar administrador de {{$companies->firstWhere('id',$own30->brand_id)?->name}}</a>
@endforeach
</article>
@endif
