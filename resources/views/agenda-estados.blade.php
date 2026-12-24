@php($csAgendaSlots = $pieces->pluck('slot', 'id')->all())
<style>
.cs-grid .cs-cell a{flex-direction:column;flex-wrap:nowrap;padding:4px;gap:4px!important}
.cs-cell a time{font:600 12px/1.3 system-ui;color:#35425b;font-variant-numeric:tabular-nums;white-space:nowrap}

.cs-grid{display:grid!important;grid-template-columns:minmax(200px,2fr) repeat(var(--cols),minmax(118px,1fr));gap:6px;align-items:center;padding:10px 8px;border-bottom:1px solid #dce2ea}
.cs-heading{background:#f2f4fc;color:#21284c;font-size:14px;font-weight:700;border-radius:10px 10px 0 0}
.cs-cell{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:4px;min-width:0}
.cs-cell a{display:inline-flex!important;align-items:center;justify-content:center;min-height:34px;min-width:34px;border-radius:8px;font-size:0;gap:0!important}
.cs-cell a:hover,.cs-cell a:focus-visible{outline:2px solid #6553c9;background:#edeaff}
.cs-cell a .net{font-size:13px}
.cs-cell a small{display:none}
.cs-grid>:first-child{min-width:0;overflow-wrap:anywhere}
.cs-heading .cs-cell:before{content:"";width:8px;height:8px;background:var(--accent);border-radius:50%;margin-right:3px}
.cs-empty{color:#a8b2c0}
.cs-wrap{container-type:inline-size}
@container (max-width:1050px){
.cs-grid{grid-template-columns:repeat(var(--cols),minmax(0,1fr));padding:9px 2px}
.cs-grid>:first-child{grid-column:1/-1}
.cs-heading>:first-child{display:none}
}
@container (max-width:660px){
.cs-heading{display:none!important}
.cs-grid{grid-template-columns:1fr}
.cs-cell{justify-content:flex-start}
.cs-cell:before{content:attr(data-label);width:110px;font-size:14px;font-weight:650;border-left:4px solid var(--accent);padding-left:8px}
.cs-empty{display:none}
}
</style>
<script>
(function(){
const slots = @json($csAgendaSlots);
function getSlot(a){
 const id=new URL(a.href,document.baseURI).searchParams.get('edit');
 const m=String(slots[id]||'').match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2})/);
 return m?{day:m[1]+'-'+m[2]+'-'+m[3],date:m[3]+'/'+m[2],hour:m[4]}:null;
}
function organize(){
const heading=Array.from(document.querySelectorAll('h2')).find(h=>h.textContent.trim()==='Agenda y medición');
if(!heading || heading.dataset.grouped)return;
const box=heading.closest('section')||heading.parentElement;
const links=Array.from(box.querySelectorAll('a[href*="edit="]'));
if(!links.length)return;
const rows=new Map(), extra=new Set();
const labels=['Borrador','Planificada','En cola','Revisar','Publicada'];
const colors=['#788398','#7052ce','#1373ce','#d97706','#078861','#64748b'];
for(const a of links){
const row=a.closest('.line')||a.parentElement;
const s=(a.querySelector('small')||a).textContent.trim();
const status=s.match(/(Borrador|Planificada|En cola|Revisar|Publicada|Enviando|Procesando|Esperando|Fallida|Simulada|Simular|Local|Sin verificar)\s*$/i);
const raw=status?status[1]:s;
const key=/^(Enviando|Procesando|Esperando)$/i.test(raw)?'En cola':/^Fallida$/i.test(raw)?'Revisar':labels.find(x=>x.toLowerCase()===raw.toLowerCase())||'Otros';
if(key==='Otros')extra.add(key);
if(!rows.has(row))rows.set(row,[]);
rows.get(row).push({a,key,raw});
}
labels.push(...extra);
for(const [row,items] of rows){
if(!row||row===box||!row.querySelector('.grow,b:not(.net),strong')||items.some(x=>x.a.parentElement!==row)||row.querySelector('form,details'))return;
}
function grid(el,items){
el.classList.add('cs-grid');
el.style.setProperty('--cols',labels.length);
labels.forEach((label,i)=>{
const cell=document.createElement('div');
cell.className='cs-cell';
cell.style.setProperty('--accent',colors[i]);
cell.dataset.label=label;
if(!items)cell.textContent=label;
else{
for(const {a,key,raw} of items){
if(key!==label)continue;
const network=a.title||a.getAttribute('aria-label')||a.querySelector('img')?.alt||a.querySelector('.net')?.textContent||'Red';
const slot=getSlot(a);
a.title=network+' · '+raw;
if(slot){
 const time=document.createElement('time');
 time.dateTime=slot.day+'T'+slot.hour;
 time.textContent=(el.dataset.mixed==='1'?slot.date+' ':'')+slot.hour;
 a.title+=' · Programada '+slot.date+' '+slot.hour;
 a.append(time);
}
a.setAttribute('aria-label',a.title);
cell.append(a);
}
if(!cell.children.length){cell.textContent='—';cell.classList.add('cs-empty')}
}
el.append(cell);
});
}
const head=document.createElement('div');
head.className='cs-heading';
head.append(document.createElement('span'));
head.firstChild.textContent='Fecha y publicación';
grid(head,null);
box.classList.add('cs-wrap');
rows.keys().next().value.before(head);
for(const [row,items] of rows){
 const days=new Set(items.map(x=>getSlot(x.a)?.day).filter(Boolean));
 row.dataset.mixed=days.size>1?'1':'0';
 const title=row.querySelector('.grow');
 if(title)title.textContent=title.textContent.replace(/^(\s*\d{1,2}\s+dic)\s*·\s*\d{1,2}:\d{2}/i,days.size>1?'Varias fechas':'$1');
 grid(row,items);
}
heading.dataset.grouped='1';
const p=heading.nextElementSibling;
if(p?.tagName==='P')p.textContent='Cada icono muestra la hora programada en {{$today->timezoneName}}. Pulsa para abrir la ficha. En cola incluye los envíos en proceso. En Medir, deja en blanco los datos que desconozcas.';
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',organize);else organize();
})();
</script>
