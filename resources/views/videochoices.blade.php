@php($options=json_decode($channel->options,true))
<h3>Visibilidad y consentimiento</h3>
<label>Privacidad<select name="privacy"><option value="">Elige una opción</option>@foreach($options['privacy_level_options'] as $value)<option value="{{$value}}">{{['SELF_ONLY'=>'Solo yo','PUBLIC_TO_EVERYONE'=>'Todo el mundo','MUTUAL_FOLLOW_FRIENDS'=>'Amigos mutuos','FOLLOWER_OF_CREATOR'=>'Seguidores','public'=>'Público','private'=>'Privado','unlisted'=>'Oculto'][$value]??$value}}</option>@endforeach</select></label>
@if($edit->network==='YouTube')
<label>¿El contenido está dirigido a niños?<select name="kids"><option value="">Selecciona</option><option value="no">No</option><option value="yes">Sí</option></select></label>
@else
<p>Cuenta · {{'@'.$channel->account}} · Duración máxima {{ $options['max_video_post_duration_sec']??'según perfil' }} s. Verifica tu video antes de enviarlo.</p>
@foreach(['comment'=>'Permitir comentarios','duet'=>'Permitir Dúo','stitch'=>'Permitir Pegar'] as $choice=>$text)
<label><input type="checkbox" value="1" name="{{$choice}}" @disabled(!empty($options[$choice.'_disabled']))> {{$text}}</label><br>
@endforeach
<p>Divulgación comercial</p><label><input type="checkbox" value="1" name="own"> Promociono mi marca</label><br><label><input type="checkbox" value="1" name="partner"> Promociono una marca de terceros</label>
<p>Al publicar aceptas la <a target="_blank" rel="noopener" href="https://www.tiktok.com/legal/page/global/music-usage-confirmation/en">confirmación de uso de música</a> y, si aplica, la <a target="_blank" rel="noopener" href="https://www.tiktok.com/legal/page/global/bc-policy/en">política de contenido de marca</a>.</p>
@endif
<label><input type="checkbox" name="synthetic" value="1"> Contenido sintético o generado con IA</label>
<p><label><input type="checkbox" name="consent" value="1"> Revisé el video, el texto guardado, el destino y la privacidad. Autorizo enviar este video a {{$edit->network}}.</label></p>
