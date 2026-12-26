@if($visible->isNotEmpty())
<style>
#dealBoard{display:grid;grid-template-columns:repeat(6,minmax(182px,1fr));gap:10px;overflow:auto;padding:5px 2px 14px}
#dealBoard section{background:color-mix(in srgb,var(--accent,#5447d4) 6%,transparent);padding:9px;border-radius:14px;min-height:132px}
#dealBoard section.over{outline:2px dashed #7766df;outline-offset:-3px}
#dealBoard form{cursor:grab;margin:9px 0;padding:10px;display:grid;gap:7px;overflow-wrap:anywhere}
#dealBoard select{width:100%;min-width:0}
</style>
<details open id="tablero" class="box"><summary>Tablero comercial · {{$visible->count()}}</summary>
<small>Arrastra una ficha a otra columna o elige una etapa y pulsa Mover. Se muestran las primeras 12 fichas por etapa.</small>
@php($closed103=$visible->whereIn("stage",["Ganado","Perdido"])->count())
@if($closed103)<p>Conversión de oportunidades cerradas · {{round(100*$visible->where("stage","Ganado")->count()/$closed103,1)}} % de {{$closed103}}</p>@endif
<div id="dealBoard">
@foreach($stages as $stage)
<section data-stage="{{$stage}}"><b>{{$stage}} · {{$visible->where("stage",$stage)->count()}}</b>
@foreach($visible->where('stage',$stage)->take(12) as $id=>$lead)
<form class="box" draggable="true" method="post" action="{{$base}}/pro/crm">@csrf
<input type="hidden" name="action" value="stage"><input type="hidden" name="code" value="{{$id}}"><input type="hidden" name="prior" value="{{$stage}}">
<a draggable="false" href="{{$base}}/pro/crm?contact={{$id}}#ficha">{{$lead['name']}}</a>
<small>{{$lead['net']}} · $ {{number_format($lead['amount']??0,0,',','.')}}</small>
<select name="stage" aria-label="Etapa de {{$lead['name']}}">@foreach($stages as $dest)<option @selected($dest===$stage)>{{$dest}}</option>@endforeach</select>
<button class="soft">Mover</button></form>
@endforeach
</section>
@endforeach
</div></details>
<script>
(()=>{let card;const board=document.getElementById('dealBoard');
board.ondragstart=e=>{card=e.target.closest('form');if(card)e.dataTransfer.setData('text/plain','CRM')};
board.ondragend=()=>{card=null;board.querySelectorAll('.over').forEach(x=>x.classList.remove('over'))};
board.querySelectorAll('section').forEach(col=>{
col.ondragover=e=>{if(card){e.preventDefault();col.classList.add('over')}};
col.ondragleave=e=>{if(!col.contains(e.relatedTarget))col.classList.remove('over')};
col.ondrop=e=>{e.preventDefault();if(card&&!col.contains(card)){card.elements.namedItem('stage').value=col.dataset.stage;card.requestSubmit()}}
})})();
</script>
@endif
