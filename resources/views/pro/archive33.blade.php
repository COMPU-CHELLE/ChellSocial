@extends('base')
@section('content')
<div style="max-width:1000px;margin:auto;display:grid;gap:16px">
<a href="/soporte?page=admin&amp;section=updates">← Administración</a>
<section class="box"><h1>Archivo de actualizaciones</h1>
<h2>{{number_format(array_sum(array_column($rows,'bytes'))/1048576,2)}} MB identificados</h2>
<p>Se agrupan paquetes, firmas y respaldos antiguos en storage/app/private/actualizaciones/ por versión. Moverlos conserva su tamaño. Las copias privadas de recuperación y los archivos sin versión quedan fuera del recuento.</p>
<p>La versión instalada y la anterior se mantienen en su ubicación. Durante una actualización se bloquean los cambios.</p>
@if(collect($rows)->contains(fn($r)=>$r['allowed'] && $r['files']))
<form method="post" class="row">@csrf<input type="hidden" name="operation" value="group"><label>Contraseña de Soporte<input type="password" name="password" required autocomplete="current-password"></label><button>Agrupar versiones antiguas</button></form>
@endif
</section>
@php($policy100=App\Services\Platform::get('archive100'))
<details class="box"><summary>Conservación y compresión</summary>
<form method="post">@csrf<input type="hidden" name="operation" value="policy">
<label>Versiones recientes protegidas<input name="keep" type="number" min="2" max="50" required value="{{$policy100['keep']??2}}"></label>
<label><input style="width:auto" type="checkbox" name="automatic" value="1" @checked($policy100['automatic']??false)> Agrupar versiones antiguas a las 03:15 de Bogotá sin comprimirlas.</label>
<label>Contraseña de Soporte<input type="password" required name="password"></label><button>Guardar política</button></form>
<form method="post">@csrf<input type="hidden" name="operation" value="bulk">
<label><input type="checkbox" required name="confirm" value="1" style="width:auto"> Tengo copia externa y autorizo sustituir hasta cinco carpetas archivadas por ZIP verificados si ocupan menos.</label>
<label>Contraseña de Soporte<input name="password" type="password" required></label><button>Comprimir lote</button></form>
</details>
@foreach($rows as $v=>$r)
<section class="box"><h3>Versión {{App\Services\Launch::label($v)}} · {{number_format($r['bytes']/1024,1)}} KB</h3>
<p>{{isset($r['error'])?'Revisar permisos o enlaces':(!$r['allowed']?'Protegida':($r['files']?'Por agrupar':'Archivada'))}}</p>
@foreach($r['files'] as $path)<div>{{basename($path)}}</div>@endforeach
@if($r['dir']&&!isset($r['error']))@foreach(glob($r['dir'].'/*')?:[] as $path)<div>{{$v}}/{{basename($path)}}</div>@endforeach @endif
@if($r['allowed']&&$r['backup'])
<details><summary>Comprimir respaldo de código</summary>
<p>Conserva una copia externa primero. Para usar este respaldo manualmente tendrás que descomprimirlo. Se omiten las carpetas vacías.</p>
<form method="post">@csrf<input type="hidden" name="operation" value="compress"><input type="hidden" name="version" value="{{$v}}">
<label><input style="width:auto" type="checkbox" name="confirm" value="1" required> Autorizo reemplazar la carpeta por su ZIP después de verificar cada archivo y comprobar que ocupa menos.</label>
<label>Contraseña de Soporte<input type="password" name="password" required autocomplete="current-password"></label><button>Comprimir respaldo {{$v}}</button></form></details>
@endif
</section>
@endforeach
</div>
@endsection
