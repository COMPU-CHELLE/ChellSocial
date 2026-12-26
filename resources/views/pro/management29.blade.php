<style>
.s28 .cards29{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(205px,100%),1fr))}
.s28 .cards29 .box{margin:0;border-top:3px solid #148882;display:grid;gap:8px}.cards29 strong{font-size:clamp(18px,2vw,25px);overflow-wrap:anywhere}
.s28 .sales29{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(330px,100%),1fr));gap:18px}
.s28 .sales29 progress{accent-color:#544ad8;width:100%;height:13px}
.s28 .line29{border-bottom:1px solid #8496ad40;display:flex;flex-wrap:wrap;gap:10px;padding:12px 0;align-items:center}
.s28 .line29 a{flex:1 1 160px}.s28 .box{min-width:0;overflow-wrap:anywhere}
@media(max-width:700px){.s28 nav.box{display:grid;grid-template-columns:1fr 1fr;padding:8px;gap:4px}.s28 nav.box a{font-size:13px;padding:10px}.s28 .fields28>*{width:100%;min-width:0}.s28 .top28{padding:16px}.s28 .row{flex-wrap:wrap}.s28 table{display:block;overflow:auto}.s28 .box{padding:14px}}
</style>
@if($page==='overview'&&!$selected)
@php
$day29=$today->toDateString();
$live29=$companies->filter(fn($co)=>!$co->suspended&&(!$co->paid_until||$co->paid_until>=$day29));
$soon29=$live29->filter(fn($co)=>$co->paid_until&&$co->paid_until<=$today->copy()->addDays(14)->toDateString())->sortBy('paid_until');
$expired29=$companies->filter(fn($co)=>!$co->suspended&&$co->paid_until&&$co->paid_until<$day29);
$prices29=collect(App\Services\Platform::PLANS)->mapWithKeys(fn($p)=>[$p=>App\Services\Platform::limits($p)['price']??null]);
$paid29=$live29->whereNotIn('plan',['Prueba','Local']);
$open29=collect($deals)->whereNotIn('stage',['Ganado','Perdido']);
@endphp
<div class="cards29">
@foreach(['Empresas vigentes'=>$live29->count(),'Vencen en 14 días'=>$soon29->count(),'Vencidas'=>$expired29->count(),'Seguimientos pendientes'=>$open29->filter(fn($d)=>!empty($d['due'])&&$d['due']<=$day29)->count()] as $title29=>$value29)
<article class="box"><small>{{$title29}}</small><strong>{{$value29}}</strong></article>
@endforeach
</div>
@include('pro.sales101')
<div class="sales29">
<article class="box"><h2>Proyección comercial</h2>
<p>Valor mensual de planes vigentes</p><strong>$ {{number_format($paid29->sum(fn($co)=>(float)($prices29[$co->plan]??0)),0,',','.')}} COP</strong>
<p><small>Estimación según tarifas. Excluye planes locales y de prueba. {{$paid29->filter(fn($co)=>!isset($prices29[$co->plan]))->count()}} sin precio.</small></p>
@foreach($companies->countBy('plan') as $tier29=>$count29)
<div>{{$tier29}} · {{$count29}} <progress aria-label="{{$tier29}}" value="{{$count29}}" max="{{max(1,$companies->count())}}"></progress></div>
@endforeach
<a href="/soporte?page=crm">Oportunidades abiertas · $ {{number_format($open29->sum('amount'),0,',','.')}} COP →</a>
</article>
<article class="box"><h2>Renovaciones por atender</h2>
@forelse($expired29->concat($soon29)->sortBy('paid_until') as $co)
<div class="line29"><a href="/soporte?company={{$co->id}}">{{$co->name}}</a><small>{{$co->plan}}</small><b>{{$co->paid_until}}</b></div>
@empty<p>No hay vencimientos próximos ni atrasados.</p>@endforelse
<h3>Entregas por revisar</h3>
@forelse(DB::table('social_posts')->whereIn('delivery',['Revisar','Fallida'])->selectRaw('brand_id, count(*) as n')->groupBy('brand_id')->orderByDesc('n')->limit(10)->get() as $issue29)
<div class="line29"><a href="/soporte?company={{$issue29->brand_id}}">{{$companies->firstWhere('id',$issue29->brand_id)?->name}}</a><b>{{$issue29->n}}</b></div>
@empty<p>Sin entregas pendientes de revisión.</p>@endforelse
</article></div>
@endif
