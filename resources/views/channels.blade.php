<style>
.cs-modal{width:min(540px,93vw);max-height:88vh;overflow:auto;padding:24px;border:0;border-radius:18px;color:inherit;background:var(--card,#fff);box-shadow:0 20px 80px #10163140}
.dark .cs-modal{background:#171c30;color:#f5f6ff}
.cs-modal::backdrop{background:#11172b99;backdrop-filter:blur(3px)}
.cs-modal form,.cs-modal details{margin-top:16px}.cs-modal label{display:block;margin:12px 0}
.cs-modal input{width:100%;box-sizing:border-box}.cs-modal code{overflow-wrap:anywhere;user-select:all;display:block;padding:10px;background:#80809814;border-radius:8px}
.cs-modal summary{cursor:pointer;font-weight:600}.cs-net{display:flex;flex-direction:column;gap:10px}.cs-net>button{align-self:flex-start;margin-top:auto}
</style>
<h2>Conexiones de {{$b->name}}</h2>
<div class="split channels">
@foreach(['Facebook','Instagram','YouTube','TikTok'] as $net)
@php
$videoNet=in_array($net,['YouTube','TikTok'],true);
$c=$channels->get($net);
$connected=$videoNet ? $c?->account : ($net==='Facebook'?$connection?->page:$connection?->instagram);
$display=$videoNet ? $c?->label : $connection?->name;
$enabled=$videoNet ? App\Services\VideoService::enabled($net) : config('delivery.live');
$hasKeys=$b->role==='Admin' && $net!=='Instagram' && filled(App\Services\SocialKeys::read($b->id,$net)['secret']??null);
@endphp
<article class="box cs-net">
<div class="row"><b class="net {{$net}}">{{$labels[$net]}}</b><h2 class="grow">{{$net}}</h2><em class="{{$connected?'ready':''}}">{{$connected?'Vinculada':'Sin vincular'}}</em></div>
<p>{{$connected?$display.' · '.$connected:($net==='Instagram'?'Cuenta profesional vinculada a Facebook':'Conecta una cuenta')}}</p>
<small>{{$enabled?'Modo real habilitado':'Solo simulación'}} · {{$videoNet?'Video MP4':($net==='Instagram'?'Imagen':'Texto e imagen')}}</small>
@if($b->role==='Admin')
<button type="button" onclick="document.getElementById('cs-{{$net}}').showModal()">Configurar</button>
<dialog class="cs-modal" id="cs-{{$net}}" aria-labelledby="title-{{$net}}">
<div class="row"><h2 class="grow" id="title-{{$net}}">Configurar {{$net}}</h2><button class="soft" type="button" onclick="this.closest('dialog').close()">Cerrar</button></div>
<small>{{$b->name}} · Empresa #{{$b->id}}</small>
@if(!$videoNet && $connected)
<form method="post" action="{{$base}}/conexion/{{$net}}">
@csrf
<input type="hidden" name="mode" value="probe">
<button type="submit">Comprobar conexión</button>
<p>Consulta la cuenta con la credencial guardada de {{$net}}. No cambia la configuración ni publica contenido.</p>
</form>
@endif
@if($net==='Instagram')
<p>Usa la cuenta profesional vinculada a la página de Facebook. ChellSocial consultará el perfil sin publicar.</p>
@if($connection)
<form method="post" action="{{$base}}/conexion/Instagram" autocomplete="off">@csrf
<input type="hidden" name="mode" value="page">
<p><b>{{$connection->name}}</b> · {{$connection->page}}</p>
<label>Token de página alternativo (opcional)<input type="password" name="page_token" autocomplete="new-password" placeholder="Vacío para usar el de Facebook"></label>
<p>Permisos de Instagram · instagram_basic e instagram_content_publish. La detección no comprueba la publicación.</p>
<button>Detectar y vincular Instagram</button></form>
@else<p>Configura Facebook primero.</p>@endif
@else
<p>URL de retorno de {{$net}}</p>
<code>{{$videoNet?(new App\Services\ChannelAuth)->redirectUri($net):rtrim(config('app.url'),'/').'/facebook/regreso'}}</code>
@if($net==='Facebook')
<form method="post" action="{{$base}}/conexion/Facebook" autocomplete="off">@csrf
<input type="hidden" name="mode" value="page">
<label>ID de página<input name="page" value="{{$connection?->page}}" required pattern="[0-9]+"></label>
<label>Token de página<input type="password" autocomplete="new-password" required name="page_token"></label>
<button>Verificar y guardar página</button>
<p>Para proteger los envíos pendientes, la sustitución manual de la página se bloquea mientras haya trabajos activos de Meta.</p>
</form>
@if($hasKeys)
<form method="post" action="{{$base}}/facebook">@csrf<label>ID de página para iniciar con Facebook<input name="page" required pattern="[0-9]+" value="{{$connection?->page}}"></label><button>Autorizar con Facebook</button></form>
@endif
@elseif($hasKeys || $c)
<form method="post" action="{{$base}}/canal/{{$net}}">@csrf
@if($hasKeys)<button>{{$c?'Renovar acceso':'Conectar '.$net}}</button>@endif
@if($c)<button name="forget" value="1" class="soft" onclick="return confirm('¿Desvincular el canal de esta empresa?')">Desvincular</button>@endif
</form>
@endif
<details @if(!$hasKeys && $videoNet) open @endif>
<summary>Credenciales de aplicación · {{$hasKeys?'configuradas':'pendientes'}}</summary>
@if($videoNet && $c)
<p>Para cambiar de aplicación, finaliza los envíos y desvincula el canal primero. Si solo necesitas renovar la autorización, conserva las credenciales actuales.</p>
@endif
<form method="post" action="{{$base}}/conexion/{{$net}}" autocomplete="off">@csrf
<input type="hidden" name="mode" value="app">
<label>{{ $net==='Facebook'?'App ID':($net==='TikTok'?'Client Key':'Client ID') }}<input required name="client" maxlength="255" autocomplete="off"></label>
<label>{{ $net==='Facebook'?'App Secret':'Client Secret' }}<input type="password" required name="password" maxlength="2048" autocomplete="new-password"></label>
@if($net==='Facebook')<label>Configuration ID de Facebook Login for Business (opcional)<input name="config_id" pattern="[0-9]+"></label>@endif
<p>Se guardan cifradas para esta empresa. Completa ambos campos solo si necesitas configurar la aplicación.</p>
<button>Guardar credenciales</button></form>
</details>
@endif
</dialog>
@endif
</article>
@endforeach
@include('centro.linkedin')
</div>
<script>document.querySelectorAll('.cs-modal').forEach(d=>d.addEventListener('close',()=>d.querySelectorAll('input[type=password]').forEach(i=>i.value='')))</script>
