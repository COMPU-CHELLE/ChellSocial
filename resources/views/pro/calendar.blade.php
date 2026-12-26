@if($write)
@if($mayCompose29)
@include('pro.batch100')
@endif
<details class="box"><summary>Importar calendario desde Excel</summary>
<form action="{{$base}}/pro/excel" method="post" enctype="multipart/form-data">@csrf
<p>Primera hoja XLSX, con encabezados en la fila 1. A · Fecha y hora local (2027-01-15 09:00), B · Red (Instagram, Facebook, YouTube, TikTok o LinkedIn), C · Texto. Hasta 200 filas, sin fórmulas. Si hay conflictos no se importa ninguna.</p>
<a href="{{$base}}/pro/plantilla">Descargar plantilla Excel</a><input type="file"  name="book" accept=".xlsx" required><label><input type="checkbox" name="plan" value="1"> Marcar como planificadas en lugar de borradores</label> <button>Importar sin enviar</button></form></details>
<form id="proMove" method="post" action="{{$base}}/pro/move">@csrf<input type="hidden" name="original"><input type="hidden" name="id"><input type="hidden" name="slot"></form>
<small>Arrastra una publicación sin entrega a otro día. Se conserva la hora local. También puedes abrirla para modificar el horario o duplicarla.</small>
<script>
document.addEventListener('DOMContentLoaded',()=>{
let source;
document.querySelectorAll('[data-movable]').forEach(a=>{
a.draggable=true;a.ondragstart=e=>{source=a;e.dataTransfer.setData('text/plain',a.dataset.movable);e.dataTransfer.effectAllowed='move'};a.ondragend=()=>source=null});
document.querySelectorAll('[data-drop]').forEach(day=>{
day.ondragover=e=>{if(source){e.preventDefault();day.style.outline='2px solid #16a594'}};
day.ondragleave=()=>day.style.outline='';
day.ondrop=e=>{day.style.outline='';if(!source)return;e.preventDefault();
let f=document.getElementById('proMove'),old=source.dataset.original,next=day.dataset.drop+'T'+old.slice(11,16);
if(old.slice(0,10)===day.dataset.drop||!confirm('¿Mover a '+next.replace('T',' ')+'?'))return;
f.elements.original.value=old;f.elements.id.value=source.dataset.movable;f.elements.slot.value=next;f.submit()}
})})
</script>
@endif
