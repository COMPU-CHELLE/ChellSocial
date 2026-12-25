<style>
.day23{display:flex;flex-wrap:wrap;gap:5px;margin:8px 0}.day23 a{font-size:11px;border-radius:6px;background:color-mix(in srgb,var(--accent) 10%,transparent);padding:4px 6px}
.compact23 .column img,.compact23 .column .excerpt,.compact23 .column em{display:none}
@media(max-width:760px){.gridcal.semana,.gridcal.mes{display:flex!important;overflow-x:auto;scroll-snap-type:x proximity;gap:10px}.gridcal .column{min-width:min(75vw,302px);scroll-snap-align:start}.gridcal .blank{display:none}.trash23 form{flex-wrap:wrap}.trash23 input{min-width:0}}
</style>
<div class="row"><label><input type="checkbox" id="compact23" style="width:auto"> Vista compacta</label>
<label>Ir al día <input type="date" value="{{$day->toDateString()}}" onchange="if(this.value){let u=new URL(location.href);u.searchParams.set('day',this.value);u.searchParams.set('view','dia');u.searchParams.delete('edit');location.href=u}"></label>
</div>
<script>
(()=>{const box=document.getElementById('compact23');box.checked=localStorage.compact23==='1';box.onchange=()=>{document.body.classList.toggle('compact23',box.checked);localStorage.compact23=box.checked?'1':'0'};box.onchange()})();
</script>
@if($write)
@php($bin23=(new App\Services\Pro($b->id))->rows('trash'))
<details class="box trash23" id="papelera" @if(request('bin')||$errors->has('slot')) open @endif><summary>Papelera · {{$bin23->count()}}</summary>
<p>Recupera el contenido como borrador sin autorizar envíos. Los archivos se conservan hasta el borrado definitivo.</p>
@php($num23=max(1,request()->integer('bin',1)))
@foreach($bin23->forPage($num23,10) as $code23=>$item23)
<article class="box"><b>{{$item23['post']['network']}} · {{$item23['post']['slot']}}</b>
<small>Retiró {{$item23['by']}} · {{date_create('@'.$item23['at'])->setTimezone($day->timezone)->format('d/m/Y H:i')}}</small>
<p>{{Str::limit($item23['post']['body'],140)}}</p>
<form method="post" class="row" action="{{$base}}/papelera/{{$code23}}">@csrf
<label>Fecha local<input type="datetime-local" name="slot" required value="{{str_replace(' ','T',substr($item23['post']['slot'],0,16))}}"></label>
<button name="op" value="restore">Restaurar borrador</button>
@if($b->role==='Admin')
<button class="soft" name="op" value="purge" onclick="return confirm('¿Borrar definitivamente? No podrás recuperar esta ficha.')">Borrar definitivamente</button>
@endif
</form></article>
@endforeach
@if($num23>1)<a href="{{$link(['bin'=>$num23-1])}}#papelera">Anterior</a>@endif
@if($num23*10<$bin23->count())<a href="{{$link(['bin'=>$num23+1])}}#papelera">Siguiente</a>@endif
</details>
@endif
