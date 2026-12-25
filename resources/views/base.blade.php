<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ChellSocial · Compuchelle</title><link rel="icon" href="/favicon.ico" type="image/x-icon"><link rel="stylesheet" href="/chell.css?v=12"></head>
<body @if(isset($details['color'])) style="--brand:{{$details['color']}}" @endif><script>try{document.body.classList.toggle('dark',localStorage.chell==='dark')}catch{}</script>
@isset($b) @include("navigation") @else <header><a class="logo" href="/dashboard"><i>C</i>ChellSocial</a><span class="grow"></span>
<button class="soft" onclick="localStorage.chell=document.body.classList.toggle('dark')?'dark':'light'" title="Cambiar tema">◐ Tema</button>
@auth <form method="post" action="/salir">@csrf<button class="soft">Salir</button></form> @endauth
</header> @endisset <main>
@if(session('notice'))<aside role="status">{{session('notice')}}</aside>@endif
@if($errors->any())<aside role="alert">{{ $errors->first() }}</aside>@endif
@yield('content')
</main><footer>ChellSocial &nbsp; / &nbsp; Compuchelle Soluciones Tecnológicas</footer>@include('centro.pager')</body></html>
