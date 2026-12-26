@php
$won27=$visible->where('stage','Ganado')->sum('amount');
$open27=$visible->whereNotIn('stage',['Ganado','Perdido'])->sum('amount');
$peak27=max(1,$visible->countBy('stage')->max()??0);
@endphp
<article class="box"><h2>Embudo comercial · selección actual</h2>
@php($closed100=$visible->whereIn("stage",["Ganado","Perdido"])->count())
<p>Conversión de negocios cerrados · {{$closed100?number_format(100*$visible->where("stage","Ganado")->count()/$closed100,1,",",".")."%":"Sin cierres"}} · {{$closed100}} cerrados</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr));gap:24px">
<div>
@foreach($stages as $stage27)
@php($size27=$visible->where('stage',$stage27)->count())
<div style="display:grid;grid-template-columns:100px 1fr 36px;align-items:center;gap:8px;margin:6px 0"><span>{{$stage27}}</span><div style="background:#8b98b31a;border-radius:8px"><div style="height:13px;margin:auto;border-radius:8px;width:{{$size27*100/$peak27}}%;background:{{['#139974','#1975ce','#dea017','#835abd','#078357','#d64e49'][$loop->index]}}"></div></div><b>{{$size27}}</b></div>
@endforeach
</div>
<div><strong>Ganado · $ {{number_format($won27,0,',','.')}} COP</strong><p>En curso · $ {{number_format($open27,0,',','.')}} COP</p>
<label>Cierre hipotético de oportunidades abiertas · <output id="rate27">50%</output>
<input type="range" min="0" max="100" value="50" oninput="document.getElementById('rate27').textContent=this.value+'%';document.getElementById('projection27').textContent=Math.round({{(float)$open27}}*this.value/100).toLocaleString('es-CO')"></label>
<p>Venta adicional estimada · $ <b id="projection27">{{number_format($open27*.5,0,',','.')}}</b> COP</p>
<small>Simulación ajustable. Excluye negocios ganados y perdidos.</small></div>
</div></article>
