<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ChellSocial · Compuchelle</title><link rel="icon" href="/favicon.ico" type="image/x-icon"><link rel="stylesheet" href="/chell.css?v=12"><style>@media(max-width:700px){header select{min-width:0;max-width:34vw}#csBell span{display:none}main .box{min-width:0;overflow-wrap:anywhere}main .proGrid.crmLayout{grid-template-columns:1fr}dialog#team{max-width:95vw;max-height:88dvh;overflow:auto}main input,main select,main textarea{max-width:100%;font-size:16px}}</style><style>
body.dark{--paper:#182338;--bg:#0c1424;--ink:#ebf1ff;--mute:#b2c2da;--line:#34455d;color-scheme:dark}
body.dark :is(input,textarea,select,dialog,.box){color:var(--ink);background:var(--paper);border-color:var(--line)}
body.dark :is(.soft,.cx .csLine.chosen){background:#283952;color:#eff6ff}
body.dark .pro .good{color:#6ce5bd}body.dark .pro .warn{color:#ffd28e}
body.dark .pro .idle{color:#c4d1e6}
body .entry[hidden],.person22[hidden]{display:none!important}
@media(max-width:740px){.cx .ctrl,.cx .chat,.cs-admin .row{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:9px}.cx .ctrl>*{min-width:0}.cx #dialogue{overflow-wrap:anywhere;max-height:48dvh}.cx #csList{max-height:36dvh}#csNotice .csItem{flex-wrap:wrap}.cs-admin .row button{width:100%}}
</style><style>.pro .proHead,body .proHead{background:linear-gradient(115deg,#102740,{{preg_match("/^#[0-9a-fA-F]{6}$/D",$details["secondary"]??"")?$details["secondary"]:"#34316a"}})!important;background-blend-mode:multiply;background-color:rgba(0,0,0,.38)!important}</style><style>
@media(max-width:720px){
.workspace main,.workspace article,.workspace form,.workspace .box,.workspace .row>*{min-width:0}
.workspace .row{flex-wrap:wrap}.workspace input:not([type=checkbox]):not([type=radio]),.workspace select,.workspace textarea{max-width:100%}
.workspace dialog{max-width:96vw;max-height:92dvh;overflow:auto}
.workspace .box{overflow-wrap:anywhere}.workspace header strong{max-width:34vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.workspace button,.workspace .btn{min-height:40px}
}
</style>
@auth
@include('pro.ui101')
@endauth
</head>
<body @if(isset($details['color'])) style="--brand:{{$details['color']}}" @endif><script>try{const a=localStorage.getItem('csAccent22');if(/^#[0-9a-f]{6}$/i.test(a||'')){document.body.style.setProperty('--brand',a);document.body.style.setProperty('--accent','color-mix(in srgb,var(--brand) 65%,var(--ink))')}document.body.classList.toggle('dark',localStorage.chell==='dark')}catch{}</script>
@isset($b) @include("navigation") @else
@if((request()->is('soporte','soporte/archivo') || (request()->is('ayuda') && App\Services\Access28::support())) && auth()->check())
@include('pro.rail101')
@endif
<header>@if((request()->is('soporte','soporte/archivo') || (request()->is('ayuda') && App\Services\Access28::support())))<button class="soft" aria-label="Menú" onclick="document.body.classList.toggle('fold')">☰</button>@endif<a class="logo"  href="/dashboard"><i>C</i>ChellSocial</a><span class="grow"></span>
<button class="soft" onclick="localStorage.chell=document.body.classList.toggle('dark')?'dark':'light'" title="Cambiar tema">◐ Tema</button>
@auth <span>{{auth()->user()->name}}</span> <form method="post" action="/salir">@csrf<button class="soft">Salir</button></form> @endauth
</header> @endisset <main>
@if(session('notice'))<aside role="status">{{session('notice')}}</aside>@endif
@if($errors->any())<aside role="alert">{{ $errors->first() }}</aside>@endif
@isset($b)
@include('pro.notice31')
@endisset
@yield('content')
</main><footer>ChellSocial {{App\Services\Launch::label(App\Services\ReleaseLibrary::VERSION)}} &nbsp; / &nbsp; Compuchelle Soluciones Tecnológicas</footer>@include('centro.pager')</body></html>
