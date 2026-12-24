@extends('base')
@section('content')
<form method="post" action="/empresa" class="box">@csrf<label>Nueva empresa<input name="company" required></label><button>Crear empresa</button></form>
@endsection
