@php
$dir30=App\Services\Snapshot30::folder();
$copies30=collect(glob($dir30.'/*.chell')?:[])->sortDesc();
$health30=[
'Cron con señal reciente'=>(bool)cache('chell_worker'),
'Directorio de actualizaciones'=>is_writable(base_path('actualizaciones')),
'Almacenamiento de Laravel'=>is_writable(storage_path('app')),
'Compilación de vistas'=>is_writable(storage_path('framework/views')),
'ZIP'=>class_exists('ZipArchive'),
'Firma de paquetes'=>is_file(storage_path('app/private/releases-public.pem'))&&extension_loaded('openssl'),
'Correo SMTP'=>config('mail.default')==='smtp',
'Configuración de producción'=>!config('app.debug'),
];
@endphp
<article class="box"><h2>Diagnóstico y mantenimiento</h2>
@php($free103=function_exists('disk_free_space')?@disk_free_space(storage_path()):false)
@if($free103!==false)<p>Espacio libre del volumen · {{number_format($free103/1073741824,2,',','.')}} GB · La cuota de Hostinger puede ser menor.</p>@endif
<p>PHP {{PHP_VERSION}} · {{DB::connection()->getDriverName()}} · {{$copies30->count()}} copias privadas</p>
<div class="cards29">@foreach($health30 as $label30=>$ok30)
<div style="padding:10px;border-left:3px solid {{$ok30?'#0e9475':'#d58a25'}}"><small>{{$label30}}</small><br><b>{{$ok30?'Disponible':'Revisar'}}</b></div>
@endforeach</div>
<details style="margin-top:18px"><summary>Copias cifradas de los datos de aplicación</summary>
<form method="post" class="fields28" action="/soporte/copias-diarias">@csrf
<label>Copias diarias · 02:20 Bogotá<select name="keep">
@foreach([0,3,7,14,30] as $keep103)
<option value="{{$keep103}}" @selected((App\Services\Platform::get('auto103')['keep']??0)===$keep103)>{{$keep103?"Conservar las últimas $keep103":"Desactivadas"}}</option>
@endforeach
</select></label>
<label>Contraseña de Soporte<input type="password" name="current_password" autocomplete="current-password" required></label><button>Guardar</button>
</form>
<p>Tras una copia correcta se eliminan las automáticas que superen el límite. Las copias manuales se conservan.</p>
<p>Se comprueban antes de instalar. Conserva APP_KEY y respalda los archivos multimedia y la configuración por separado. Guarda una copia fuera del servidor.</p>
@forelse($copies30->take(10) as $path30)
<div class="line29"><code>{{basename($path30)}}</code> · {{number_format(filesize($path30)/1048576,2,',','.')}} MB · {{date_create('@'.filemtime($path30))->setTimezone($today->timezone)->format('d/m/Y H:i')}}</div>
@empty<p>Todavía no hay copias.</p>@endforelse
<p>Para crear otra copia desde la terminal privada ejecuta <code>php artisan chell:copia</code>. Se guardan en <code>storage/app/private/snapshots</code> hasta que las retires.</p>
</details>
<form method="post" action="/soporte/mantenimiento" class="fields28">@csrf
<label>Contraseña de Soporte<input type="password" name="current_password" required autocomplete="current-password"></label>
<button type="submit">Limpiar vistas compiladas</button></form></article>
