@php
$now103=now('America/Bogota');
$months103=[];
for($i103=5;$i103>=0;$i103--)$months103[$now103->copy()->subMonthsNoOverflow($i103)->format('Y-m')]=0;
$annual103=0;
$set103=$selected?collect([$selected]):$companies;
$owed105=$late105=0;
foreach(DB::table('cs_centro')->where('kind','charge105')->whereIn('brand_id',$set103->pluck('id'))->cursor() as $row105){
    $charge105=(new App\Services\Centro($row105->brand_id))->read($row105);
    $owed105+=$charge105['balance'];
    if($charge105['due']<$now103->toDateString())$late105+=$charge105['balance'];
}
foreach(DB::table('cs_centro')->where('kind','payment100')->whereIn('brand_id',$set103->pluck('id'))->orderBy('id')->cursor() as $row103){
    $pay103=(new App\Services\Centro($row103->brand_id))->read($row103);
    $period103=substr($pay103['day'],0,7);
    if(isset($months103[$period103]))$months103[$period103]+=$pay103['amount'];
    if(substr($period103,0,4)===$now103->format('Y'))$annual103+=$pay103['amount'];
}
$exp103=$set103->filter(fn($x)=>$x->paid_until && $x->paid_until<=$now103->copy()->addDays(7)->toDateString())->sortBy('paid_until');
@endphp
<section class="box"><h2>Cobros · {{$selected?->name??'Todas las empresas'}}</h2>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin:16px 0">
@foreach(['Mes actual (COP)'=>end($months103),'Año actual (COP)'=>$annual103,'Vencidas o por vencer en 7 días'=>$exp103->count(),'Por cobrar (COP)'=>$owed105,'Saldo vencido (COP)'=>$late105,'Suspendidas'=>$set103->where('suspended',true)->count()] as $title103=>$num103)
<div style="border-left:3px solid var(--accent);padding-left:12px"><small>{{$title103}}</small><h2>{{number_format($num103,0,',','.')}}</h2></div>
@endforeach
</div>
<details><summary>Últimos seis meses y vigencias</summary>
@foreach($months103 as $label103=>$total103)
<p style="display:grid;grid-template-columns:65px 1fr auto;gap:8px;align-items:center">{{$label103}}<progress style="width:100%;accent-color:var(--accent)" max="{{max(1,max($months103))}}" value="{{$total103}}"></progress>$ {{number_format($total103,0,',','.')}}</p>
@endforeach
@foreach($exp103 as $due103)<p><a href="/soporte?page=admin&company={{$due103->id}}">{{$due103->name}} · {{$due103->paid_until}}</a></p>@endforeach
</details>
@if($selected)
@php($usage103=App\Services\Launch::usage($selected->id))
<p>IA · {{$usage103['used']}} / {{$usage103['cap']?:'sin límite'}} · Almacenamiento {{round((new App\Services\Pro($selected->id))->diskUsage()/1048576,2)}} MB</p>
@endif
</section>
