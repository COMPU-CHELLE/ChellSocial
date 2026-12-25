@if($write&&$edit)
<form method="post" action="{{$base}}/pro/copy" class="row">@csrf
<input type="hidden" name="id" value="{{$edit->id}}"><input type="hidden" name="original" value="{{$edit->slot}}">
<label>Fecha de la copia<input type="datetime-local" required name="slot" value="{{date_create($edit->slot)->modify('+1 day')->format('Y-m-d\TH:i')}}"></label><button class="soft">Duplicar como borrador</button></form>
@endif
<details><summary>Vista previa aproximada por red</summary>
<div style="max-width:380px;margin:12px auto;border:1px solid #8494ab55;border-radius:14px;padding:14px"><b id="pvName"></b><div id="pvText" style="white-space:pre-wrap;overflow-wrap:anywhere"></div>
<img id="pvImg" style="width:100%;object-fit:contain;max-height:340px" @if($edit?->image) src="{{$base}}/imagen/{{$edit->id}}" @else hidden @endif>
<video id="pvVideo" controls hidden style="width:100%;max-height:320px"></video></div></details>
<script>
(()=>{let f=document.querySelector('#editor form[action*="/guardar"]');if(!f)return;
let original=f.closest('dialog').querySelector('.thumb')?.getAttribute('src');let img=document.getElementById('pvImg'),vid=document.getElementById('pvVideo'),text=document.getElementById('pvText'),temp;
function draw(){let e=f.elements,n=e.network.value;document.getElementById('pvName').textContent=@json($b->name)+' · '+n;
text.textContent=(e.headline?.value||'')+'\n'+e.body.value;
let path=e.video_id?.value;if(path&&vid.dataset.id!==path){vid.src='{{$base}}/file/'+path;vid.dataset.id=path}vid.hidden=!path;if(!path&&!vid.paused)vid.pause();
if(temp)URL.revokeObjectURL(temp);let file=e.image?.files[0];if(file)img.src=temp=URL.createObjectURL(file);else if(original)img.src=original;else img.removeAttribute("src");
img.hidden=!!path||!!e.clear_image?.checked||!img.getAttribute('src');text.parentNode.insertBefore(text,['Facebook','LinkedIn'].includes(n)?img:null)}
f.addEventListener('input',draw);draw()})()
</script>
