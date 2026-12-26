@php($backup29=App\Services\Recovery29::available())
<details class="box"><summary>Respaldo y restauración de código</summary>
@if($backup29)
<p>Versión actual {{$backup29['version']}} · Volver a {{$backup29['from']}}. Se verificará la copia de los archivos reemplazados y se retirarán los añadidos por esta actualización. Se conservan base de datos, configuración y multimedia.</p>
<form method="post" action="/soporte/operaciones/restore" class="fields28">@csrf
<input type="hidden" name="target" value="{{$backup29['from']}}">
<label>Contraseña de Soporte<input type="password" name="password" autocomplete="current-password" required></label>
<label><input type="checkbox" style="width:auto" name="confirmed" required> Confirmo que tengo respaldo de los datos</label>
<button>Programar vuelta a {{$backup29['from']}}</button></form>
@else<p>Sin restauración disponible para la última operación. Revisa el historial y los respaldos privados.</p>@endif
</details>
