@extends('base')
@section('content')
<style>
.s28{display:grid;gap:16px}.s28 nav,.s28 .fields28{display:flex;gap:12px;flex-wrap:wrap;align-items:end}.s28 .fields28 label{flex:1 1 190px}.s28 nav a{padding:10px 15px;border-radius:10px}.s28 nav a[aria-current=page]{background:#125d73;color:white}.s28 .top28{background:linear-gradient(110deg,#102b46,#413571);padding:24px;border-radius:18px;color:white}.s28 .top28 h1{color:white;margin:5px 0}.s28 summary{cursor:pointer}
</style>
<div class="s28">
@if($page!=='admin'&&count(App\Services\Platform::get('security31')))<a class="box" href="/soporte?page=admin#security31">Revisar alertas de seguridad →</a>@endif
<div class="top28"><small>PANEL DE SOPORTE</small><h1>{{['overview'=>'Resumen general','companies'=>'Empresas','users'=>'Usuarios','activity'=>'Actividad','crm'=>'CRM comercial','admin'=>'Administración'][$page]}}</h1></div>
@include('pro.management29')
@if($page==='users')
@include('pro.users32')
@elseif($page==='activity')
@include('pro.audit29')
@elseif($page==='overview')
@include('pro.owner30')
@include("pro.money103")
<form class="box row"><label class="grow">Consultar empresa<select name="company" onchange="this.form.submit()"><option value="">Todas las empresas</option>
@foreach($companies as $co)<option value="{{$co->id}}" @selected($co->id===$id)>{{$co->name}}</option>@endforeach
</select></label><button>Consultar</button></form>
@if($selected)
@include('pro.company29')
<article class="box"><h2>{{$selected->name}}</h2><p>{{$selected->plan}} · {{$selected->suspended?'Suspendida':($selected->paid_until?'Vigencia hasta '.$selected->paid_until:'Sin vencimiento')}}</p>
<p>{{DB::table('brand_members')->where('brand_id',$id)->count()}} miembros · {{DB::table('social_posts')->where('brand_id',$id)->count()}} publicaciones · {{DB::table('social_posts')->where('brand_id',$id)->whereIn('delivery',['Revisar','Fallida'])->count()}} por revisar</p>
<p>Redes vinculadas · {{implode(', ',App\Services\Platform::networks($id))?:'Sin conexiones'}}</p>
<a href="/soporte?page=admin&company={{$id}}">Gestionar plan y miembros →</a></article>
@else
@include('pro.global27')
@endif
@elseif($page==='admin')
<div class="bar101" aria-label="Secciones" data-admin-memory="cs.admin.{{auth()->id()}}">
<button type="button" data-show="access">Accesos</button><button type="button" data-show="security">Seguridad</button><button type="button" data-show="updates">Actualizaciones</button><button type="button" data-show="mail">Correo e IA</button><button type="button" data-show="apps">Integraciones</button><button type="button" data-show="plans">Planes</button><button type="button" data-show="billing">Suscripciones</button><button type="button" data-show="diag">Diagnóstico</button></div>
<section class="module101" data-pane="access">
@include('pro.sessions100')

</section>
<section class="module101" data-pane="security">
@include('pro.security31')

</section>
<section class="module101" data-pane="updates">
<a class="box" href="/soporte/archivo">Archivo de actualizaciones · Consultar espacio y organizar respaldos →</a>
<details class="box"><summary>Subir actualización firmada</summary>
<p>Selecciona el ZIP generado desde Git y su firma .sig. La instalación requiere confirmación aparte.</p>
<form class="fields28" method="post" action="/soporte/upload" enctype="multipart/form-data">@csrf
<label>Paquete<input type="file" name="package" accept=".zip" required></label><label>Firma<input type="file" name="signature" accept=".sig" required></label>
<label>Contraseña de Soporte<input type="password" name="password" autocomplete="current-password" required></label><button>Verificar y guardar</button></form></details>

</section>
@include('admin')
<section class="module101" data-pane="updates">
@include('pro.restore29')

</section>
<section class="module101" data-pane="diag">
@include('pro.diagnostics30')

</section>
@else
@php
$isDeal=$page==='crm';
$deal=$deals[(string)request('deal','')]??[];
@endphp
<article class="box"><h2>{{$isDeal?'Oportunidad de venta':'Alta de empresa'}}</h2>
<form class="fields28" method="post" action="/soporte/{{$isDeal?'crm':'company'}}">@csrf
<label>Empresa<input required maxlength="90" name="company" value="{{old('company',$deal['company']??'')}}"></label>
<label>Correo del administrador<input type="email" required name="email" value="{{old('email',$deal['email']??'')}}" @if($deal) readonly @endif></label>
<label>Plan<select name="plan">@foreach(App\Services\Platform::PLANS as $plan)<option @selected(($deal['plan']??'Profesional')===$plan)>{{$plan}}</option>@endforeach</select></label>
@if($isDeal)
<label>Etapa<select name="stage">@foreach(App\Services\Pro::STAGES as $stage)<option @selected(($deal['stage']??'')===$stage)>{{$stage}}</option>@endforeach</select></label>
<label>Teléfono<input name="phone" value="{{$deal['phone']??''}}"></label><label>Seguimiento<input type="date" name="due" value="{{$deal['due']??''}}"></label>
<label>Valor en COP<input type="number" min="0" name="amount" required value="{{$deal['amount']??0}}"></label>
<button>Guardar oportunidad</button>
@else
<label>Nombre del administrador<input name="owner" required></label><label>Vencimiento (obligatorio para prueba)<input type="date" name="paid_until"></label>
<label>Contraseña inicial<input type="password" minlength="12" autocomplete="new-password" name="password" required></label><label>Confirmar contraseña<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
<button>Crear empresa y administrador</button>
@endif
</form></article>
<article class="box">
@if($isDeal)
<h2>Seguimiento de ventas · {{count($deals)}}</h2>
@forelse($deals as $key=>$d)
<p class="row"><b class="grow">{{$d['company']}} · {{$d['stage']}}</b> {{$d['plan']}} · $ {{number_format($d['amount'],0,',','.')}} COP · {{$d['due']??'Sin fecha'}}
<a href="/soporte?page=crm&deal={{$key}}">Editar</a>
@if(empty($d['brand']))<a href="/soporte?page=companies&deal={{$key}}">Crear empresa</a>@else<a href="/soporte?company={{$d['brand']}}">Consultar empresa</a>@endif</p>
@empty<p>Agrega tu primera oportunidad de venta.</p>@endforelse
@else
@foreach($companies as $co)<p class="row"><a class="grow" href="/soporte?company={{$co->id}}">{{$co->name}}</a>{{$co->plan}} · {{$co->suspended?'Suspendida':'Habilitada'}} <a href="/soporte?page=admin&company={{$co->id}}">Gestionar</a></p>@endforeach
@endif
</article>
@endif
</div>
@endsection
