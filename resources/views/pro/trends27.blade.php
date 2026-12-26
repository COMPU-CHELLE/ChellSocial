<style>[data-trend27][hidden]{display:none!important}</style><article class="box"><div class="row"><h2 class="grow">Evolución de seguidores del mes</h2>
@if(count($curr['audience']))
<select aria-label="Elegir red para tendencia" style="max-width:210px" onchange="document.querySelectorAll('[data-trend27]').forEach((node,i)=>node.hidden=i!==this.selectedIndex)">
@foreach($curr['audience'] as $net27=>$series27)<option>{{$net27}}</option>@endforeach
</select>
@endif
</div>
@forelse($curr['audience'] as $net27=>$series27)
<section data-trend27 @if(!$loop->first) hidden @endif>
@php
$low27=min($series27);$high27=max($series27);$last27=end($series27);$delta27=$last27-reset($series27);
$points27=[];
foreach($series27 as $d27=>$value27){
$x27=10+580*(strtotime($d27)-strtotime(array_key_first($series27)))/max(1,strtotime(array_key_last($series27))-strtotime(array_key_first($series27)));
$points27[$d27]=$x27.','.($high27===$low27?48:86-76*($value27-$low27)/($high27-$low27));
}
@endphp
<strong>{{$net27}} · {{$last27}}</strong>
@if(count($series27)>1)
 · Cambio neto {{sprintf('%+d',$delta27)}} desde {{array_key_first($series27)}}
<svg viewBox="0 0 600 98" style="display:block;width:100%;max-height:155px" role="img" aria-label="Serie de seguidores de {{$net27}}">
<path d="M10 10H590M10 48H590M10 86H590" stroke="#8597ab40"/>
<polyline points="{{implode(' ',$points27)}}" fill="none" stroke="#594ad6" stroke-width="2.5"/>
@foreach($points27 as $day27=>$xy27)
<circle cx="{{explode(',',$xy27)[0]}}" cy="{{explode(',',$xy27)[1]}}" r="4" fill="#0c9184"><title>{{$day27}} · {{$series27[$day27]}}</title></circle>
@endforeach
</svg>
<details><summary>Mediciones diarias · {{count($series27)}}</summary>
@foreach($series27 as $day27=>$value27)<div>{{$day27}} · {{$value27}}</div>@endforeach
</details>
@else · Falta una segunda medición.
@endif
</section>
@empty<p>Sin mediciones este mes.</p>@endforelse
</article>
