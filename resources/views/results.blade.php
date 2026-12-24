<article class="box results"><div class="row"><h2 class="grow">Rendimiento en redes</h2><a class="soft" href="{{$base}}/informe">Exportar historial CSV</a><button class="soft" onclick="window.print()">Imprimir / PDF</button></div>
<p>Última medición disponible por publicación del periodo. Un guion indica que la plataforma no informó el dato.</p>
<div class="tablewrap"><table><thead><tr><th>Publicación</th><th>Vistas</th><th>Me gusta o reacciones</th><th>Comentarios</th><th>Compartidos</th><th>Medición</th></tr></thead><tbody>
@forelse($posts->where('delivery','Publicada') as $p)
@php($value=json_decode($p->metrics??'{}',true))
<tr><td>{{$p->network}} · {{Str::limit($p->body,45)}}</td>@foreach(['views','likes','comments','shares','checked'] as $field)<td>{{$value[$field]??'—'}}</td>@endforeach</tr>
@empty<tr><td colspan="6">Aún no hay entregas confirmadas en este periodo.</td></tr>@endforelse</tbody></table></div>
@if($b->role==='Admin')<p>Actualizar desde el servidor · <code>php artisan chell:metricas {{$b->id}}</code></p>@endif
</article>
