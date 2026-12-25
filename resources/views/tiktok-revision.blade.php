<script>
(function(){
function setup(){
const form=Array.from(document.forms).find(f=>new URL(f.action).pathname.endsWith('/tiktok-lote')&&f.querySelector('details select'));
if(!form||form.dataset.ttReview)return;
const rows=Array.from(form.querySelectorAll('details')).map(d=>({d,fields:Array.from(d.querySelectorAll('select')),checks:d.querySelectorAll('input[type=checkbox]'),summary:d.querySelector('summary')}));
if(!rows.length||rows.some(r=>!r.summary||r.fields.length!==3||r.checks.length!==1||!r.fields[0].closest('details').textContent.includes('Visibilidad')||!r.d.textContent.includes('Contenido comercial')||!r.d.textContent.includes('generado con IA')))return;
form.dataset.ttReview='1';
const bar=document.createElement('div');
bar.style.cssText='padding:16px;border:1px solid #ccdce3;border-radius:14px;background:#f5fafc;margin:16px 0;display:flex;align-items:center;flex-wrap:wrap;gap:12px';
const count=document.createElement('strong');
count.setAttribute('aria-live','polite');
const note=document.createElement('div');
note.style.flexBasis='100%';
note.textContent='Revisa primero una pieza. Puedes copiar sus declaraciones comerciales y de IA a las pendientes sin completar. Elige la privacidad y confirma cada video por separado.';
bar.append(count,note);
function button(parent,label,fn){
 const b=document.createElement('button');b.type='button';b.className='soft';b.textContent=label;b.addEventListener('click',fn);parent.append(b);
}
function pending(r){return !r.checks[0].checked&&!r.checks[0].disabled}
function refresh(){
 let n=0;
 for(const r of rows){const ok=r.checks[0].checked&&!r.checks[0].disabled;if(ok)n++;r.tag.textContent=ok?' · Revisada ✓':''}
 count.textContent=n+' de '+rows.length+' autorizadas en el formulario';
}
function show(r){
 if(!r){bar.scrollIntoView({block:'center'});return}
 r.d.open=true;r.summary.focus({preventScroll:true});r.d.scrollIntoView({block:'start'});
}
button(bar,'Primera pendiente',()=>show(rows.find(pending)));
button(bar,'Abrir todas',()=>rows.forEach(r=>r.d.open=true));
button(bar,'Cerrar todas',()=>rows.forEach(r=>r.d.open=false));
rows[0].d.before(bar);
rows.forEach((r,i)=>{
 r.tag=document.createElement('span');r.summary.append(r.tag);
 const actions=document.createElement('div');actions.style.cssText='display:flex;flex-wrap:wrap;gap:10px;margin:12px 0';r.d.append(actions);
 button(actions,'Copiar declaraciones a pendientes',()=>{
 const source=r.fields.slice(1);
 if(source.some(s=>s.disabled||!s.value||s.selectedIndex<0)){alert('Completa las declaraciones comercial y de IA de esta pieza.');return}
 const targets=rows.filter(t=>t!==r&&pending(t)&&t.fields.slice(1).every((s,j)=>!s.disabled&&!s.value&&Array.from(s.options).some(o=>!o.disabled&&o.value===source[j].value&&o.text===source[j].selectedOptions[0].text)));
 if(!targets.length){alert('No hay piezas pendientes con ambas declaraciones vacías y compatibles.');return}
 if(!confirm('Aplicar a '+targets.length+' piezas solo si ambas declaraciones coinciden en todas ellas.\nContenido comercial · '+source[0].selectedOptions[0].text+'\nIA · '+source[1].selectedOptions[0].text+'\nLa visibilidad y la autorización siguen siendo individuales.'))return;
 for(const t of targets)t.fields.slice(1).forEach((s,j)=>{s.value=source[j].value;s.dispatchEvent(new Event('change',{bubbles:true}))});
 refresh();
 });
 button(actions,'Siguiente pendiente',()=>show([...rows.slice(i+1),...rows.slice(0,i)].find(pending)));
});
form.addEventListener('change',refresh);refresh();
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',setup);else setup();
})();
</script>
