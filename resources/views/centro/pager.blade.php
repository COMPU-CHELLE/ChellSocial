<style>
.csPager{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin:13px 0;font-size:13px}
.csPager button,.csPager select{width:auto;min-width:0;padding:6px 11px;font-size:13px;margin:0}
.csPager button:disabled{opacity:.48;cursor:default}
@media screen{.csPageHidden{display:none!important}}
@media print{.csPager,[data-auto-stamp]{display:none!important}}
.cx .entry{min-height:0;height:auto;display:block}
</style>
<script>
(()=>{
function init(){
 const hosts=document.querySelectorAll('[data-csp],.cs-wrap');
 hosts.forEach((root,idx)=>{
  const getRows=()=>Array.from(root.children).filter(x=>x.matches(root.dataset.csp||'.cs-grid:not(.cs-heading)'));
  const holder=root.tagName==='TBODY'?root.closest('.tablewrap'):root;
  if(!holder)return;
  const bar=document.createElement('div');bar.className='csPager';
  bar.innerHTML='<span></span><select aria-label="Filas por página"><option>10</option><option>20</option><option>50</option></select><button class="soft" type="button">Anterior</button><button class="soft" type="button">Siguiente</button>';
  if(root.id==='csList'){const wrap=document.createElement('div');wrap.style.minWidth='0';root.before(wrap);wrap.append(root,bar)}
  else if(root.tagName==='TBODY'||root.hasAttribute('data-live-block'))holder.after(bar);else root.append(bar);
  const [label,select,prev,next]=bar.children;
  let page=0,initial=true;
  function show(){
   const rows=getRows(),size=Number(select.value);
   if(initial&&root.id==='csList'){page=Math.max(0,Math.floor(rows.findIndex(x=>x.classList.contains('chosen'))/size));initial=false}
   page=Math.max(0,Math.min(page,Math.ceil(rows.length/size)-1));
   rows.forEach((x,i)=>{
    const hide=i<page*size||i>=(page+1)*size;
    x.classList.toggle('csPageHidden',hide);
    if(root.classList.contains('cs-wrap')&&x.nextElementSibling?.tagName==='DETAILS')x.nextElementSibling.classList.toggle('csPageHidden',hide);
   });
   bar.style.display=rows.length>10?'flex':'none';
   label.textContent=(page*size+1)+'–'+Math.min(rows.length,(page+1)*size)+' de '+rows.length;
   prev.disabled=!page;next.disabled=(page+1)*size>=rows.length;
  }
  function jump(n){page=n;show();holder.scrollTop=0;if(holder.getBoundingClientRect().top<0)holder.scrollIntoView({block:'start'})}
  select.onchange=()=>jump(0);prev.onclick=()=>jump(page-1);next.onclick=()=>jump(page+1);
  new MutationObserver(show).observe(root,{childList:true});show();
 });
 if(!document.querySelector('[data-auto-stamp]'))return;
 let busy=false;
 setInterval(async()=>{
 if(busy||document.hidden||document.querySelector('dialog[open]'))return;
 busy=true;
 try{
 const res=await fetch(location.href,{cache:'no-store',signal:AbortSignal.timeout(15000)});
 if(!res.ok||res.redirected)return;
 const doc=new DOMParser().parseFromString(await res.text(),'text/html');
 for(const selector of ['[data-auto-stamp]','.results tbody','.cx [data-live-block]']){
 const fresh=doc.querySelectorAll(selector);
 document.querySelectorAll(selector).forEach((el,i)=>{
 if(fresh[i]&&!el.contains(document.activeElement)&&!el.querySelector('details[open]')&&el.innerHTML!==fresh[i].innerHTML)el.replaceChildren(...fresh[i].childNodes);
 });
 }
 }catch{}finally{busy=false}
 },60000);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
</script>
