@php
$factor31=App\Services\Factor31::state();
$events31=App\Services\Platform::get('security31');
$key31=is_file(App\Services\Security31::key());
$scan31=is_file(storage_path('app/private/clamav.enabled'));
@endphp
<article class="box" id="security31">
<h2>Centro de seguridad</h2>
<div class="cards29">
<div class="box"><small>Firma de actualizaciones</small><b>{{$key31?'Clave instalada':'Sin clave · instalación bloqueada'}}</b></div>
<div class="box"><small>Acceso de Soporte</small><b>{{$factor31?'Doble factor activo':'Pendiente de activar'}}</b></div>
<div class="box"><small>Antivirus local</small><b>{{$scan31?(is_executable('/usr/bin/clamscan')?'ClamAV configurado':'Revisar ClamAV'):'Sin configurar'}}</b></div>
<div class="box"><small>Archivos aislados</small><b>{{count(glob(storage_path('app/private/quarantine/*.blocked'))?:[])}}</b></div>
</div>
<form method="post" action="/soporte/verificar/archivos">@csrf
<button class="soft">Verificar archivos de la última actualización</button></form>
@if(!$factor31)
<details @if(session('setup31')) open @endif><summary>Activar segundo factor</summary>
@if(session('setup31')&&session('setup31.expires')>=time())
<p>En tu autenticador añade una cuenta de tiempo de 30 segundos con esta clave privada. No compartas esta pantalla.</p>
<code style="overflow-wrap:anywhere">{{App\Services\Factor31::base32(base64_decode(session('setup31.key')))}}</code>
<form class="fields28" method="post" action="/segundo-factor">@csrf
<label>Contraseña actual<input type="password" name="current_password" required></label><label>Código del autenticador<input name="otp" inputmode="numeric" required pattern="[0-9]{6}"></label><button>Confirmar activación</button></form>
@else
<form method="post" action="/soporte/activar-factor" class="fields28">@csrf
<label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label><button>Preparar autenticador</button></form>
@endif
</details>
@endif
<details><summary>Últimas alertas · {{count($events31)}}</summary>
@forelse($events31 as $ev31)
<p>{{date_create('@'.$ev31['time'])->setTimezone(new DateTimeZone('America/Bogota'))->format('d/m/Y H:i')}} · {{$ev31['reason']}} {{$ev31['held']?' · En cuarentena':''}}</p>
@empty<p>Sin alertas registradas.</p>@endforelse
</details></article>
