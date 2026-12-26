<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class Auto103
{
    public static function run(): void
    {
        Cache::lock('release.guard', 3600)->get(function () {
            $keep=(int)(Platform::get('auto103')['keep']??0);
            if ($keep<3 || $keep>30 || in_array(Platform::get('release.status')['state']??'', ['Pendiente','Instalando'],true)) return;
            $history=Platform::get('automatic103');
            $id=Snapshot30::create();
            array_unshift($history,$id);
            Platform::put('automatic103',$history);
            foreach(array_slice($history,$keep) as $old){
                if(!preg_match('/^\d{8}-\d{6}-[0-9a-f]{12}$/D',$old))continue;
                $path=Snapshot30::folder().'/'.$old.'.chell';
                if(!is_link($path) && is_file($path))unlink($path);
            }
            Platform::put('automatic103',array_slice($history,0,$keep));
        });
    }
}
