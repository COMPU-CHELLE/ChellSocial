<?php
namespace App\Services;

final class Notice31
{
    public static function unread(int $brand,array $notice):bool
    {
        return $notice&&((new Workspace27($brand))->personal('version31')['id']??'')!==$notice['id'];
    }

    public static function current():array
    {
        $job=Platform::get('release.status');
        if(empty($job['version'])||!empty($job['rollback']))return [];
        $state=$job['state']??'';
        $title=match($state){
            'Pendiente'=>!empty($job['scheduled'])?'Actualización programada':'',
            'Instalando'=>'Actualización en curso',
            'Instalada'=>$job['version']===ReleaseLibrary::VERSION?'Tu aplicación se ha actualizado':'',
            'Cancelada'=>'Actualización cancelada',
            default=>str_starts_with($state,'Revisar')?'Actualización pendiente de revisión':''
        };
        if(!$title)return [];
        $date=$state==='Pendiente'?$job['scheduled']:$job['at'];
        return ['id'=>hash('sha256',implode('|',[$job['version'],$state,$date,$job['requested']??''])),'title'=>$title,'version'=>$job['version'],'state'=>$state,'date'=>date_create('@'.$date)->setTimezone(new \DateTimeZone('America/Bogota'))->format('d/m/Y H:i'),'details'=>array_values(array_filter($job['notes']??[],fn($s)=>is_string($s)&&!str_starts_with($s,'Git · ')))];
    }
}
