@extends('base')
@section('content')
<form method="post" action="/segundo-factor" class="box narrow">@csrf
<h1>Verificación de Soporte</h1>
<label>Código de la aplicación autenticadora<input required name="otp" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" autofocus></label>
<button>Verificar acceso</button></form>
@endsection
