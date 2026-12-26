<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\Platform;
class Archive33Test extends \Tests\TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;
    public function test_archive(){
        $u=User::factory()->create(['password'=>'test-password']);
        $this->actingAs($u);
        config(['studio.superuser'=>999]);
        $url='/soporte/archivo';
        $this->get($url)->assertForbidden();
        config(['studio.superuser'=>$u->id]);
        $tmp=sys_get_temp_dir().'/cs'.bin2hex(random_bytes(8));
        if(glob(base_path("actualizaciones/ChellSocial-*.zip*"))) $this->markTestSkipped("Usar entorno aislado");
        $old=storage_path();
        app()->useStoragePath($tmp);
        try{
            Platform::put('release.status',['state'=>'Instalada','version'=>'4.5','from'=>'3.2']);
            $b='chellsuite31-respaldo-v1';
            mkdir($tmp.'/app/'.$b,0700,true);
            mkdir($tmp.'/app/chellsuite3.2-respaldo-v1');
            $text=str_repeat('abc',4000);
            file_put_contents($tmp.'/app/'.$b.'/sample.php',$text);
            $this->get($url)->assertOk()->assertSee('Por agrupar');
            $this->post($url,['password'=>'test-password','operation'=>'group'])->assertSessionHasNoErrors();
            $dir=$tmp.'/app/private/actualizaciones/3.1/'.$b;
            $this->assertDirectoryExists($dir);
            $this->assertDirectoryExists($tmp.'/app/chellsuite3.2-respaldo-v1');
            $this->get($url)->assertOk()->assertSee('Comprimir respaldo');
            $this->post($url,['password'=>'test-password','operation'=>'compress','version'=>'3.1','confirm'=>1])->assertSessionHasNoErrors();
            $this->assertDirectoryDoesNotExist($dir);
            $z=new \ZipArchive; $z->open($dir.'.zip');
            $this->assertSame($text,$z->getFromName('sample.php'));$z->close();
        }finally{app()->useStoragePath($old);\Illuminate\Support\Facades\File::deleteDirectory($tmp);}
    }
}
