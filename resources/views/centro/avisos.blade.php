<style>
#csBell{position:relative;display:flex;align-items:center;gap:7px;padding:8px 12px}
#csBell b,.rail a .csDot{display:inline-flex;align-items:center;justify-content:center;min-width:21px;height:21px;padding:0 5px;background:#c22b55;color:#fff;font:700 12px system-ui;border-radius:14px}
#csBell b[hidden],.rail a .csDot[hidden],#csRead[hidden]{display:none!important}
.rail a .csDot{margin-left:auto}.fold .rail a:has(.csDot){position:relative}.fold .rail a .csDot{position:absolute;right:1px;top:0}
#csNotice{width:min(430px,94vw);margin:0;position:fixed;inset:68px 2vw auto auto;max-height:calc(100dvh - 92px);border:1px solid var(--line);background:var(--paper);color:var(--ink);border-radius:20px;padding:19px;box-shadow:0 20px 70px #10193933;overflow:auto}
#csNotice::backdrop{background:#14193030}
#csNotice h2{font-size:20px;margin:0}#csNotice h3{font-size:14px;margin:16px 0 5px;color:var(--accent)}
#csNotice .csItem{display:flex;gap:10px;align-items:center;padding:11px 4px;color:inherit;border-bottom:1px solid var(--line);font-size:14px}
#csNotice .csItem:hover{background:var(--bg)}#csNotice time{margin-left:auto;font-size:12px;color:var(--mute)}
#csNotice .csItem i{font-style:normal;border-radius:9px;background:var(--bg);padding:6px}
#csNotice .csItem i[data-net="Instagram"]{color:#fff;background:linear-gradient(35deg,#fe7929,#b62a97)}
#csNotice .csItem i[data-net="Facebook"]{color:white;background:#1877f2}
#csNotice button{font-size:13px;padding:8px 10px}
@media(max-width:650px){#csBell span{display:none}#csNotice{inset:80px auto auto 3vw}}
</style>
<dialog id="csNotice" aria-labelledby="csNoticeTitle">
<div class="row"><h2 class="grow" id="csNoticeTitle">Notificaciones</h2><button type="button" class="soft" id="csDismiss">Cerrar</button></div>
<small id="csNoticeTime">Buscando novedades…</small>
<label><input type="checkbox" id="alertTone"> Sonido para mensajes nuevos</label><a href="{{$base}}?page=perfil#avisos27">Historial y preferencias</a><div id="csNoticeList"></div>
<label>Mostrar avisos<select id="csFilter"><option value="">Todos</option><option>Seguimientos y sistema</option><option>Mensajes y comentarios</option><option>Envíos para revisar</option><option>Borradores · próximas 48 h</option></select></label>
<button id="csRead" type="button" hidden>Marcar avisos de bandeja como leídos</button>
<p><small>Mensajes y comentarios de los últimos 7 días. Los avisos de entrega y los borradores permanecen hasta que cambie su estado.</small></p>
<div class="row">@if($b->role!=='Lectura')<a href="{{$base}}/centro/bandeja">Abrir bandeja</a>@endif <a href="{{$base}}?page=envios">Ver envíos</a></div>
</dialog>
<script>
(()=>{
const by=id=>document.getElementById(id),bell=by('csBell'),modal=by('csNotice'),badge=by('csTotal'),side=by('csSide'),list=by('csNoticeList'),status=by('csNoticeTime'),read=by('csRead');
let through=0,busy=false,last='',stopped=false;
const chooseSound=by('alertTone'),pref='cs-tone-{{$b->id}}-{{auth()->id()}}',tone=new Audio('/avisos/tono.wav');tone.preload='none';
chooseSound.checked=localStorage.getItem(pref)==='yes';
function ping(){tone.currentTime=0;tone.play().catch(()=>{})}
chooseSound.onchange=()=>{localStorage.setItem(pref,chooseSound.checked?'yes':'no');if(chooseSound.checked)ping()};
let latest=null,snapshot;
by('csFilter').onchange=()=>{last=null;if(snapshot)paint(snapshot)};
function paint(d){snapshot=d;
 const timestamp=Math.max(0,...d.messages.map(m=>m.time));
 if(chooseSound.checked&&latest!==null&&timestamp>latest&&!document.hidden)ping();
 latest=Math.max(latest||0,timestamp);
 const count=d.total+d.draftCount+d.issueCount+d.reminders.length;
 badge.textContent=count>99?'99+':count;badge.hidden=!count;
 bell.setAttribute('aria-label','Notificaciones · '+count);
 if(side){side.textContent=d.threads;side.hidden=!d.threads;side.title=d.threads+' conversaciones con avisos pendientes'}
 through=d.through;read.hidden=!d.total;
 status.textContent='Actualizado · '+new Date().toLocaleTimeString('es-CO',{hour:'2-digit',minute:'2-digit'});
 const key=JSON.stringify(d);if(last===key)return;last=key;
 const frag=document.createDocumentFragment();
 for(const [caption,amount,rows] of [['Seguimientos y sistema',d.reminders.length,d.reminders],['Mensajes y comentarios',d.total,d.messages],['Envíos para revisar',d.issueCount,d.issues],['Borradores · próximas 48 h',d.draftCount,d.drafts]]){
 if(!amount||(by('csFilter').value&&by('csFilter').value!==caption))continue;
 const h=document.createElement('h3');h.textContent=caption+' · '+amount;frag.append(h);
 for(const item of rows){
 const a=document.createElement('a'),icon=document.createElement('i'),text=document.createElement('span'),time=document.createElement('time');
 a.title=caption+' · '+item.network+' · '+item.when;
 a.href=item.url;a.className='csItem';icon.dataset.net=item.network;icon.textContent=({Instagram:'◎',Facebook:'f',YouTube:'▶',TikTok:'♪'})[item.network]||'•';
 text.textContent=item.network+(item.type?' · '+item.type+(item.count>1?' × '+item.count:''):'');time.textContent=item.when;
 if(item.count>1)text.title=item.count+' entradas pendientes';
 a.append(icon,text,time);frag.append(a);
 }
 }
 if(!frag.childNodes.length){const p=document.createElement('p');p.textContent='Sin avisos pendientes en esta selección.';frag.append(p)}
 list.replaceChildren(frag);
}
async function load(mark=false){
 if(busy||stopped||document.hidden)return;
 busy=true;read.disabled=true;
 try{
 const opt={cache:'no-store',headers:{Accept:'application/json'},signal:AbortSignal.timeout(12000)};
 if(mark){opt.method='POST';opt.body=new URLSearchParams({_token:document.querySelector('input[name="_token"]').value,through})}
 const r=await fetch('{{$base}}/avisos',opt);
 if([401,403,419].includes(r.status))stopped=true;
 if(!r.ok||r.redirected)throw Error();
 paint(await r.json());
 }catch{status.textContent=stopped?'Actualiza tu sesión.':'No se pudieron actualizar los avisos.'}
 finally{busy=false;read.disabled=false}
}
bell.onclick=()=>{modal.showModal();load()};
by('csDismiss').onclick=()=>modal.close();
modal.onclick=e=>{if(e.target===modal&&e.clientX<modal.getBoundingClientRect().left)modal.close()};
read.onclick=()=>load(true);
document.addEventListener('visibilitychange',()=>{if(!document.hidden)load()});
load();setInterval(load,30000);
})();
</script>
