<style>
body.workspace{--action101:#5444cd;--accent:#5848d6}
body.workspace.dark{--accent:#bcb5ff}
body.workspace main,body.workspace footer{width:min(95%,1740px);max-width:none}
body.workspace main{display:flex;flex-direction:column;gap:18px}
body.workspace main>:is(.box,.stats,.split,.pro,.heading,.controls,.gallery),.module101>.box,.duo101>.box,.s28>.box{margin:0}
body.workspace main>*:not(dialog),.s28>*,.duo101>*,.module101>*,.workspace form>*{min-width:0}
body.workspace .s28 .top28{padding:0;background:none;color:var(--ink)}
body.workspace .s28 .top28 small{font-size:11px;letter-spacing:.12em;color:var(--mute);font-weight:700}
body.workspace .s28 .top28 h1{color:var(--ink);margin-bottom:0}
body.workspace .rail a.active,body.workspace main button:not(.soft,.close,.danger,[data-show],[disabled],[class*=remove]),body.workspace .btn:not(.soft,.danger){background:var(--action101);color:white;border-color:transparent}
body.workspace main button:not(:disabled):hover{filter:brightness(1.1)}
body.workspace main :is(input:not([type=checkbox],[type=radio],[type=hidden]),select){min-height:42px;padding:9px 12px;border-radius:9px;max-width:100%;margin:0}
body.workspace main :is(input[type=checkbox],input[type=radio]){width:16px;height:16px;vertical-align:middle;accent-color:var(--action101)}
body.workspace main input[type=file]{background:color-mix(in srgb,var(--accent) 4%,transparent);border:1px dashed color-mix(in srgb,var(--accent) 60%,transparent);padding:5px;overflow:hidden;text-overflow:ellipsis}
body.workspace input::file-selector-button{cursor:pointer;font:inherit;font-weight:600;background:color-mix(in srgb,var(--accent) 13%,transparent);color:var(--accent);border:0;border-radius:6px;padding:7px 11px;margin-right:10px}
.workspace main form.row,.workspace .fields28,.workspace .cs-admin form.row{align-items:flex-end;gap:14px;flex-wrap:wrap}
.workspace main form.row>label,.workspace .fields28>label{flex:1 1 185px;margin:0}
.workspace main form label:not(:has(input[type=checkbox],input[type=radio])){display:grid;gap:6px}
.workspace main form.row>button,.workspace main form.fields28>button{min-height:42px;margin:0;align-self:flex-end}
.workspace .s28 form.fields28,.workspace .cs-admin form.row:not(.person22 form){display:grid;grid-template-columns:repeat(auto-fit,minmax(min(210px,100%),1fr))}
.workspace main .box summary{cursor:pointer;font-weight:650}
.module101,.duo101{display:grid;gap:16px;min-width:0;grid-template-columns:minmax(0,1fr)}
.duo101,.module101[data-pane=profile],.module101[data-pane=look]{grid-template-columns:repeat(2,minmax(0,1fr))}
.module101[hidden],body.workspace [data-pane][hidden],.cs-admin:has(>[data-pane]):not(:has(>[data-pane]:not([hidden]))){display:none!important}
.bar101{display:flex;gap:5px;flex-wrap:wrap;padding:6px;background:var(--paper,#fff);border:1px solid var(--line);border-radius:14px}
body.workspace .bar101 button{background:transparent;color:var(--ink);border-radius:9px;padding:10px 14px;border:0;box-shadow:none;min-height:38px;font-size:14px}
body.workspace .bar101 button[aria-pressed=true]{background:var(--action101);color:#fff}
body.workspace .module101>.narrow{max-width:none;width:100%}
body.workspace main .pro{gap:16px}
body.workspace .module101 :is(.box,details,form){min-width:0}
body.workspace main .s28 .fields28>label{min-width:0}
body.workspace .module101>.box>details,body.workspace .module101>.box>form{margin-block:12px}
body.workspace .module101>.box>details:last-child{margin-bottom:0}
body.workspace .cs-admin>section>.box{margin:0}
body.workspace .s28 .top28 h1{font-size:clamp(24px,2.3vw,34px)}
body.workspace .pro .duo101>.box{margin:0}
body.workspace .cs-admin form.row>label{min-width:0}
body.workspace .module101 .row:has(>label){align-items:end}
body.workspace .module101 .box>form:has(>label:not(:only-child)):not(.row,.fields28){display:grid;gap:14px;align-items:end}
body.workspace .module101 form:not(.row)>button{justify-self:start}
body.workspace main form :is(input,textarea,select):focus-visible,body.workspace button:focus-visible{outline:3px solid #8375ef;outline-offset:2px}
@media(max-width:600px){body.workspace .s28 form.fields28,body.workspace .cs-admin form.row:not(.person22 form){grid-template-columns:minmax(0,1fr)}body.workspace .module101 form button{width:100%}}

.workspace .pro .proGrid{gap:14px}
.workspace .pro .metric{font-variant-numeric:tabular-nums}
.workspace .pro .track{height:5px}
body.workspace .box:has(>.metric){border-top:3px solid var(--action101)}
.workspace .barChart101{display:grid;grid-template-columns:115px minmax(0,1fr) auto;gap:12px;align-items:center;margin:14px 0}
.workspace .barChart101 i{height:10px;border-radius:6px;background:var(--line)}
.workspace .barChart101 em{height:100%;display:block;border-radius:6px;background:linear-gradient(90deg,#5948d8,#159a91)}
.workspace .s28{grid-template-columns:minmax(0,1fr)}
.workspace .cs-admin{grid-template-columns:minmax(0,1fr)}
.workspace .module101 .box>form+form,.workspace .module101 .box>details+details{border-top:1px solid var(--line);padding-top:14px;margin-top:14px}
.workspace .module101 details>form,.workspace .s28 details>form{margin-top:12px}
@media(max-width:1050px){.duo101,.module101[data-pane=profile],.module101[data-pane=look]{grid-template-columns:minmax(0,1fr)}}
@media(max-width:900px){body.workspace.fold .rail{width:228px;max-width:86vw}body.workspace.fold .rail span,body.workspace.fold .rail small{display:block}body.workspace.fold .rail a{justify-content:flex-start;padding:10px}body.workspace main{gap:12px;margin:16px auto}body.workspace .bar101{flex-wrap:nowrap;overflow-x:auto}body.workspace .bar101 button{white-space:nowrap}.support101 header>span:not(.grow){display:none}}
@media(max-width:550px){body.workspace main .box{padding:14px}.workspace main form.row>label{flex-basis:100%}body.workspace .barChart101{grid-template-columns:85px minmax(0,1fr) auto;gap:6px}}

body.workspace main .launch102{margin-block:18px}
body.workspace main .filter102{display:flex;gap:10px;align-items:center;align-self:flex-end}
body.workspace main .filter102 :is(button,a){display:inline-flex;justify-content:center;align-items:center;height:42px;box-sizing:border-box;padding:0 18px;border-radius:9px;margin:0;font:inherit;font-weight:600}
body.workspace main .filter102 a{border:1px solid var(--line);background:var(--paper);color:var(--ink)}
body.workspace main .filter102 a:hover{border-color:var(--accent);color:var(--accent)}
body.workspace[style] main button:not(.soft,.danger,.net,.close,[data-show],[disabled],[class*=remove]){background:var(--action101);color:white}
body.workspace[style] main .bar101 button[data-show][aria-pressed=false]{background:transparent;color:var(--ink)}
body.workspace[style] main .bar101 button[data-show][aria-pressed=true]{background:var(--action101);color:white}
body.workspace main .picker102{position:relative;display:flex;align-items:center;gap:12px;border:1px dashed var(--accent);padding:4px 8px;box-sizing:border-box;height:42px;border-radius:9px;min-width:0;background:color-mix(in srgb,var(--accent) 4%,transparent)}
.picker102 b{white-space:nowrap;color:var(--accent);font-size:13px}
.picker102 span{overflow:hidden;white-space:nowrap;text-overflow:ellipsis;color:var(--mute)}
body.workspace main .picker102 input[type=file]{position:absolute;inset:0;opacity:0;width:100%;height:100%;cursor:pointer;box-sizing:border-box}
.picker102:focus-within{outline:2px solid var(--accent);outline-offset:2px}
.workspace .rail{scrollbar-width:thin;scrollbar-color:#566084 #141c37}
.workspace .rail a.logo{flex-wrap:nowrap;white-space:nowrap;gap:8px;font-size:19px}
@media(max-width:600px){body.workspace main .filter102{width:100%}body.workspace main .filter102 :is(button,a){flex:1}}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
const buttons=[...document.querySelectorAll('button[data-show]')],panels=[...document.querySelectorAll('[data-pane]')];
if(!buttons.length)return;
const memory=document.querySelector('[data-admin-memory]')?.dataset.adminMemory;
function lastPane(){try{return memory?sessionStorage.getItem(memory):null}catch{return null}}
function render(){
const u=new URL(location.href),hash=document.getElementById(u.hash.slice(1)),key=hash?.closest('[data-pane]')?.dataset.pane||u.searchParams.get('section')||(u.searchParams.has('historial')?'updates':u.searchParams.has('company')?'billing':lastPane());
const active=buttons.find(b=>b.dataset.show===key)||buttons[0];
if(memory){
 try{sessionStorage.setItem(memory,active.dataset.show)}catch{}
 if(u.searchParams.get('section')!==active.dataset.show){
   u.searchParams.set('section',active.dataset.show);
   history.replaceState(history.state,'',u);
 }
}
panels.forEach(p=>p.hidden=p.dataset.pane!==active.dataset.show);
buttons.forEach(b=>b.setAttribute('aria-pressed',String(b===active)));
if(hash)hash.scrollIntoView({block:'nearest'});
}
buttons.forEach(b=>b.onclick=()=>{let u=new URL(location.href);u.hash='';u.searchParams.set('section',b.dataset.show);history.pushState({},'',u);render()});
window.addEventListener('hashchange',render);window.addEventListener('popstate',render);render();
});
</script>
