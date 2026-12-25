<style>
.cx .csChart{--series:#6152d3;min-width:0}.csChart .csControls{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}.csControls button{font-size:12px;padding:7px 12px}.csControls button[aria-pressed=true]{background:#5445c7!important;color:white}
.csChart .csBars{display:flex;gap:14px;align-items:stretch;overflow-x:auto;padding:6px 2px 1px}
.csChart .csColumn{flex:1;min-width:60px;text-align:center;font-size:12px;font-variant-numeric:tabular-nums}
.csChart .csTrack{height:130px;display:flex;align-items:end;justify-content:center;border-bottom:1px solid var(--line);background:repeating-linear-gradient(to top,transparent 0,transparent 31px,var(--line) 32px)}
.csChart .csTrack i{width:65%;max-width:64px;background:linear-gradient(var(--series),color-mix(in srgb,var(--series),white 28%));border-radius:7px 7px 0 0}
.csChart .csColumn span{display:block;font-weight:600;margin:6px 0}
.csChart .csNetRow{display:grid;grid-template-columns:90px minmax(12px,1fr) 64px;gap:10px;align-items:center;padding:12px 0;font-size:14px}
.csChart .csNetRow strong{text-align:right}.csChart .csNetRow .bar{margin:0;height:12px}
.csChart .csNetRow .bar i{background:var(--series);border-radius:8px}.csChart [hidden]{display:none!important}
.csChart small{color:var(--mute)}
.cx .csHighlights .entry{padding:12px 0;display:block;min-height:0;line-height:1.5}
</style>
<section class="box csChart">
<h2>Rendimiento del contenido</h2>
<p>Totales por red y por fecha programada. Elige una métrica para comparar.</p>
@php
$choices=['views'=>'Vistas','actions'=>'Interacciones','reach'=>'Alcance','count'=>'Publicadas'];
$initial=isset($s['views'])?'views':(($s['actions']??0)>0?'actions':'count');
@endphp
<div class="csControls" role="group" aria-label="Métrica del gráfico">
@foreach($choices as $key=>$caption)<button type="button" class="soft" data-chart-key="{{$key}}" aria-pressed="{{$initial===$key?'true':'false'}}">{{$caption}}</button>@endforeach
</div>
<div data-live-block id="csChartBody">
@foreach($choices as $key=>$caption)
@php
$netMax=max(1,collect($d['groups'])->max($key));
$dayMax=max(1,collect($d['days'])->max($key));
@endphp
<div data-plot="{{$key}}" @if($initial!==$key) hidden @endif>
@if(isset($s[$key])&&$s['count'])
<div class="duo" style="align-items:start">
<div><h3>{{$caption}} por red</h3>
@foreach($d['groups'] as $network=>$group)
<div class="csNetRow" style="--series:{{['Instagram'=>'#d43c88','Facebook'=>'#2276de','YouTube'=>'#e54350','TikTok'=>'#15978f'][$network]??'#6152d3'}}">
<b>{{$network}}</b><div class="bar"><i style="width:{{100*($group[$key]??0)/$netMax}}%"></i></div><strong>{{$fmt($group[$key])}}</strong></div>
@endforeach</div>
<div><h3>{{$caption}} por fecha</h3><div class="csBars" tabindex="0">
@foreach($d['days'] as $date=>$group)
<div class="csColumn" title="{{$date}} · {{$caption}} · {{$fmt($group[$key])}}"><b>{{$fmt($group[$key])}}</b><div class="csTrack"><i style="height:{{100*($group[$key]??0)/$dayMax}}%"></i></div><span>{{substr($date,8,2)}}/{{substr($date,5,2)}}</span></div>
@endforeach
</div></div></div>
@else<p>Aún no hay datos de {{mb_strtolower($caption)}} para estos filtros.</p>@endif
</div>
@endforeach
</div>
<small>Se incluyen fechas con publicaciones. Las vistas y el alcance dependen de la red. En Facebook se utilizan espectadores únicos por publicación para el alcance. Las impresiones solo se muestran si se registran por separado.</small>
</section>
<script>
(()=>{
const chart=document.querySelector('.csChart'),body=document.getElementById('csChartBody');
const buttons=[...chart.querySelectorAll('[data-chart-key]')];
let key=buttons.find(b=>b.getAttribute('aria-pressed')==='true').dataset.chartKey;
function draw(){
 buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.chartKey===key)));
 for(const el of body.querySelectorAll('[data-plot]'))el.hidden=el.dataset.plot!==key;
}
buttons.forEach(b=>b.onclick=()=>{key=b.dataset.chartKey;draw()});
new MutationObserver(draw).observe(body,{childList:true});
})();
</script>
