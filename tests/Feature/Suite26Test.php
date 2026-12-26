<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\PanelRelease;
use App\Services\Platform;
use App\Services\ReleaseLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Suite26Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Demo');
        config(['studio.superuser' => $u->id]);
    }

    public function test_history()
    {
        $legacy = ['state' => 'Instalada', 'actor' => auth()->id(), 'at' => time() - 100, 'fingerprint' => '5878c5b86b470d0114f6c70ef99f538f1ee4e13f8035a0987b4d026c5e67a91c', 'count' => 10];
        Platform::put('release.history', [$legacy]);
        $last = [];
        for ($i = 0; $i < 14; $i++) {
            $next = ['version' => '3.'.$i, 'at' => time() + $i] + $legacy;
            ReleaseLibrary::remember($last, $next);
            $last = $next;
        }
        $this->assertSame(15, ReleaseLibrary::history()['count']);
        $this->get('/empresa/1?page=admin')->assertOk()->assertSee('Historial de actualizaciones · 15')->assertSee('Página 1 de 2')->assertSee('3.13');
        $this->get('/empresa/1?page=admin&historial=2')->assertSee('<b>2.4</b>', false)->assertDontSee($legacy['fingerprint']);
    }

    public function test_zip()
    {
        $dir = ReleaseLibrary::folder();
        if (is_link($dir) || glob($dir.'/*.zip')) {
            $this->markTestSkipped('Carpeta no vacía');
        }
        if (! is_dir($dir)) {
            mkdir($dir, 0700);
        }
        $path=$dir.'/ChellSocial-4.6.zip';
        $private=storage_path('app/private');
        $keyPath=$private.'/releases-public.pem';
        if(file_exists($keyPath)||is_link($keyPath)||file_exists($path.'.sig'))$this->markTestSkipped('Requiere una copia sin claves de despliegue.');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($private);
        $key=openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
        $fp=fopen($keyPath,'xb');
        fwrite($fp,openssl_pkey_get_details($key)['key']);fclose($fp);
        $zip=new \ZipArchive;
        try {
            $this->assertTrue($zip->open($path, \ZipArchive::CREATE | \ZipArchive::EXCL));
            $zip->addFromString('ChellSiguiente/manifest.json', json_encode(['app/demo.php' => [null, hash('sha256', 'demo')]]));
            $zip->addFromString('ChellSiguiente/archivos/app/demo.php', 'demo');
            $zip->addFromString('ChellSiguiente/instalar.php', "<?php\n// ChellRelease ".json_encode(['version' => '4.6', 'from' => '4.5', 'notes' => ['Prueba local']])."\nexit(0);");
            $zip->close();
            $this->assertNull(ReleaseLibrary::candidate($notice));
            openssl_sign(file_get_contents($path),$sig,$key,OPENSSL_ALGO_SHA256);
            file_put_contents($path.'.sig',$sig);
            $page=$this->get('/empresa/1?page=admin')->assertOk()->assertSee('ChellSocial-4.6.zip')->assertSee('Prueba local');
            preg_match('/name="ticket" value="([a-f0-9]{64})"/',$page->getContent(),$matches);
            $args=['confirm'=>1,'password'=>'password','ticket'=>$matches[1]];
            $this->post('/plataforma/release',$args)->assertSessionHasErrors('scheduled');
            $args['scheduled']=now('America/Bogota')->addHour()->format('Y-m-d\TH:i');
            $this->post('/plataforma/release',$args)->assertSessionHasNoErrors();
            PanelRelease::run();
            $this->assertSame('Pendiente',Platform::get('release.status')['state']);
            $this->get('/empresa/1')->assertOk()->assertSee('Actualización programada')->assertSee('Prueba local');
            $this->post('/plataforma/cancelrelease')->assertSessionHasNoErrors();
            $this->get('/empresa/1')->assertSee('Actualización cancelada');
            $this->post('/plataforma/release',$args)->assertSessionHasNoErrors();
            $job=Platform::get('release.status');$job['scheduled']=time()-1;Platform::put('release.status',$job);
            file_put_contents($path,'alterado',FILE_APPEND);
            PanelRelease::run();
            $this->assertStringStartsWith('Revisar',Platform::get('release.status')['state']);
            $this->assertFileDoesNotExist($path);
            $this->assertNotEmpty(Platform::get('security31'));
        }finally{
            foreach([$path,$path.'.sig',$keyPath] as $file)if(is_file($file))unlink($file);
            foreach(Platform::get('security31') as $ev)if($ev['held'])@unlink($private.'/quarantine/'.$ev['id'].'.blocked');
        }
    }
}
