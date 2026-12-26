@php($ledger26=App\Services\ReleaseLibrary::history())
<style>
#updates25 .folder26{display:flex;align-items:center;gap:14px;padding:16px;background:var(--bg);border:1px solid var(--line);border-radius:14px;margin:16px 0}
#updates25 .folder26 svg{color:var(--accent);flex-shrink:0}
#updates25 .folder26 code{display:block;overflow-wrap:anywhere;margin:5px 0;color:var(--ink)}
#updates25 .folder26 small{display:block;color:var(--mute)}
#history25 table{width:100%;border-collapse:collapse;font-size:14px}
#history25 th,#history25 td{text-align:left;padding:13px 9px;border-bottom:1px solid var(--line);vertical-align:top;overflow-wrap:anywhere}
#history25 th{font-size:12px;background:var(--bg);color:var(--mute)}
#history25 .state26{display:inline-block;padding:4px 10px;border-radius:16px;background:#fff1d5;color:#834714;font-size:12px;font-weight:700}
#history25 .state26.ok{background:#ddf7ed;color:#086344}
#history25 .state26.off{background:#e7ecf8;color:#344764}
#history25 .u25line{margin-top:14px}
#history25>summary{margin-bottom:14px}
#history25 td summary{font-size:13px;padding:0}
@media(max-width:740px){#history25 thead{display:none}#history25 tr{display:grid;grid-template-columns:1fr 1fr;border-bottom:1px solid var(--line);padding:10px 0}#history25 td{display:block;border:none;padding:6px}#history25 td:before{display:block;content:attr(data-label);font-size:12px;color:var(--mute);margin-bottom:3px}#history25 td:last-child{grid-column:1/-1}}
</style>
<div class="folder26"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 6q0-2 2-2h5l3 3h6q2 0 2 2v9q0 2-2 2H5q-2 0-2-2zM3 10h18"/></svg>
<div><b>Carpeta de actualizaciones</b>
<code>ChellSocial/actualizaciones/</code>
<small>Sube primero el ZIP completo y después la firma .zip.sig. Conserva la clave privada fuera del servidor. Pulsa «Consultar estado» y revisa los detalles antes de confirmar.</small>
@if(!is_dir(base_path('actualizaciones')))<p class="u25warn">Crea la carpeta actualizaciones junto a artisan.</p>@endif
@if($panel25['notice'])<p class="u25warn">{{$panel25['notice']}}</p>@endif
@if(isset($packet['archive']))<p>Paquete detectado · {{$packet['archive']}}</p>@endif
</div></div>
<details id="history25" open><summary>Historial de actualizaciones · {{$ledger26['count']}}</summary>
<table aria-label="Historial de actualizaciones"><thead><tr><th>Versión</th><th>Fecha local</th><th>Responsable</th><th>Archivos</th><th>Resultado</th><th>Información</th></tr></thead>
<tbody>
@forelse($ledger26['rows'] as $event26)
<tr>
<td data-label="Versión"><b>{{App\Services\Launch::label($event26['version'])}}</b></td>
<td data-label="Fecha local">{{$stamp25($event26['at'])}}</td>
<td data-label="Responsable">{{$event26['who']}}</td>
<td data-label="Archivos">{{$event26['count']??'—'}}</td>
<td data-label="Resultado"><span class="state26 {{$event26['state']==='Instalada'?'ok':($event26['state']==='Cancelada'?'off':'')}}">{{str_starts_with($event26['state'],'Revisar')?'Revisar':$event26['state']}}</span></td>
<td data-label="Información"><details><summary>Detalles</summary>
@if(!empty($event26['archive']))<p>{{$event26['archive']}}</p>@endif
@if(!empty($event26['requested']))<p>Solicitud · {{$stamp25($event26['requested'])}}</p>@endif
@if(!empty($event26['note']))<p>{{$event26['note']}}</p>@endif
@forelse($event26['notes']??[] as $change26)<p>{{$change26}}</p>@empty<small>Sin notas guardadas.</small>@endforelse
</details></td>
</tr>
@empty<tr><td colspan="6">Todavía no hay solicitudes registradas.</td></tr>@endforelse
</tbody></table>
<div class="u25line">
@if($ledger26['page']>1)<a href="{{request()->fullUrlWithQuery(['historial'=>$ledger26['page']-1])}}#history25">← Anterior</a>@endif
<span>Página {{$ledger26['page']}} de {{$ledger26['pages']}}</span>
@if($ledger26['page']<$ledger26['pages'])<a href="{{request()->fullUrlWithQuery(['historial'=>$ledger26['page']+1])}}#history25">Siguiente →</a>@endif
</div></details>
