<style>
#updates25{min-width:0;border-top:3px solid var(--accent);padding:clamp(15px,2vw,26px)}
#updates25 [hidden]{display:none!important}
#updates25 :is(.u25head,.u25actions,.u25line,.u25check){display:flex;align-items:center;flex-wrap:wrap;gap:10px}
#updates25 .u25head{gap:16px}
#updates25 .u25icon{height:46px;width:46px;display:grid;place-items:center;border-radius:15px;color:var(--accent);background:color-mix(in srgb,var(--accent) 11%,var(--paper))}
#updates25 svg{width:25px}
#updates25 .u25title{flex:1 1 235px}
#updates25 h2{font-size:clamp(17px,2.2vw,22px);margin:4px 0;color:var(--ink)}
#updates25 .u25title small{font-weight:700;color:var(--accent)}
#updates25 .u25actions{justify-content:flex-end;margin:0}
#updates25 form{margin:0}
#updates25 button{display:inline-flex;align-items:center;justify-content:center;min-height:40px;width:auto;margin:0;padding:10px 16px}
#updates25 .u25check{flex-wrap:nowrap;margin:18px 0;font-size:14px;cursor:pointer}
#updates25 .u25check input{width:18px;height:18px;margin:0;flex:0 0 18px;accent-color:var(--accent)}
#updates25 .u25line{justify-content:space-between}
#updates25 :is(.u25title span,.u25line){color:var(--mute);font-size:13px}
#updates25 .u25foot{padding-top:13px;margin-top:18px;border-top:1px solid var(--line)}
#updates25 .u25foot button{min-height:34px;padding:6px 12px}
#updates25 :is(.u25body,.u25work){background:var(--bg);border:1px solid var(--line);padding:18px;border-radius:14px;margin-top:18px}
#updates25 .u25body h3{margin:0}
#updates25 li{margin:7px 0}
#updates25 input[type=password]{display:block;max-width:440px;margin-top:6px}
#updates25 progress{width:100%;height:10px;display:block;margin:15px 0;accent-color:var(--accent)}
#updates25 .u25warn{border-left:4px solid #d99225;padding:8px 13px}
#updates25 summary{padding:10px 0 0}
@media(max-width:650px){#updates25 .u25head .u25actions,#updates25 .u25actions form{width:100%}#updates25 .u25actions button{flex:1 1 105px;width:100%}#updates25 .u25icon{display:none}}
</style>
<script>
(()=>{
const root=()=>document.getElementById('updates25');
let timer,busy=false;
function schedule(){clearTimeout(timer);if(root()?.dataset.active==='yes'&&!document.hidden)timer=setTimeout(refresh,Math.min(120000,Math.max(4500,Number(root()?.dataset.due||0)*1000-Date.now())))}
async function refresh(){
 const el=root();if(!el||busy)return;
 if(el.querySelector('#install25:not([hidden])')){el.querySelector('#watchMsg25').textContent='Cierra la confirmación antes de consultar el estado.';return}
 busy=true;
 const ctrl=new AbortController(),timeout=setTimeout(()=>ctrl.abort(),12000);
 try{
 const reply=await fetch(location.href,{headers:{'X-Chell-Panel':'release'},cache:'no-store',signal:ctrl.signal});
 if(!reply.ok||reply.redirected)throw Error();
 const next=new DOMParser().parseFromString(await reply.text(),'text/html').getElementById('updates25');
 if(!next)throw Error();
 if(el.querySelector('#install25:not([hidden])'))return;
 if(el.querySelector('#history25')?.open&&next.querySelector('#history25'))next.querySelector('#history25').open=true;
 if(el.querySelector('#notes25:not([hidden])')&&next.querySelector('#notes25')){
 next.querySelector('#notes25').hidden=false;next.querySelector('[aria-controls="notes25"]').setAttribute('aria-expanded','true')}
 el.replaceWith(next);
 next.querySelector('#watchMsg25').textContent=next.dataset.active==='yes'?'Estado actualizado · '+new Date().toLocaleTimeString('es-CO'):'Estado actualizado. Recarga la página para ver los cambios en las demás secciones.';
 }catch{el.querySelector('#watchMsg25').textContent='No se pudo comprobar el estado. Revisa tu conexión o vuelve a ingresar.'}
 finally{clearTimeout(timeout);busy=false;schedule()}
}
document.addEventListener('click',e=>{
 const btn=e.target.closest('#updates25 button');if(!btn)return;
 if(btn.hasAttribute('data-refresh')){refresh();return}
 if(!btn.dataset.toggle)return;
 const block=document.getElementById(btn.dataset.toggle);block.hidden=!block.hidden;
 const trigger=root().querySelector('[aria-controls="'+block.id+'"]');trigger.setAttribute('aria-expanded',String(!block.hidden));
 if(block.id==='install25'){if(block.hidden){block.reset();trigger.focus()}else block.querySelector('[type=password]').focus()}
});
document.addEventListener('visibilitychange',schedule);schedule()
})();
</script>
