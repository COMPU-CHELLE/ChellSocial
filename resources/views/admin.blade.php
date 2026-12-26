@php
$settings=App\Services\Platform::get('access');
$open=App\Services\Platform::registration();
$plans=App\Services\Platform::PLANS;
$members=DB::table('brand_members')->join('users','users.id','=','brand_members.user_id')->whereIn('brand_id',$managed->pluck('id'))->select('brand_id','email','role')->orderBy('email')->get()->groupBy('brand_id');
$owners=DB::table('brand_members')->join('brands','brand_id','=','brands.id')->where(['user_id'=>auth()->id(),'role'=>'Admin'])->pluck('name','brand_id');
@endphp
<style>
.cs-admin{display:grid;gap:16px}.cs-admin summary{cursor:pointer;font-weight:700;padding:10px 0}.cs-admin .row{align-items:end;gap:12px;flex-wrap:wrap}.cs-admin label{min-width:120px;flex:1}.cs-admin input,.cs-admin select{width:100%;min-width:0}.cs-admin details{border-top:1px solid #8695ad38;padding:8px 0}.cs-admin small{display:block;margin:.5rem 0}.cs-admin code{overflow-wrap:anywhere}.cs-admin form{margin:12px 0}
.cs-admin .filter104 :is(button,a.btn){display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:auto;box-sizing:border-box;height:42px;padding:0 18px;margin:0}</style>
<div class="cs-admin">
@isset($b)
@include("pro.global27")
@endisset
<section class="module101" data-pane="updates">
@include("pro.release")
@include("pro.releaseWatch")

</section>
<section class="module101" data-pane="access">
<article class="box"><h2>Configuración general · ChellSocial 1.05</h2>
@isset($b)
<p><a href="#correo21">Correo e IA</a> · <a href="#global21">Aplicaciones</a> · <a href="{{$base}}?page=marca">Marca</a> · <a href="{{$base}}/pro/salud">Salud</a> · <a href="{{$base}}?page=perfil">Mi perfil</a></p>
@endisset
<details><summary>Historial de versiones</summary><p>1.05 · Cartera y tickets</p><p>1.04 · Navegación y tickets</p><p>1.03 · Mesa de ayuda, cobros y multimedia</p><p>1.02 · Ajustes de campañas y multimedia</p><p>1.01 · Paneles y campañas configurables</p><p>1.00 · Cobros manuales, sesiones, CRM y planificación</p><p>3.1 · Seguridad de paquetes, segundo factor y avisos de actualización.</p><p>3.0 · Cuentas independientes, diagnóstico, copias cifradas y papelera multimedia.</p><p>2.9 · Renovaciones, actividad, separación de cuentas y restauración de código.</p><p>2.8 · Soporte, empresas, oportunidades y visibilidad por usuario.</p><p>2.7 · Tendencias, proyección comercial, preferencias y organización por empresa.</p><p>2.6 · Carpeta permanente de paquetes e historial paginado.</p><p>2.5 · Novedades, progreso y actualización automática del estado.</p><p>2.4 · Control de entregas e historial de instalaciones.</p><p>2.3 · Rendimiento por red, papelera, planes, multimedia y actualizaciones.</p><p>2.2 · Respuestas públicas de YouTube, filtros, prueba SMTP y registro de permisos.</p><p>2.1 · Permisos de YouTube, tablero comercial, invitaciones, foto personal, filtros de avisos y actividad diaria.</p><p>2.0 · Diagnósticos por publicación y ajustes de correo e IA.</p></details></article>
<article class="box"><h2>Plataforma · {{$managed->total()}} empresas · {{DB::table('users')->count()}} usuarios</h2>
<form method="post" class="row" action="/plataforma/access">@csrf
<label>Registro de empresas<select name="open"><option value="0">Cerrado</option><option value="1" @selected($open)>Abierto</option></select></label>
<label>Días de prueba para empresas nuevas<input type="number" name="days" min="0" max="365" required value="{{$settings['days']??0}}"></label><button>Guardar acceso</button></form>
<small>Con 0 días se aplica el plan Local sin vencimiento. El registro crea una empresa con su administrador. Las empresas existentes mantienen su plan.</small>
@if($open)<code>{{url('/registro')}}</code>@endif</article>

</section>
<section class="module101" data-pane="mail">
<div id="correo21">@include('pro.services')</div>

</section>
<section class="module101" data-pane="apps">
<article class="box"><h2 id="global21">Aplicaciones globales</h2>
@isset($b)
<p>Meta en {{$b->name}} · {{DB::table('social_credentials')->where(['brand_id'=>$b->id,'network'=>'Facebook'])->exists()?'Configuración propia':(filled(App\Services\SocialKeys::read(0,'Facebook')['secret']??null)?'Configuración compartida':'Sin claves de aplicación')}}. El estado de la cuenta vinculada se consulta en <a href="{{$base}}?page=redes">Redes sociales</a>.</p>
@endisset
<p>Las credenciales propias de cada empresa conservan prioridad. Solo se comparten las claves de aplicación. Cada cliente autoriza su propia cuenta.</p>
@foreach(App\Services\Platform::NETS as $net)
@php($ready=filled(App\Services\SocialKeys::read(0,$net)['secret']??null))
<details><summary>{{$net==='Facebook'?'Facebook e Instagram':$net}} · {{$ready?'Configurada':'Pendiente'}}</summary>
<small>Configuración local. La aprobación y la disponibilidad se verifican en cada plataforma.</small>
<code>{{match($net){'Facebook'=>rtrim(config('app.url'),'/').'/facebook/regreso','LinkedIn'=>App\Services\LinkedChannel::callback(),default=>(new App\Services\ChannelAuth)->redirectUri($net)} }}</code>
@if($net!=='LinkedIn')
<form method="post" class="row" action="/plataforma/keys" onsubmit="return confirm('¿Usar esta aplicación para las empresas sin claves propias?')">@csrf
<input type="hidden" name="net" value="{{$net}}"><label>Copiar solo las claves de aplicación<select name="source" required><option value="">Elige una empresa propia</option>@foreach($owners as $id=>$title)<option value="{{$id}}">{{$title}}</option>@endforeach</select></label><button>Usar como global</button></form>
@endif
<form method="post" class="row" action="/plataforma/keys" autocomplete="off">@csrf
<input type="hidden" name="net" value="{{$net}}">
<label>App ID o Client ID<input name="client" required maxlength="255"></label>
<label>Clave secreta<input name="password" type="password" autocomplete="new-password" required maxlength="2048"></label>
@if($net==='Facebook')<label>Configuration ID opcional<input name="config_id" pattern="[0-9]+"></label>@endif
<button>Guardar aplicación</button></form></details>
@endforeach</article>

</section>
<section class="module101" data-pane="plans">
<article class="box"><h2>Límites por plan</h2><p>0 indica sin límite adicional. Los límites se aplican al añadir usuarios o redes. Se conservan las conexiones anteriores.</p>
@foreach($plans as $plan)
@php($limits=App\Services\Platform::limits($plan))
<form class="row" method="post" action="/plataforma/plan">@csrf
<b style="min-width:110px">{{$plan}}</b><input type="hidden" name="plan" value="{{$plan}}">
<label>Mensualidad COP<input type="number" min="0" max="999999999" name="price" value="{{$limits['price']??''}}" placeholder="Sin definir"></label><label>Usuarios<input type="number" name="seats" min="0" max="9999" required value="{{$limits['seats']}}"></label>
<label>Espacio (MB)<input type="number" name="mb" min="0" max="1000000" value="{{$limits['mb']??0}}"></label><label><input style="width:auto" type="checkbox" name="ai" value="1" @checked($limits['ai']??false)> IA del plan</label>
<label>Solicitudes IA al mes · 0 sin límite<input type="number" min="0" max="1000000" name="requests" value="{{$limits['requests']??0}}"></label>
<label>Redes<input type="number" name="channels"  min="0" max="5" required value="{{$limits['channels']}}"></label>
<details><summary>Restringir módulos del plan</summary>
@foreach(['crm','bandeja','informes','analisis','campana'] as $mod100)
<label><input style="width:auto" name="off[]" value="{{$mod100}}" type="checkbox" @checked(in_array($mod100,$limits['off']??[]))> Desactivar {{$mod100}}</label>
@endforeach
</details><button>Guardar límites</button></form>
@endforeach</article>

</section>
<section class="module101" data-pane="billing">
<article class="box"><h2>Empresas y suscripciones</h2><p>Cartera y renovaciones por empresa. Los pagos se registran manualmente.</p>
<form class="row filter104"><input type="hidden" name="page" value="admin"><input type="hidden" name="section" value="billing">
<label>Buscar empresa<input name="empresaQ" value="{{request('empresaQ')}}"></label><label>Plan<select name="tier"><option value="">Todos</option>@foreach($plans as $tier)<option @selected(request('tier')===$tier)>{{$tier}}</option>@endforeach</select></label>
<label>Estado<select name="situation"><option value="">Todos</option><option value="paused" @selected(request('situation')==='paused')>Suspendidas</option><option value="soon" @selected(request('situation')==='soon')>Vencen en 7 días</option></select></label><button>Filtrar</button><a class="btn soft" href="{{url()->current()}}?page=admin&amp;section=billing">Limpiar</a></form>
<small>En el plan Prueba, una vigencia vacía aplica los días de prueba configurados a partir de hoy. Los precios son informativos.</small>
@foreach($managed as $company)
@php($terms=App\Services\Platform::limits($company->plan))
@php($team=$members->get($company->id,collect()))
@php($nets=App\Services\Platform::networks($company->id))
<details><summary>#{{$company->id}} · {{$company->name}} · {{$company->plan}} · {{$company->suspended?'Suspendida':(($company->paid_until && $company->paid_until<now(App\Services\BrandClock::zone($company->id))->toDateString())?'Vencida':'Activa')}}</summary>
@include('pro.payments100',['collect100'=>true])
<p>{{isset($terms['price'])?'$ '.number_format($terms['price'],0,',','.').' COP / mes':'Sin precio definido'}} · {{$team->count()}} usuarios · {{implode(', ',$nets)?:'Sin redes conectadas'}}</p>
<form method="post" class="row" action="/empresa/{{$company->id}}/plan">@csrf
<label>Plan<select name="plan">@foreach($plans as $plan)<option @selected($company->plan===$plan)>{{$plan}}</option>@endforeach</select></label>
<label>Vigencia opcional<input name="paid_until" type="date" value="{{$company->paid_until}}"></label>
<label>Estado<select name="suspended"><option value="0">Activa</option><option value="1" @selected($company->suspended)>Suspendida</option></select></label><button>Guardar suscripción</button></form>
<label>Buscar por correo o permiso<input type="search" oninput="this.closest('details').querySelectorAll('.person22').forEach(x=>x.hidden=!x.textContent.toLowerCase().includes(this.value.toLowerCase()))"></label>
@foreach($team as $u)
<div class="person22"><form method="post" class="row" action="/plataforma/member" onsubmit="return confirm('¿Aplicar este cambio de acceso?')">@csrf
<input type="hidden" name="brand" value="{{$company->id}}"><input type="hidden" name="email" value="{{$u->email}}">
<label>{{$u->email}} · {{$u->role}}<select name="role">@foreach(['Lectura','Editor','Admin','Retirar'] as $r22)<option @selected($u->role===$r22)>{{$r22}}</option>@endforeach</select></label><button class="soft">Aplicar permiso</button></form></div>
@endforeach
<form method="post" class="row" action="/plataforma/member">@csrf<input type="hidden" name="brand" value="{{$company->id}}">
<label>Correo de usuario registrado<input type="email" name="email" required></label>
<label>Acceso<select name="role">@foreach(['Lectura','Editor','Admin','Retirar'] as $role)<option>{{$role}}</option>@endforeach</select></label><button>Actualizar equipo</button></form>
</details>
@endforeach
<div class="row">@if($managed->previousPageUrl())<a href="{{$managed->previousPageUrl()}}">Anterior</a>@endif Página {{$managed->currentPage()}} de {{$managed->lastPage()}} @if($managed->nextPageUrl())<a href="{{$managed->nextPageUrl()}}">Siguiente</a>@endif</div>
</article>
</section>
</div>
