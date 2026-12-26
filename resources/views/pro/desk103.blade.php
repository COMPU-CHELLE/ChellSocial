@extends('base')
@section('content')
<style>
body.workspace main .desk{width:100%;max-width:none;min-width:0;box-sizing:border-box;display:grid;grid-template-columns:minmax(0,1fr);gap:16px;justify-self:stretch;margin:0}
.desk summary{cursor:pointer}.desk p{white-space:pre-wrap;overflow-wrap:anywhere}.desk form,.desk .cards105{display:grid;gap:14px}.desk .cards105{grid-template-columns:repeat(3,1fr)}.desk .cards105 article{border-top:3px solid var(--accent);margin:0}.desk .cards105 strong{display:block;font-size:26px}.desk form.filter105{display:flex;flex-wrap:wrap;align-items:end}.desk .filter105 label{flex:1 1 160px}.desk .filter105 :is(button,a){height:42px;display:inline-flex;align-items:center;box-sizing:border-box;margin:0}.desk dialog{width:min(620px,90vw);border:1px solid var(--line);border-radius:18px;padding:22px}.desk dialog::backdrop{background:#10183288}.desk table{width:100%;border-collapse:collapse;text-align:left}.desk :is(td,th){padding:13px;border-bottom:1px solid var(--line);overflow-wrap:anywhere}.desk .detail105{text-align:left}.desk form button{justify-self:start}
@media(max-width:620px){.desk .cards105{gap:5px}.desk .cards105 article{padding:6px;font-size:11px}.desk table{min-width:620px}}
</style>
<div class="desk">
<div class="row"><h1 class="grow">Centro de ayuda</h1>
@unless($owner)<button onclick="document.getElementById('new105').showModal()">＋ Nueva solicitud</button>@endunless</div>
<div class="cards105">@foreach($counts as $label105=>$count105)<article class="box">{{$label105==='Pendiente'?'Abiertos':($label105==='Respondido'?'Respondidos':'Cerrados')}}<strong>{{$count105}}</strong></article>@endforeach</div>
<form class="box filter105">
@if($owner)
<label>Empresa<select name="company"><option value="">Todas</option>
@foreach(DB::table('brands')->orderBy('name')->get() as $company)<option value="{{$company->id}}" @selected($id===$company->id)>{{$company->name}}</option>@endforeach
</select></label>@endif
<label>Asunto<input name="q" value="{{request()->string('q')}}" maxlength="110"></label>
@foreach(['status'=>['Estado',array_keys($counts)],'priority'=>['Prioridad',['Normal','Alta','Urgente']]] as $field105=>$set105)
<label>{{$set105[0]}}<select name="{{$field105}}"><option value="">Todas</option>@foreach($set105[1] as $opt105)<option @selected(request($field105)===$opt105)>{{$opt105}}</option>@endforeach</select></label>
@endforeach
<button>Filtrar</button><a class="btn soft" href="/ayuda">Limpiar</a></form>
@unless($owner)
<details class="box"><summary>Preguntas frecuentes</summary><h3>¿Cómo programo una campaña?</h3><p>Abre Campañas, crea borradores y revisa cada pieza en Planificación antes de autorizarla.</p><h3>¿Dónde reviso fallos?</h3><p>Consulta Envíos y Salud del sistema. Incluye en el ticket la red y el número de publicación.</p><h3>¿Cómo renuevo el plan?</h3><p>Solicita la renovación aquí. Si pagaste por transferencia, puedes adjuntar una captura con los datos sensibles ocultos.</p></details>
<dialog id="new105"><div class="row"><h2 class="grow">Nueva solicitud</h2><button class="soft" onclick="this.closest('dialog').close()">Cancelar</button></div>
<form enctype="multipart/form-data" method="post" action="/ayuda/{{$id}}">@csrf
<label>Asunto<input name="subject" maxlength="110" required></label>
<label>Prioridad<select name="priority"><option>Normal</option><option>Alta</option><option>Urgente</option></select></label>
<label>Descripción<textarea name="text" maxlength="2500" required placeholder="Describe el problema sin incluir contraseñas"></textarea></label>
<label>Imagen opcional · hasta 1 MB<span class="picker102"><input name="image" type="file" accept="image/png,image/jpeg,image/webp" onchange="this.parentElement.lastElementChild.textContent=this.files[0]?.name||'Sin archivo'"><b>Seleccionar imagen</b><span aria-live="polite">Sin archivo</span></span></label><button name="action" value="create">Crear ticket</button></form></dialog>
@endunless
<div class="box" style="overflow:auto"><table><thead><tr><th>Asunto</th><th>Empresa</th><th>Prioridad</th><th>Estado</th><th>Última actividad · Bogotá</th></tr></thead><tbody>
@forelse($tickets as $ticket)
@php($t=(new App\Services\Centro($ticket->brand_id))->read($ticket))
<tr><td><button class="soft detail105" aria-expanded="false" onclick="const r=document.getElementById('ticket{{$ticket->id}}');r.hidden=!r.hidden;this.setAttribute('aria-expanded',String(!r.hidden))">{{$t['subject']}} ▾</button></td><td>{{$companies[$ticket->brand_id]}}</td><td>{{$t['priority']}}</td><td>{{$t['state']}}</td><td>{{Carbon\Carbon::createFromTimestamp(collect($t['messages'])->last()['at'],'America/Bogota')->format('d/m/Y H:i')}}</td></tr>
<tr hidden id="ticket{{$ticket->id}}"><td colspan="5">
@isset($t['first'])<small>Primera respuesta en {{ceil(($t['first']-$t['opened'])/60)}} min</small>@endisset
@foreach($t['messages'] as $m)
<p><strong>{{$m['by']}}</strong> · {{Carbon\Carbon::createFromTimestamp($m['at'],'America/Bogota')->format('d/m/Y H:i')}}<br>{{$m['text']}}</p>
@if(!empty($m['attachment']))<a href="/adjunto/{{$ticket->brand_id}}/{{$m['attachment']}}">Descargar captura</a>@endif
@endforeach
<form enctype="multipart/form-data" method="post" action="/ayuda/{{$ticket->brand_id}}">@csrf<input type="hidden" name="ticket" value="{{$ticket->code}}">
@if($t['state']==='Cerrado')
<button name="action" value="reopen">Reabrir</button>
@else
<label>Imagen opcional · hasta 1 MB<span class="picker102"><input name="image" type="file" accept="image/png,image/jpeg,image/webp" onchange="this.parentElement.lastElementChild.textContent=this.files[0]?.name||'Sin archivo'"><b>Seleccionar imagen</b><span aria-live="polite">Sin archivo</span></span></label><label>Respuesta<textarea name="text" maxlength="2500" required></textarea></label>
<div><button name="action" value="reply">Responder</button> <button class="soft" name="action" value="close" formnovalidate>Cerrar ticket</button></div>
@endif
</form></td></tr>
@empty <tr><td colspan="5">Sin solicitudes para estos filtros.</td></tr> @endforelse
</tbody></table></div>
<div class="row">@if($tickets->previousPageUrl())<a href="{{$tickets->previousPageUrl()}}">Anterior</a>@endif
@if($tickets->nextPageUrl())<a href="{{$tickets->nextPageUrl()}}">Siguiente</a>@endif</div>
</div>
@endsection
