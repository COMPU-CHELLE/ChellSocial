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
        $path = $dir.'/ChellSocial-2.9.zip';
        $zip = new \ZipArchive;
        try {
            $this->assertTrue($zip->open($path, \ZipArchive::CREATE | \ZipArchive::EXCL));
            $zip->addFromString('ChellSiguiente/manifest.json', json_encode(['app/demo.php' => [null, hash('sha256', 'demo')]]));
            $zip->addFromString('ChellSiguiente/archivos/app/demo.php', 'demo');
            $zip->addFromString('ChellSiguiente/instalar.php', "<?php\n// ChellRelease ".json_encode(['version' => '2.9', 'from' => '2.8', 'notes' => ['Prueba local']])."\nexit(0);");
            $zip->close();
            $page = $this->get('/empresa/1?page=admin')->assertOk()->assertSee('ChellSocial-2.9.zip')->assertSee('Prueba local');
            preg_match('/name="ticket" value="([a-f0-9]{64})"/', $page->getContent(), $matches);
            $this->post('/plataforma/release', ['confirm' => 1, 'password' => 'password', 'ticket' => $matches[1]])->assertSessionHasNoErrors();
            PanelRelease::run();
            $this->assertSame('Instalada', Platform::get('release.status')['state']);
            $this->assertFileExists($path);
            $zip->open($path);
            $zip->addFromString('ChellSiguiente/../fuera.php', 'forbidden');
            $zip->close();
            $this->assertNull(ReleaseLibrary::candidate($notice));
            $this->assertNotEmpty($notice);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->get('/empresa/1?page=admin')->assertSee('2.9')->assertSee('Prueba local');
    }
}
