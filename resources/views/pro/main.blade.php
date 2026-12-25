@extends('base')
@section('content')
@include('pro.style')
<div class="pro">
<div class="proHead"><small>{{mb_strtoupper($b->name)}} · {{$day->format('d/m/Y')}}</small><h1>{{$page==='salud'?'Salud del sistema':'Clientes y oportunidades'}}</h1></div>
@if($page==='salud')
@include('pro.health')
@else
@include('pro.crm')
@endif
</div>
@endsection
