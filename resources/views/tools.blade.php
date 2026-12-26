@if($page==='redes')
@include('channels')
@elseif($page==='envios')
<section class="box"><div class="row"><h2 class="grow">Estado del procesador</h2><a href="{{$base}}?page=redes">Ver redes sociales →</a></div>
<p>Última señal · {{cache('chell_worker')?\Carbon\Carbon::createFromTimestamp(cache('chell_worker'),$today->timezoneName)->format('H:i:s'):'sin actividad en los últimos cinco minutos'}}. Solo se envían piezas autorizadas.</p></section>
@endif
@if($page==='admin') @include('admin')
@elseif($page==='envios')
@include('pro.deliveries')
@elseif($page==='marca')

<form class="box" enctype="multipart/form-data" action="{{$base}}/settings" method="post">@csrf<fieldset @disabled($b->role!=='Admin')>
<div class="split"><section><h2>Datos de la marca</h2><label>Empresa<input required name="name" value="{{$b->name}}"></label>
<label>Nombre corto en el menú<input name="short_brand" maxlength="20" placeholder="ChellSocial" value="{{$details['short_brand']??''}}"></label><label>Lema de la empresa<input name="slogan" maxlength="90" value="{{$details['slogan']??''}}"></label><label>Segundo color de cabecera<input type="color" name="secondary" value="{{$details['secondary']??'#34316a'}}"></label>
<label>Servicios y público objetivo<textarea name="services" rows="5">{{$details['services']??''}}</textarea></label>
<label>Contacto comercial<input name="contact" value="{{$details['contact']??''}}"></label>
<label>País y zona horaria<select name="timezone">@foreach(\App\Services\BrandClock::zones() as $zone=>$label)<option value="{{$zone}}" @selected($today->timezoneName===$zone)>{{$label}}</option>@endforeach</select></label>
<small>El calendario conserva las horas locales escritas. No se puede cambiar la zona con envíos pendientes.</small>
<label>Proveedor de textos<select name="writer">@foreach(['OpenAI','Claude'] as $provider)<option @selected(($details['writer']??'OpenAI')===$provider)>{{$provider}}</option>@endforeach</select></label>
<label>Subir un logotipo nuevo<input type="file" name="mark" accept="image/png,image/jpeg,image/webp"></label>
<label><input type="checkbox" name="palette" value="1" checked> Extraer el color del nuevo logo</label>
<label>Logotipo de la biblioteca<select name="logo"><option value="">Sin logotipo</option>@foreach($files as $f)@if(!$f->video)<option value="{{$f->id}}" @selected(($details['logo']??null)==$f->id)>{{$f->name}}</option>@endif @endforeach</select></label><label>Color de marca<input type="color" name="color" value="{{$details['color']??'#5847d9'}}"></label>
<h2>Horarios · {{$today->timezoneName}}</h2><div class="row">@for($i=0;$i<6;$i++)<input aria-label="Hora {{$i+1}}" type="time" name="hours[]" value="{{$hours[$i]??''}}">@endfor</div></section>
<section><h2>Perfiles públicos</h2><p>Guarda los enlaces HTTPS a tus redes para acceder a ellas desde el menú.</p>
@foreach($networks as $n)<label>{{$n}}<input type="url" name="links[{{$n}}]" value="{{$details['links'][$n]??''}}" placeholder="https://"></label>@endforeach</section></div>
@if($b->role==='Admin')<button>Guardar cambios</button>@endif</fieldset></form>
@elseif($page==='redes')
<article class="box"><h2>Perfiles de {{$b->name}}</h2><p>Accesos directos a tus cuentas públicas. Estos enlaces son independientes de la conexión con Meta.</p>
@foreach($networks as $n)<div class="row network"><b class="net {{$n}}">{{$labels[$n]}}</b><b class="grow">{{$n}}</b>
@if(!empty($details['links'][$n]))<a href="{{$details['links'][$n]}}" target="_blank" rel="noopener noreferrer">Abrir perfil ↗</a>@else<small>Sin enlace</small>@endif</div>@endforeach
<a href="{{$base}}?page=marca">Gestionar enlaces →</a></article>
@elseif($page==='archivos')
<div class="bar101" aria-label="Secciones">
<button type="button" data-show="library">Biblioteca</button><button type="button" data-show="storage">Espacio</button><button type="button" data-show="bin">Papelera</button><button type="button" data-show="images">Imágenes del calendario</button></div>
@php($folders27=(new App\Services\Pro($b->id))->rows('folder27'))
@if(request()->filled('folder'))
@php($files=$files->filter(fn($file27)=>$folders27->get($file27->id)===request('folder')))
@endif
<section class="module101" data-pane="storage">
@include('pro.storage27')

</section>
<section class="module101" data-pane="bin">
@include('pro.bin30')

</section>
<section class="module101" data-pane="library">
@if($write)<form id="upload103" class="box row" enctype="multipart/form-data" method="post" action="{{$base}}/upload">@csrf<label class="grow">Imagen o video · hasta 20 MB
<span class="picker102"><input type="file" required name="file" aria-label="Seleccionar archivo" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" onchange="this.nextElementSibling.nextElementSibling.textContent=this.files[0]?.name||'Ningún archivo seleccionado'"><b>Seleccionar archivo</b><span aria-live="polite">Ningún archivo seleccionado</span></span></label><button>Subir archivo</button></form>@endif
@if($write) @include("pro.upload103") @endif
<h2>Biblioteca privada · {{count($files)}} resultados</h2>

<form class="box row"><input type="hidden" name="page" value="archivos">
<label>Carpeta<select name="folder"><option value="">Todas</option>
@foreach($folders27->filter(fn($v)=>$v!=='')->unique()->sort() as $folder27)
<option @selected(request('folder')===$folder27)>{{$folder27}}</option>
@endforeach
</select></label><label>Nombre<input name="mediaQ" value="{{request('mediaQ')}}"></label><label>Tipo<select name="mediaKind"><option value="">Todos</option><option value="image" @selected(request('mediaKind')==='image')>Imágenes</option><option value="video" @selected(request('mediaKind')==='video')>Videos</option></select></label><div class="filter102"><button>Filtrar</button><a class="soft" href="{{$base}}?page=archivos">Limpiar</a></div></form>
@php($library23=new Illuminate\Pagination\LengthAwarePaginator($files->forPage(max(1,request()->integer('pg')),12),$files->count(),12,max(1,request()->integer('pg')),['path'=>url()->current(),'pageName'=>'pg']))
@php($library23->withQueryString())
<div class="gallery">@forelse($library23 as $f)<article class="box">
@if($f->video)<video controls preload="metadata" src="{{$base}}/file/{{$f->id}}#t=0.1"></video>@else<a href="{{$base}}/file/{{$f->id}}" target="_blank"><img src="{{$base}}/file/{{$f->id}}" alt="{{$f->name}}"></a>@endif
<p>{{$f->name}}</p><small>{{$folders27->get($f->id)?:'Sin carpeta'}}</small>
@if($write)
<details><summary>Organizar</summary><form method="post" action="{{$base}}/preferencias/folder">@csrf
<input type="hidden" name="file_id" value="{{$f->id}}"><label>Carpeta virtual<input list="folders27" maxlength="50" name="folder" value="{{$folders27->get($f->id)}}" placeholder="Vacío para quitar"></label><button>Guardar carpeta</button></form></details>
@endif
@if($write)@if(!$f->video)<a href="{{$base}}?new=1&source=f{{$f->id}}">Usar imagen →</a>@endif
<form method="post" action="{{$base}}/file/{{$f->id}}" onsubmit="return confirm('¿Enviar a la papelera multimedia?')">@csrf<button class="soft">Mover a papelera</button></form>@endif</article>
@empty<p>Sube archivos para guardarlos aquí.</p>@endforelse</div>
@if($library23->hasPages())<nav class="row">@if($library23->previousPageUrl())<a href="{{$library23->previousPageUrl()}}">Anterior</a>@endif Página {{$library23->currentPage()}} de {{$library23->lastPage()}} @if($library23->nextPageUrl())<a href="{{$library23->nextPageUrl()}}">Siguiente</a>@endif</nav>@endif

</section>
<section class="module101" data-pane="images">
<h2>Imágenes del calendario</h2><div class="gallery">
@foreach($images as $p)<article class="box"><a href="{{$base}}/imagen/{{$p->id}}" target="_blank"><img loading="lazy" src="{{$base}}/imagen/{{$p->id}}" alt="{{$p->network}}"></a><p>{{$p->network}} · {{substr($p->slot,0,10)}}</p>@if($write)<a href="{{$base}}?new=1&source=p{{$p->id}}">Reutilizar imagen →</a>@endif</article>@endforeach</div>

</section>
@elseif($page==='perfil')
<div class="bar101" aria-label="Secciones">
<button type="button" data-show="profile">Cuenta</button><button type="button" data-show="sessions">Sesiones</button><button type="button" data-show="look">Apariencia</button>@if($b->role==='Admin')<button type="button" data-show="plan">Mi plan y pagos</button>@endif</div>
<section class="module101 duo101" data-pane="profile">
<form class="box narrow" action="/mi-foto" method="post" enctype="multipart/form-data">@csrf<h2>Foto personal</h2><label>JPEG o PNG · hasta 2 MB<input type="file" name="foto" accept="image/png,image/jpeg"></label><button>Guardar foto</button><button class="soft" name="remove" value="1">Quitar foto</button></form>
<form class="box narrow" method="post" action="{{$base}}/profile">@csrf<h2>{{auth()->user()->email}}</h2>
<label>Nombre<input required name="name" value="{{auth()->user()->name}}"></label><p>Deja las contraseñas vacías si solo cambias tu nombre.</p>
<label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password"></label><label>Nueva contraseña<input type="password" name="password" minlength="12" autocomplete="new-password"></label><label>Confirmar contraseña<input type="password" name="password_confirmation" autocomplete="new-password"></label><button>Guardar perfil</button></form>

</section>
<section class="module101" data-pane="sessions">
@include('pro.sessions100')

</section>
<section class="module101" data-pane="plan">
@if($b->role==='Admin')
@include('pro.payments100',['collect100'=>false])
@endif

</section>
<section class="module101" data-pane="look">
@unless(request()->attributes->get('limited28'))
@include('pro.notices27')
@endunless
<article class="box narrow"><h2>Apariencia en este navegador</h2><label>Color de acento<select id="accent22"><option value="">Marca de la empresa</option><option value="#6543c5">Violeta</option><option value="#006c72">Petróleo</option><option value="#1756bf">Azul</option><option value="#ad3150">Frambuesa</option></select></label>
<script>
(()=>{const s=document.getElementById('accent22');s.value=localStorage.getItem('csAccent22')||'';s.onchange=()=>{localStorage.setItem('csAccent22',s.value);location.reload()}})()
</script></article>

</section>
@else
@if($page==='ia' && $write && config('studio.images') && config('chell.key') && (int)config('chell.admin')===auth()->id())
<article class="box narrow generator"><small>ESTUDIO CREATIVO</small><h2>Generar imagen para {{$b->name}}</h2>
<form method="post" action="{{$base}}/arte">@csrf<label>Describe la campaña<textarea required name="prompt" rows="4" maxlength="1000"></textarea></label><p>Se enviarán el nombre de la empresa, su color y tu descripción a OpenAI. Se aplicarán cargos de API.</p><button>Generar imagen</button></form>
</article>@endif
@if($page!=='ia'||$ai)
<form class="box narrow" method="post" action="{{$base}}/{{$page==='ia'?'generate':'batch'}}">@csrf
<fieldset @disabled(!$write)>
<h2>{{$page==='ia'?'Redactar con '.($details['writer']??'OpenAI'):'Crear borradores por lotes'}}</h2>
<label>Red<select name="network">@foreach($networks as $n)<option>{{$n}}</option>@endforeach</select></label>
@if($page==='ia')
<label>Idea principal<textarea name="topic" required rows="5" maxlength="600">{{old('topic')}}</textarea></label>
@if($ai)<p>Al generar enviarás el nombre, los servicios, la red y tu idea a {{$details["writer"]??"OpenAI"}}. Puede generar cargos en tu cuenta de API. Revisa el texto antes de guardarlo.</p><button>Generar texto</button>
@endif
@else
<h3>Ideas diarias con IA</h3>
@if(config('delivery.draft_brand')==$b->id)
<p>Red · {{config('delivery.draft_network')}} · Imágenes automáticas · {{config('studio.daily_images')?'Solicitadas':'No'}}</p>
@if(config('studio.auto_target')&&config('studio.auto_until'))<aside>Regla de entrega para nuevos lotes · destino {{config('studio.auto_target')}} hasta {{config('studio.auto_until')}}. Revisa el modo real y la conexión en Redes sociales.</aside>@else<p>Se requiere autorización individual para publicar.</p>@endif
@endif
@if($draftRun)<p>Último lote para {{$draftRun->day}} · {{$draftRun->result}}</p>@endif
<h3>Lote manual</h3><p>Horarios · {{$today->timezoneName}} · {{implode(' · ',$hours)}}. <a href="{{$base}}?page=marca">Ajustar horarios</a></p>
<label>Primer día<input type="date" name="first" value="{{$day->toDateString()}}" required></label>
<label>Días consecutivos<input type="number" name="days" min="1" max="31" value="1" required></label>
<label>Texto base<textarea name="body" rows="4" required placeholder="Idea para el {fecha} a las {hora}"></textarea></label>
<p>Se sustituirán {fecha} y {hora} en cada copia. Se omiten los horarios ocupados. Este lote se crea una sola vez y no publica en redes.</p><button>Crear borradores</button>
@endif</fieldset></form>
@endif

@endif
