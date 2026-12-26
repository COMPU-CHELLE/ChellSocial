@php
$co100=$collect100?$company:$b;
$charges105=(new App\Services\Centro($co100->id))->rows("charge105");
$records100=(new App\Services\Centro($co100->id))->rows('payment100');
$balance100=App\Services\Launch::usage($co100->id);
@endphp
@include("pro.ledger105")
<details class="box"><summary>Pagos y consumo · {{$co100->name}} · {{$records100->count()}} pagos</summary>
<p>Plan {{$co100->plan}} · Vigencia hasta {{$co100->paid_until?:'sin fecha límite'}} · IA {{$balance100['month']}} · {{$balance100['used']}} / {{$balance100['cap']?:'sin límite de solicitudes'}}</p>
@if($collect100)
<form enctype="multipart/form-data" class="fields28" method="post" action="/soporte/pagos/registrar">@csrf
<input type="hidden" name="brand" value="{{$co100->id}}"><input type="hidden" name="receipt" value="{{Str::uuid()}}">
@if($charges105->sum("balance"))<label>Aplicar a<select name="charge" required><option value="">Selecciona</option>@foreach($charges105 as $key105=>$x105)@if($x105["balance"])<option value="{{$key105}}">Saldo {{$x105["balance"]}} COP · {{$x105["due"]}}</option>@endif @endforeach</select></label>@endif
<label>Fecha de pago<input type="date" required name="day" value="{{now('America/Bogota')->toDateString()}}"></label>
<label>Medio<select name="method"><option>Efectivo</option><option>Transferencia</option></select></label>
<label>Importe COP<input type="number" min="1" required name="amount" value="{{$charges105->sum('balance')?:($terms['price']??'')}}"></label>
<label>Imagen opcional · hasta 1 MB<input name="image" type="file" accept="image/png,image/jpeg,image/webp"></label><label>Referencia obligatoria para transferencias<input name="ref" maxlength="80"></label>
@if(!$charges105->sum('balance'))<label>Nueva vigencia opcional<input name="until" type="date"></label>@endif
<label><input type="checkbox" name="confirmed" value="1" style="width:auto" required> Verifiqué el pago. La nueva fecha reemplaza la vigencia, incluso si era ilimitada.</label>
<button>Registrar pago</button></form>
<p>La suspensión manual se gestiona por separado.</p>
@endif
@forelse($records100 as $payment)
<article style="border-top:1px solid #8995aa55;padding:12px 0">
<strong>{{$payment['day']}} · $ {{number_format($payment['amount'],0,',','.')}} COP</strong> · {{$payment['method']}} · {{$payment['ref']}} · {{$payment['plan']}}
@if($collect100||$co100->role==="Admin")<a target="_blank" rel="noopener" href="/recibo/{{$co100->id}}/{{$payment['receipt']}}">Imprimir recibo</a>
@if(!empty($payment['proof'])) · <a href="/adjunto/{{$co100->id}}/{{$payment['proof']}}">Comprobante</a>@endif
@endif
<br><small>Recibo interno {{$payment['receipt']}} · {{$payment['actor']}} · Vigencia {{$payment['until']??'sin cambio'}}</small></article>
@empty <p>Aún no hay pagos registrados.</p> @endforelse
</details>
@unless($collect100)
<details class="box"><summary>Comparar planes</summary>
<div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(210px,100%),1fr))">
@foreach(App\Services\Platform::PLANS as $plan100)
@php($lim100=App\Services\Platform::limits($plan100))
<article style="border:1px solid #9996;border-radius:12px;padding:14px">
<strong>{{$plan100}} {{$co100->plan===$plan100?'· Actual':''}}</strong>
<p>{{isset($lim100['price'])?'$ '.number_format($lim100['price'],0,',','.').' COP / mes':'Precio por consultar'}}</p>
<p>Usuarios · {{$lim100['seats']?:'Sin límite'}}<br>Redes · {{$lim100['channels']?:'Sin límite'}}<br>Espacio · {{empty($lim100['mb'])?'Sin límite':$lim100['mb'].' MB'}}<br>IA · {{empty($lim100['ai'])?'No incluida':(($lim100['requests']??0)?:'Sin límite').' solicitudes / mes'}}</p>
@if(!empty($lim100['off']))<small>Módulos excluidos · {{implode(', ',$lim100['off'])}}</small>@endif
</article>
@endforeach</div></details>
@endunless
