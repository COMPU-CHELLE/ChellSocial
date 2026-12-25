<style>
.compare23 .pair23{display:grid;grid-template-columns:115px 1fr;gap:14px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)}
.compare23 .bar23{display:grid;grid-template-columns:1fr 76px;align-items:center;text-align:right;font-variant-numeric:tabular-nums}
.compare23 .bar23 i{height:10px;background:linear-gradient(90deg,#365fd5,#0ea995);border-radius:3px;transition:width .25s}
.compare23 .bar23+.bar23 i{background:#96a5bb;height:6px}
.compare23 .bar23+.bar23{color:var(--mute);font-size:13px}
@media(max-width:640px){.compare23 .pair23{grid-template-columns:1fr;gap:3px}.compare23 select{width:100%}}
</style>
<article class="box compare23">
<div class="row"><h2 class="grow">Comparación por red</h2><select aria-label="Indicador para comparar" id="metric23">
@foreach(['count'=>'Publicaciones','actions'=>'Interacciones','views'=>'Vistas','reach'=>'Alcance sumado','comments'=>'Comentarios','rate'=>'Tasa de interacción (%)'] as $key23=>$label23)
<option value="{{$key23}}">{{$label23}}</option>
@endforeach
</select></div>
<small>Barra superior · mes actual hasta hoy. Barra inferior · mes anterior completo. — indica falta de medición. Elige una red para abrir su analítica.</small>
<div aria-live="polite">
@foreach($networks as $n23)
@php($vals23=[$curr['groups'][$n23]??['count'=>0],$prev['groups'][$n23]??['count'=>0]])
<div class="pair23" data-values="{{json_encode($vals23)}}">
<a href="{{$base}}/centro/analisis?net={{urlencode($n23)}}&from={{$today->startOfMonth()->toDateString()}}&until={{$today->toDateString()}}">{{$n23}} ↗</a>
<div>@foreach($vals23 as $val23)<div class="bar23"><i></i><span>{{$val23['count']}}</span></div>@endforeach</div>
</div>
@endforeach
</div></article>
<script>
(()=>{const field=document.getElementById('metric23'),rows=[...document.querySelectorAll('.pair23')];
const render=()=>{const key=field.value, data=rows.map(row=>JSON.parse(row.dataset.values).map(v=>v[key]??null)),max=Math.max(1,...data.flat());
rows.forEach((row,i)=>row.querySelectorAll('.bar23').forEach((bar,j)=>{const v=data[i][j],s=v===null?'—':v.toLocaleString('es-CO')+(key==='rate'?'%':'');
bar.querySelector('span').textContent=s;bar.querySelector('i').style.width=(100*v/max)+'%';bar.title=(j?'Mes anterior · ':'Mes actual · ')+s}))};
field.onchange=render;render()})();
</script>
