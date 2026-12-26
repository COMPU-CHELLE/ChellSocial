@extends('base')
@section('content')
<form class="box login" action="/elegir-empresa" method="post" style="max-width:460px;margin:8vh auto">@csrf
<h2>Selecciona tu empresa</h2>
<label>Empresa<select name="company" required><option value="">Elige una empresa</option>
@foreach($options as $option)<option value="{{$option->id}}">{{$option->name}}</option>@endforeach
</select></label>
<button class="full">Ingresar</button>
<a href="/ingresar">Usar otra cuenta</a>
</form>
@endsection
