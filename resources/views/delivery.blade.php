@php
$isLinked=$edit->network==='LinkedIn';
$ln=$isLinked?(new App\Services\LinkedChannel($b->id))->active():null;
$isVideo=in_array($edit->network,App\Services\VideoService::NETWORKS);
$channel=$channels->get($edit->network);
$live=$isVideo?App\Services\VideoService::enabled($edit->network):config('delivery.live');
$dest=$isVideo?$channel?->account:App\Services\MetaPublisher::target($edit,$connection);
if($isLinked)$dest=$ln['account']??null;
@endphp
<section class="delivery">
<h2>Entrega a {{$edit->network}}</h2>
@if($edit->delivery)
<em>{{$edit->delivery}}</em><p>{{$edit->result}}</p>
@if($edit->remote_id)<p>ID remoto · {{$edit->remote_id}}</p>@endif
@else
<p>Destino · {{$dest?($isVideo?$channel->label:($isLinked?$ln['label']:$connection->name)).' / '.$dest:'Sin vincular'}}. Las simulaciones son locales y no validan permisos ni conectividad. Solo se envía la versión guardada. Guarda los cambios antes de autorizar.</p>
@endif
@if($b->role==='Admin')
<form method="post" action="{{$base}}/envio/{{$edit->id}}">@csrf
<input type="hidden" name="revision" value="{{App\Services\MetaPublisher::revision($edit)}}">
<input type="hidden" name="nonce" value="{{$edit->nonce}}">
<input type="hidden" name="destination" value="{{$dest}}">
@if(!$edit->delivery)
<button class="soft" name="action" value="now">Simular ahora</button><button class="soft" name="action" value="simulate">Simular en la fecha guardada</button>
@if($live&&$dest&&$edit->state==='Planificada')
@if($isLinked)<label><input type="checkbox" name="linkedin" value="1"> Confirmo el destino y autorizo la publicación pública en LinkedIn.</label>@endif
@if($isVideo) @include('videochoices') @endif
<button name="action" value="live" onclick="return confirm('¿Autorizar el envío real de la versión guardada a {{$edit->network}} el {{$edit->slot}} ({{$today->timezoneName}})?')">Autorizar envío real</button>
@else<p>Para un envío real debes vincular la cuenta, activar el modo real y guardar como Planificada.</p>@endif
@elseif(in_array($edit->delivery,['En cola','Simular','Esperando','Revisar','Simulada']))
@if($edit->delivery==='Revisar')<label><input type="checkbox" name="checked_network" value="1"> Verifiqué en la red que no se publicó y que no sigue procesándose.</label>@endif
<button class="soft" name="action" value="release"  onclick="return confirm('¿Volver al calendario local? Comprueba antes si se publicó en la red. No se eliminará contenido externo.')">Cancelar o volver al calendario local</button>
@endif
</form>
@endif
</section>
