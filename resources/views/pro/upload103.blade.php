@php($limit103=App\Services\Platform::limits($b->plan)['mb']??0)
<small>{{round((new App\Services\Pro($b->id))->diskUsage()/1048576,2)}} MB usados · {{$limit103?$limit103.' MB incluidos':'Sin límite de plan'}}</small>
<div id="queue103" aria-live="polite"></div>
<script>
(()=>{
 const f=document.querySelector('#upload103'); if(!f)return;
 const input=f.querySelector('input[type=file]'),button=f.querySelector('button'),queue=document.querySelector('#queue103');
 input.multiple=true;
 input.onchange=()=>{input.parentElement.lastElementChild.textContent=input.files.length===1?input.files[0].name:input.files.length+' archivos'};
 input.parentElement.querySelector('b').textContent='Seleccionar o soltar archivos';
 f.addEventListener('submit',async e=>{
 e.preventDefault(); if(button.disabled)return;
 const files=Array.from(input.files);
 if(files.length>10){queue.textContent='Selecciona hasta 10 archivos por lote.';return}
 queue.replaceChildren();button.disabled=input.disabled=true;
 let saved=0;
 for(const file of files){
 const row=document.createElement('p'),bar=document.createElement('progress'),status=document.createElement('span');
 row.append(file.name+' ',bar,status);queue.append(row);
 if(file.size>20971520){status.textContent=' Supera 20 MB';continue}
 const data=new FormData(f);data.set('file',file);
 await new Promise(done=>{
 const req=new XMLHttpRequest();req.open('POST',f.action);req.setRequestHeader('Accept','application/json');req.responseType='json';req.timeout=180000;
 req.upload.onprogress=x=>{if(x.lengthComputable)bar.value=x.loaded/x.total};
 req.onloadend=()=>{if(req.response?.saved){bar.value=1;status.textContent=' Guardado';saved++}
 else status.textContent=' '+(req.response?.message||'Comprueba la biblioteca antes de reintentar');done()};
 req.send(data);
 });
 }
 f.reset();input.onchange();button.disabled=input.disabled=false;
 if(saved){const link=document.createElement('a');link.href=location.href;link.textContent='Actualizar biblioteca · '+saved+' guardados';queue.append(link)}
 });
})();
</script>
