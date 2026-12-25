@php($release23=App\Services\PanelRelease::inspect())
@php($last23=App\Services\Platform::get('release.status'))
<details class="box"><summary>Centro de actualizaciones · 2.3</summary>
@if($last23)
<p>Última solicitud · {{$last23['state']}} · {{date_create('@'.$last23['at'])->setTimezone($today->timezone)->format('d/m/Y H:i')}} · Usuario #{{$last23['actor']}}</p>
@endif
@if($release23)
<p>Paquete preparado · {{$release23['count']}} archivos. Comprueba su procedencia y el respaldo antes de continuar.</p>
<code style="overflow-wrap:anywhere">{{$release23['fingerprint']}}</code>
<form method="post" action="/plataforma/release">@csrf
<input type="hidden" name="fingerprint" value="{{$release23['fingerprint']}}">
<label>Contraseña de superadministrador<input type="password" name="password" autocomplete="current-password" required></label>
<label><input type="checkbox" required name="confirm" value="1"> He verificado la procedencia y dispongo de una copia de seguridad.</label>
<button>Instalar en el próximo ciclo</button></form>
@else
<p>Sin paquete compatible. Para una versión futura, coloca su carpeta ChellSiguiente junto a artisan desde Hostinger. Solo se admiten paquetes preparados para el panel.</p>
@endif
</details>
