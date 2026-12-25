<style>
.cs-modal{width:min(540px,93vw);max-height:88vh;overflow:auto;padding:24px;border:0;border-radius:18px;color:inherit;background:var(--card,#fff);box-shadow:0 20px 80px #10163140}
.dark .cs-modal{background:#171c30;color:#f5f6ff}
.cs-modal::backdrop{background:#11172b99;backdrop-filter:blur(3px)}
.cs-modal form,.cs-modal details{margin-top:16px}.cs-modal label{display:block;margin:12px 0}
.cs-modal input{width:100%;box-sizing:border-box}.cs-modal code{overflow-wrap:anywhere;user-select:all;display:block;padding:10px;background:#80809814;border-radius:8px}
.cs-modal summary{cursor:pointer;font-weight:600}.cs-net{display:flex;flex-direction:column;gap:10px}.cs-net>button{align-self:flex-start;margin-top:auto}
</style>
<h2>Conexiones de {{$b->name}}</h2>
@php $choice=session('facebook.choice'); @endphp
@if($choice && $choice['brand']==$b->id && $choice['user']===auth()->id() && $choice['until']>=time() && $b->role==='Admin')
<article class="box"><h3>Elige la página para {{$b->name}}</h3>
<form class="row" method="post" action="/facebook/elegir">@csrf
<select name="page" required><option value="">Seleccionar página de Facebook</option>
@foreach($choice['options'] as $id=>$title)<option value="{{$id}}">{{$title}} · {{$id}}</option>@endforeach
</select><button>Vincular página</button></form></article>
@endif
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
<button type="button" onclick="document.getElementById('cs-{{$net}}').showModal()">{{ $connected?'Gestionar':'Conectar' }}</button>
<dialog class="cs-modal" id="cs-{{$net}}" aria-labelledby="title-{{$net}}">
<div class="row"><h2 class="grow" id="title-{{$net}}">Conexión de {{$net}}</h2><button class="soft" type="button" onclick="this.closest('dialog').close()">Cerrar</button></div>
<small>{{$b->name}} · Empresa #{{$b->id}}</small>
@if($connected)
<p style="padding:10px;background:#e4f6f4;color:#124553;border-radius:8px">Al renovar, elige la misma cuenta <strong>{{ $connected }}</strong>. Los envíos mantienen su fecha y destino. Para cambiar de cuenta, espera a que terminen.</p>
@endif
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

<button>{{ $connected ? 'Renovar acceso de Instagram' : 'Detectar y vincular Instagram' }}</button></form>
@else<p>Conecta primero la página de Facebook asociada.</p>@endif
@else
@if(!$hasKeys)<p>Conexión pendiente de habilitación por el administrador.</p>@endif
@if($net==='Facebook')
@if($hasKeys)<form method="post" action="{{$base}}/facebook">@csrf
<button>{{$connected?'Renovar acceso con Facebook':'Conectar con Facebook'}}</button></form>@endif
@if($connected)
<form method="post" action="{{$base}}/quitar-meta" onsubmit="return confirm('¿Desconectar Facebook, Instagram y la bandeja de esta empresa?')">@csrf
<button class="soft">Desconectar Facebook e Instagram</button></form>
@endif

@elseif($hasKeys || $c)
@if($net==='YouTube')
<p>Para consultar comentarios se solicita youtube.force-ssl. Google permite ver, editar y eliminar permanentemente videos, valoraciones, comentarios y subtítulos con este permiso. La sincronización solo lee comentarios.</p>
@if($c)
<strong>{{match(json_decode($c->options??'{}',true)['comments_scope']??null){true=>'Permiso de comentarios concedido',false=>'Permiso de comentarios pendiente. Renueva el acceso.',default=>'Permiso sin comprobar. Renueva con el mismo canal.'} }}</strong>
@endif
@endif
<form method="post" action="{{$base}}/canal/{{$net}}">@csrf

@if($hasKeys)<button>{{$c?'Renovar acceso':'Conectar '.$net}}</button>@endif
@if($c)<button name="forget" value="1" class="soft" onclick="return confirm('¿Desvincular el canal de esta empresa?')">Desvincular</button>@endif
</form>
@endif
@endif
</dialog>
@endif
</article>
@endforeach
@include('centro.linkedin')
</div>
<script>document.querySelectorAll('.cs-modal').forEach(d=>d.addEventListener('close',()=>d.querySelectorAll('input[type=password]').forEach(i=>i.value='')))</script>
