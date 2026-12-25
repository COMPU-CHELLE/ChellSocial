<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\BrandClock;
use App\Services\PanelRelease;
use App\Services\Platform;
use App\Services\Pro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Suite23Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Demo');
    }

    public function test_trash()
    {
        $args = ['network' => 'Instagram', 'slot' => '2027-01-05T09:00', 'state' => 'Planificada', 'body' => 'Mensaje original'];
        $this->post('/empresa/1/guardar', $args)->assertSessionHasNoErrors();
        $this->post('/empresa/1/retirar/1')->assertRedirect();
        $key = (new Pro(1))->rows('trash')->keys()->first();
        $this->get('/empresa/1?page=agenda')->assertOk()->assertSee('Restaurar borrador');
        $this->post('/empresa/1/guardar', $args)->assertSessionHasNoErrors();
        $url = '/empresa/1/papelera/'.$key;
        $this->post($url, ['op' => 'restore', 'slot' => $args['slot']])->assertSessionHasErrors('slot');
        $this->post($url, ['op' => 'restore', 'slot' => '2027-01-06T09:00'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('social_posts', ['state' => 'Borrador', 'body' => 'Mensaje original', 'delivery' => null, 'remote_id' => null]);
        $this->assertTrue((new Pro(1))->rows('trash')->isEmpty());
        $this->post($url, ['op' => 'purge'])->assertNotFound();
    }

    public function test_plan()
    {
        $this->post('/plataforma/release')->assertForbidden();
        config(['studio.superuser' => auth()->id()]);
        Platform::put('access', ['days' => 14]);
        $this->post('/empresa/1/plan', ['plan' => 'Prueba', 'suspended' => 0])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('brands', ['id' => 1, 'plan' => 'Prueba', 'paid_until' => now(BrandClock::zone(1))->addDays(14)->toDateString()]);
        $this->get('/empresa/1?page=admin&tier=Prueba')->assertOk()->assertSee('Centro de actualizaciones');
        $this->get('/empresa/1?page=archivos&mediaKind=video')->assertOk()->assertSee('Biblioteca privada');
        $this->get('/empresa/1')->assertOk()->assertSee('Comparación por red');
    }

    public function test_package()
    {
        config(['studio.superuser' => auth()->id()]);
        $dir = base_path('ChellSiguiente');
        if (file_exists($dir)) {
            $this->markTestSkipped('Directorio reservado ocupado');
        }
        mkdir($dir.'/archivos/app', 0755, true);
        try {
            file_put_contents($dir.'/manifest.json', json_encode(['app/demo.php' => [null, hash('sha256', 'demo')]]));
            file_put_contents($dir.'/archivos/app/demo.php', 'demo');
            file_put_contents($dir.'/instalar.php', '<?php exit(0);');
            $args = ['confirm' => 1, 'fingerprint' => PanelRelease::inspect()['fingerprint'], 'password' => 'password'];
            $this->post('/plataforma/release', $args)->assertSessionHasNoErrors();
            $this->assertSame('Pendiente', Platform::get('release.status')['state']);
            PanelRelease::run();
            $this->assertSame('Instalada', Platform::get('release.status')['state']);
            file_put_contents($dir.'/archivos/app/demo.php', 'changed');
            $this->assertNull(PanelRelease::inspect());
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
