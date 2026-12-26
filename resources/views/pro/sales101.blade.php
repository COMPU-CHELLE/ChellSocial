@php
$paid101=DB::table('cs_centro')->where('kind','payment100')->whereIn('brand_id',$companies->pluck('id'))->get(['brand_id','payload'])->map(fn($r)=>(new App\Services\Centro($r->brand_id))->read($r))->groupBy(fn($p)=>substr($p['day'],0,7))->map(fn($payments)=>$payments->sum('amount'));
$max101=max(1,$paid101->max()??0);
@endphp
<div class="duo101">
<section class="box"><h2>Pagos recibidos · COP</h2>
@for($m101=5;$m101>=0;$m101--)
@php($dt101=$today->copy()->startOfMonth()->subMonths($m101))
@php($total101=$paid101->get($dt101->format('Y-m'),0))
<div class="barChart101"><span>{{$dt101->locale('es')->isoFormat('MMM YY')}}</span><i><em style="width:{{100*$total101/$max101}}%"></em></i><b>$ {{number_format($total101,0,',','.')}}</b></div>
@endfor
</section>
<section class="box"><h2>Oportunidades por etapa</h2>
@foreach(App\Services\Pro::STAGES as $stage101)
@php($n101=collect($deals)->where('stage',$stage101)->count())
<div class="barChart101"><span>{{$stage101}}</span><i><em style="width:{{100*$n101/max(1,count($deals))}}%"></em></i><b>{{$n101}}</b></div>
@endforeach
</section></div>
