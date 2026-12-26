@if($write&&$edit)
<form method="post" action="{{$base}}/pro/copy" class="row">@csrf
<input type="hidden" name="id" value="{{$edit->id}}"><input type="hidden" name="original" value="{{$edit->slot}}">
<label>Fecha de la copia<input type="datetime-local" required name="slot" value="{{date_create($edit->slot)->modify('+1 day')->format('Y-m-d\TH:i')}}"></label><button class="soft">Duplicar como borrador</button></form>
@endif
<details><summary>Vista previa aproximada por red</summary>
<div class="row" id="previewNetworks27">
@foreach(App\Http\Controllers\PlannerController::NETWORKS as $platform27)
<button class="soft" type="button" data-net="{{$platform27}}">{{$platform27}}</button>
@endforeach
</div><small>Comparar formatos no cambia la red de publicación.</small>
<div style="max-width:380px;margin:12px auto;border:1px solid #8494ab55;border-radius:14px;padding:14px"><b id="pvName"></b><div id="pvText" style="white-space:pre-wrap;overflow-wrap:anywhere"></div>
<img id="pvImg" style="width:100%;object-fit:contain;max-height:340px" @if($edit?->image) src="{{$base}}/imagen/{{$edit->id}}" @else hidden @endif>
<video id="pvVideo" controls hidden style="width:100%;max-height:320px"></video><p id="hint27"></p></div></details>
<script>
(()=>{let f=document.querySelector('#editor form[action*="/guardar"]');if(!f)return;
let original=f.closest('dialog').querySelector('.thumb')?.getAttribute('src');let img=document.getElementById('pvImg'),vid=document.getElementById('pvVideo'),text=document.getElementById('pvText'),temp;
const tabs=document.querySelectorAll('#previewNetworks27 button');
tabs.forEach(btn=>btn.onclick=()=>draw(btn.dataset.net));
function draw(selected){let e=f.elements,n=typeof selected==='string'?selected:e.network.value;
tabs.forEach(btn=>{btn.style.boxShadow=btn.dataset.net===n?'inset 0 0 0 2px #148781':'';btn.setAttribute('aria-pressed',btn.dataset.net===n)});
let [ratio,legend]=({Instagram:['4/5','Me gusta · Comentar · Compartir'],TikTok:['9/16','Vídeo vertical · Sonido'],YouTube:['16/9','Canal · Suscribirse'],LinkedIn:['1.91/1','Recomendar · Comentar · Compartir']})[n]||['4/3','Me gusta · Comentar · Compartir'];
for(let media of [img,vid]){media.style.aspectRatio=ratio;media.style.objectFit='contain';media.style.background='#101925'}
document.getElementById('hint27').textContent=legend+' · '+ratio;document.getElementById('pvName').textContent=@json($b->name)+' · '+n;
text.textContent=(e.headline?.value||'')+'\n'+e.body.value;
let path=e.video_id?.value;if(path&&vid.dataset.id!==path){vid.src='{{$base}}/file/'+path;vid.dataset.id=path}vid.hidden=!path;if(!path&&!vid.paused)vid.pause();
if(temp)URL.revokeObjectURL(temp);let file=e.image?.files[0];if(file)img.src=temp=URL.createObjectURL(file);else if(original)img.src=original;else img.removeAttribute("src");
img.hidden=!!path||!!e.clear_image?.checked||!img.getAttribute('src');text.parentNode.insertBefore(text,['Facebook','LinkedIn'].includes(n)?img:document.getElementById('hint27'))}
f.addEventListener('input',draw);draw()})()
</script>
