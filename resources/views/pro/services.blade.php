@php
$central=App\Services\Integrations::class;
$smtp=App\Services\Platform::get('services.smtp');
@endphp
<article class="box">
<h2>Correo e inteligencia artificial</h2>
<p>Configuración global de ChellSocial. Las claves se guardan cifradas y se ocultan al volver a abrir el panel.</p>
<details><summary>Correo saliente · {{$smtp?'SMTP del panel':('Servidor · '.config('mail.default'))}}</summary>
<form method="post" action="/plataforma/services" autocomplete="off">@csrf
<input type="hidden" name="service" value="smtp">
<div class="row"><label>Servidor<select name="host">@foreach($central::SERVERS as $host)<option @selected(($smtp['host']??null)===$host)>{{$host}}</option>@endforeach</select></label>
<label>Puerto y seguridad<select name="port"><option value="465">465 · TLS</option><option value="587" @selected(($smtp['port']??0)==587)>587 · STARTTLS</option></select></label></div>
<div class="row"><label>Usuario SMTP<input type="email" required name="username" value="{{$smtp['username']??''}}"></label>
<label>Contraseña SMTP<input type="password" name="password" autocomplete="new-password" placeholder="{{$smtp?'Vacío para conservar':'Contraseña de correo'}}"></label></div>
<div class="row"><label>Correo remitente<input type="email" required name="from" value="{{$smtp['from']??''}}"></label>
<label>Nombre visible<input name="name" required maxlength="90" value="{{$smtp['name']??'ChellSocial'}}"></label></div>
<small>Usa un remitente autorizado. La comprobación inicia sesión sin enviar mensajes. Los informes mensuales se activan por empresa en Salud del sistema.</small>
<div class="row"><button class="soft" name="operation" value="check">Comprobar sin guardar</button><button name="operation" value="save">Comprobar y guardar SMTP</button></div>
</form>
@if(config('mail.default')==='smtp')
<form method="post" action="/plataforma/testmail">@csrf
<label><input type="checkbox" name="confirm" value="1" required> Enviar una prueba real a {{auth()->user()->email}} con la configuración guardada</label>
<button>Enviar correo de prueba</button></form>
@endif
@if($smtp)
<form action="/plataforma/services" method="post" onsubmit="return confirm('¿Quitar la configuración SMTP del panel y usar la del servidor?')">@csrf<input type="hidden" name="service" value="smtp"><button class="soft" name="operation" value="reset">Volver al correo del servidor</button></form>
@endif
</details>
@foreach($central::AI as $provider=>[$keyName,$modelName])
@php($stored=App\Services\Platform::get('services.'.$provider))
<details><summary>{{$provider}} · {{$stored?'Guardado en el panel':(App\Services\Writer::ready($provider)?'Configurado en el servidor':'Pendiente')}}</summary>
<form method="post" action="/plataforma/services" autocomplete="off">@csrf<input type="hidden" name="service" value="{{$provider}}">
<div class="row"><label>Modelo de texto<input name="model" value="{{config($modelName)}}" maxlength="128" required></label>
<label>Clave API<input name="password" type="password" autocomplete="new-password" placeholder="{{$stored?'Vacío para conservar':'Clave del proveedor'}}"></label><button name="operation" value="save">Guardar {{$provider}}</button></div></form>
<p>Habilita la IA en el plan y selecciona el proveedor en Identidad de empresa. La prueba usa una consulta breve sin datos de clientes y puede generar un cargo.</p>
<form class="row" action="/plataforma/services" method="post">@csrf<input type="hidden" name="service" value="{{$provider}}"><button class="soft" name="operation" value="check">Probar modelo guardado</button>
@if($stored)<button class="soft" name="operation" value="reset" onclick="return confirm('¿Volver a la configuración del servidor?')">Quitar clave del panel</button>@endif
</form></details>
@endforeach
</article>
