<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Suite25Test extends TestCase
{
    use RefreshDatabase;

    public function test_tracking()
    {
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Demo');
        $url = '/empresa/1?page=admin';
        $head = ['X-Chell-Panel' => 'release'];
        $this->get($url, $head)->assertForbidden();
        config(['studio.superuser' => $u->id]);
        $job = ['actor' => $u->id, 'at' => time(), 'fingerprint' => str_repeat('f', 64), 'state' => 'Instalando', 'count' => 8, 'version' => '2.6', 'notes' => ['Vista de prueba']];
        Platform::put('release.status', $job);
        Platform::put('release.history', [$job]);
        $this->get($url, $head)->assertOk()->assertSee('Vista de prueba')->assertSee('Instalando actualización')->assertDontSee('ffffffffffff')->assertSee('<progress', false)->assertDontSee('Contraseña de superadministrador');
        $job['started'] = time() - 420;
        Platform::put('release.status', $job);
        $this->get($url, $head)->assertOk()->assertSee('tarda más')->assertDontSee('<progress', false);
    }
}
