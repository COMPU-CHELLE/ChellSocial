@extends('base')
@section('content')
@php($title=['login'=>'Iniciar sesión','register'=>'Crear cuenta','forgot'=>'Enviar enlace','reset'=>'Cambiar contraseña'][$mode])
<div class="entry"><section class="hero"><small>PLANIFICADOR DE CONTENIDO</small><h1>Tu semana,<br>publicación<br>por publicación.</h1><p>Organiza las ideas de cada marca, prepara los textos y revisa el calendario con tu equipo.</p>
<div class="sample"><small>VISTA DE EJEMPLO · JUEVES</small><p>08:00　 Seguridad digital</p><p>11:00　 Diseño web</p><p>14:00　 Mensaje navideño</p></div></section>
<form class="box login" action="/cuenta/{{$mode}}" method="post">@csrf
<h2>{{$title}}</h2>
@if($mode==='register')<label>Tu nombre<input required name="name" value="{{old('name')}}"></label><label>Empresa<input required name="company" value="{{old('company')}}"></label>@endif
@if($mode==='reset')<input type="hidden" name="token" value="{{$token}}">@endif
@if($mode==='login')
<label>Correo o código<input id="login31" required name="email" autocomplete="username" value="{{old('email')}}"></label>
<small>Si compartes el código ADMIN, usa tu correo la primera vez en este navegador o para cambiar de cuenta.</small>
@else
<label>Correo electrónico<input type="email" required name="email" value="{{old('email',request('email'))}}"></label>
@endif
@if($mode!=='forgot')<label>Contraseña<input type="password" required name="password"></label>@endif
@if(in_array($mode,['register','reset']))<label>Confirmar contraseña<input type="password" name="password_confirmation" required></label><p>Usa entre 12 y 72 caracteres.</p>@endif
<button class="full">{{$title}}</button>
@if($mode==='login')<p><a href="/recuperar">Olvidé mi contraseña</a></p>@if(App\Services\Platform::registration())<a href="/registro">Crear cuenta y empresa →</a>@endif
@else<a href="/">Volver al inicio</a>@endif
</form></div>
@endsection
