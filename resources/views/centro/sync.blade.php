@php($lastSync=Illuminate\Support\Facades\Cache::get('cs:sync:'.$b->id.':last'))
<small class="noprint" data-auto-stamp>
@if(config('studio.stats'))Sincronización automática · Última ejecución del programador {{ $lastSync?date_create('@'.$lastSync)->setTimezone(new DateTimeZone(App\Services\BrandClock::zone($b->id)))->format('d/m H:i'):'pendiente' }} · La hora de cada medición depende de la red.
@else Sincronización de métricas desactivada en el servidor. @endif
</small>
