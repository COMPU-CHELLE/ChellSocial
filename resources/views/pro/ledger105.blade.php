<details class="box"><summary>Cartera · $ {{number_format($charges105->sum('balance'),0,',','.')}} COP por cobrar</summary>
@foreach($charges105 as $charge105)
<p><strong>{{$charge105['balance']?($charge105['due']<now(App\Services\BrandClock::zone($co100->id))->toDateString()?'Vencido':'Pendiente'):'Pagado'}}</strong> · Vence {{$charge105['due']}} · Descuento {{$charge105['discount']}} % · Total $ {{number_format($charge105['net'],0,',','.')}} · Saldo $ {{number_format($charge105['balance'],0,',','.')}} COP · Gracia {{$charge105['grace']}} días · Renovación {{$charge105['renew']??'manual'}}
@if(!empty($charge105['review'])) · Revisar vigencia manualmente @endif</p>
@endforeach
@if($collect100 && !$charges105->sum('balance'))
<form method="post" class="fields28" action="/soporte/cartera/{{$co100->id}}">@csrf
<input name="code" type="hidden" value="{{Str::uuid()}}">
<label>Importe COP<input name="gross" required type="number" min="1" max="999999999" value="{{$terms['price']??''}}"></label>
<label>Descuento %<input name="discount" required type="number" value="0" min="0" max="99"></label>
<label>Vencimiento<input name="due" required type="date" value="{{$co100->paid_until}}"></label>
<label>Días de gracia<input name="grace" required type="number" value="0" min="0" max="30"></label>
<label>Renovar al pagar hasta<input name="renew" type="date"></label>
<label><input type="checkbox" style="width:auto" name="confirm" required> Confirmo el cobro y la extensión inmediata de la vigencia si indico días de gracia.</label>
<button>Registrar cobro</button></form>
<p>Para automatizar usa la fecha de vigencia actual. Al vencer la gracia se bloquean las operaciones. La renovación respeta las suspensiones manuales.</p>
@endif
</details>
