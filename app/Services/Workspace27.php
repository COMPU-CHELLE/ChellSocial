<?php
namespace App\Services;

class Workspace27 extends Centro
{
    const MODULES = ['compose'=>'Crear y editar publicaciones','delete'=>'Retirar publicaciones y usar papelera','send'=>'Autorizar entregas y lotes','reply'=>'Enviar respuestas','export'=>'Descargar informes','ai'=>'Generar contenido y sugerencias','crm'=>'Editar fichas CRM','bandeja'=>'Gestionar conversaciones','media'=>'Gestionar biblioteca','agenda'=>'Mover, duplicar e importar en calendario'];
    const ALERTS = ['messages'=>'Mensajes','drafts'=>'Borradores','issues'=>'Incidencias','reminders'=>'Recordatorios'];

    public function personal($kind, $uid=null)
    {
        $row=$this->query($kind)->where('code',(string)($uid??auth()->id()))->first();
        return $row ? $this->read($row) : [];
    }

    public static function check($brand,$module,$role)
    {
        if($role!=='Admin') abort_if(in_array($module,(new self($brand))->personal('deny27'),true),403,'Acción restringida por tu administrador.');
    }

    public function record($groups)
    {
        $history=$this->personal('log27');
        $new=[];
        foreach($groups as $key=>$items) foreach($items as $item){
            $id=hash('sha256',json_encode([$key,$item['url']??'',$item['time']??$item['when']??'',$item['type']??'']));
            if(!isset($history[$id]))$new[$id]=[$key,$item['network']??'',now(BrandClock::zone($this->brand))->format('d/m/Y H:i'),$item['type']??''];
        }
        if($new)$this->put('log27',(string)auth()->id(),array_slice($new+$history,0,50,true));
    }
}
