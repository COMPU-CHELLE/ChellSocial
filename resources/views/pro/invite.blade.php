@extends('base')
@section('content')
<article class="box narrow"><h1>Únete a {{$company}}</h1><p>Acceso de {{$role}}</p>
@if($existing && !auth()->check())
<a href="/ingresar" target="_blank" rel="noreferrer">Ingresa con la cuenta invitada</a> y vuelve a abrir el enlace del correo.
@elseif(!$existing && auth()->check())
<p>Cierra sesión y abre el enlace con la cuenta invitada.</p>
@else
<form method="post">@csrf
@if(!$existing)
<label>Nombre<input required name="name"></label><label>Contraseña<input required type="password" minlength="12" name="password"></label><label>Confirma la contraseña<input type="password" required name="password_confirmation"></label>
@endif
<button>Aceptar invitación</button></form>
@endif
</article>
@endsection
