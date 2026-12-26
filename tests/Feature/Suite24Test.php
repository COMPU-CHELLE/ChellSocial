<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\BrandClock;
use App\Services\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Suite24Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Demo');
    }

    public function test_overview()
    {
        $day = now(BrandClock::zone(1))->startOfDay();
        for ($i = 0; $i < 110; $i++) {
            DB::table('social_posts')->insert(['brand_id' => 1, 'network' => 'Instagram', 'slot' => $day->copy()->addMinutes($i), 'state' => 'Planificada', 'body' => "Texto $i", 'delivery' => $i === 0 ? null : ($i === 1 ? 'Fallida' : 'Publicada')]);
        }
        $url = '/empresa/1?page=envios&range=hoy';
        $this->get($url)->assertOk()->assertSee('110 resultados')->assertSee('Página 1 de 8');
        $this->get($url.'&bucket=review')->assertSee('1 resultados')->assertSee('Fallida');
        $this->get($url.'&bucket=local')->assertSee('Texto 0')->assertDontSee('Texto 2');
        $this->get($url.'&bucket=sent')->assertSee('108 resultados');
        $this->get($url.'&network=Facebook')->assertSee('0 resultados');
    }

    public function test_cancel()
    {
        $url = '/plataforma/cancelrelease';
        $this->post($url)->assertForbidden();
        config(['studio.superuser' => auth()->id()]);
        Platform::put('release.status', ['state' => 'Pendiente', 'at' => time(), 'actor' => auth()->id(), 'fingerprint' => 'test', 'count' => 1]);
        $this->post($url)->assertSessionHasNoErrors();
        $this->assertSame('Cancelada', Platform::get('release.status')['state']);
        $this->get('/empresa/1?page=admin')->assertOk()->assertSee('Cancelada');
        $this->post($url)->assertSessionHasErrors('update');
    }
}
