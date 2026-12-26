@php
$panel25=App\Services\PanelRelease::panel();
$packet=$panel25['pkg'];
$job25=$panel25['job'];
$busy25=$panel25['busy'];
$done25=$panel25['done'];
$available25=$packet&&!$busy25&&!$done25;
$state25=$panel25['state'];
$waiting25=$state25==='Pendiente';
$info25=$busy25?$job25:($packet?:$job25);
$stamp25=fn($v)=>date_create('@'.$v)->setTimezone($today->timezone)->format('d/m/Y H:i');
$problem25=str_starts_with($state25,'Revisar');
@endphp
<section class="box" id="updates25" data-due="{{$job25['scheduled']??0}}" data-active="{{$busy25?'yes':'no'}}" aria-label="Centro de actualizaciones">
<div class="u25head"><div class="u25icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-5-5 5 5 5-5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/></svg></div>
<div class="u25title"><small>Centro de actualizaciones · ChellSocial 1.05 · paquete 4.5</small>
<h2>@if($busy25){{$waiting25?'Actualización programada':'Instalando actualización'}}@elseif($available25)Hay una actualización disponible @elseif($done25)Actualización instalada @elseif($panel25['notice'])Revisa el paquete @else Sin actualizaciones preparadas @endif</h2>
@if($info25)<span>{{isset($info25['version'])?'Versión '.App\Services\Launch::label($info25['version']).' · ':''}}{{$info25['count']??0}} archivos</span>@endif
</div>
<div class="u25actions">
@if($info25)<button type="button" class="soft" data-toggle="notes25" aria-controls="notes25" aria-expanded="false">Ver detalles</button>@endif
@if($available25)<button type="button" data-toggle="install25" aria-controls="install25" aria-expanded="false">Actualizar</button>@endif
@if($waiting25)<form method="post" action="/plataforma/cancelrelease">@csrf<button class="soft">Cancelar solicitud</button></form>@endif
</div></div>
@if($busy25)
@if($waiting25&&!empty($job25['scheduled']))<p>Instalación prevista · {{date_create('@'.$job25['scheduled'])->setTimezone(new DateTimeZone('America/Bogota'))->format('d/m/Y H:i')}} (Bogotá)</p>@endif
<div role="status" class="u25work">
<div class="u25line"><b>{{$waiting25?'Esperando el siguiente ciclo del servidor':($job25['phase']??'Instalando archivos')}}</b><span>Desde las {{substr($stamp25($job25['started']??$job25['at']),11)}}</span></div>
@if(!$panel25['stale'])
<progress aria-label="Actualización en curso"></progress>
@else
<p class="u25warn">El servidor tarda más de lo previsto. Revisa el cron y el registro de ejecución antes de volver a instalar. Seguimos comprobando el estado.</p>
@endif
<div class="u25line"><span>✓ Solicitud recibida</span><span>{{$waiting25?'En espera':'En proceso'}}</span><span>Confirmación pendiente</span></div>
</div>
@endif
@if($problem25)<p class="u25warn">Última instalación sin confirmar. {{$job25['note']??'Revisa el estado del servidor y el respaldo.'}}</p>@endif
@if($info25)
<div id="notes25" hidden class="u25body"><h3>Detalles de la actualización</h3>
<ul>
@forelse($info25['notes']??[] as $note25)
<li>{{$note25}}</li>
@empty
@if($done25 && empty($packet['version']))
<li>Paquete anterior sin notas de versión. Consulta el historial de versiones en Configuración general.</li>
@else
<li>Este paquete no incluye notas de versión. Consulta su archivo LEEME antes de instalar.</li>
@endif
@endforelse
</ul>
<div class="u25line">@foreach($info25['sections']??[] as $part25=>$n25)<span>{{['app'=>'Aplicación','resources'=>'Interfaz','tests'=>'Pruebas','routes'=>'Rutas'][$part25]??'Otros'}} · {{$n25}}</span>@endforeach</div>
</div>
@endif
@if($available25)
<form id="install25" hidden class="u25body" method="post" action="/plataforma/release">@csrf
<input type="hidden" name="ticket" value="{{$panel25['ticket']}}">
<label>Fecha y hora de la actualización · Bogotá<input type="datetime-local" name="scheduled" value="{{now('America/Bogota')->addMinutes(10)->format('Y-m-d\TH:i')}}" oninput="this.setCustomValidity('')" oninvalid="this.setCustomValidity('Selecciona una fecha con al menos seis minutos de anticipación.')" required min="{{now('America/Bogota')->addMinutes(6)->format('Y-m-d\TH:i')}}"></label>
<p>Al confirmar se avisa a todas las empresas. El cron instalará a partir de la fecha elegida. Puedes cancelar antes de que comience.</p>
<label>Contraseña de superadministrador<input type="password" name="password" autocomplete="current-password" required></label>
<label class="u25check"><input type="checkbox" name="confirm" value="1" required><span>Verifiqué el origen del paquete y tengo una copia de seguridad.</span></label>
<div class="u25actions"><button type="button" class="soft" data-toggle="install25">Volver</button><button>Avisar y programar actualización</button></div>
</form>
@endif
<div class="u25line u25foot"><span>{{cache('chell_worker')?'● Procesador activo':'Sin señal reciente del procesador'}} @if($job25) · Última solicitud · {{$state25}} · {{$stamp25($job25['at'])}} @endif</span>
<button type="button" class="soft" data-refresh>Consultar estado</button></div>
<small id="watchMsg25" role="status"></small>
@include('pro.history26')
</section>
