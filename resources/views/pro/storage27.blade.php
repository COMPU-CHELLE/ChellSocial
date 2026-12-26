@php
$media27=new App\Services\Pro($b->id);

$usage27=$media27->diskUsage()/1048576;
$cap27=App\Services\Platform::limits($b->plan)['mb']??0;
@endphp
<article class="box"><div class="row"><strong class="grow">Almacenamiento de la empresa</strong>
<span>{{number_format($usage27,2,',','.')}} MB · {{$cap27?$cap27.' MB contratados':'Sin límite de plan'}}</span></div>
@if($cap27)<progress style="width:100%;accent-color:#078678" aria-label="Espacio utilizado" value="{{min($usage27,$cap27)}}" max="{{$cap27}}"></progress>@endif
<datalist id="folders27">@foreach($folders27->unique() as $label27)<option value="{{$label27}}"></option>@endforeach</datalist>
</article>
