<!doctype html><html lang="es"><meta charset="utf-8"><title>Recibo {{$payment['receipt']}}</title>
<style>body{margin:8vh auto;max-width:680px;padding:24px;font:17px/1.7 system-ui;color:#182341;border-top:5px solid #5846cb}h2{color:#086764}button{padding:12px}@media print{button{display:none}}</style>
<strong>ChellSocial · Recibo interno de pago</strong><p>{{$payment['receipt']}} · {{$payment['day']}}</p>
<h1>{{$name}}</h1><h2>$ {{number_format($payment['amount'],0,',','.')}} COP</h2>
<p>Plan {{$payment['plan']}} · {{$payment['method']}} {{$payment['ref']??''}}</p>
<p>Vigencia hasta {{$payment['until']??'sin cambio'}}<br>Registrado por {{$payment['actor']}}</p>
<button onclick="window.print()">Imprimir o guardar en PDF</button></html>
