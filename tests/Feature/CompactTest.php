<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\ChellSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CompactTest extends TestCase
{
    use RefreshDatabase;

    public function test_diagnostics()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        PlannerController::newBrand($user->id, 'Demo');
        config(['studio.stats' => false]);
        DB::table('channels')->insert(['brand_id' => 1, 'network' => 'YouTube', 'account' => 'abc', 'label' => 'test', 'expires' => time() + 3000, 'secret' => Crypt::encryptString('fake'), 'renewal' => Crypt::encryptString('renew')]);
        DB::table('social_posts')->insert(['brand_id' => 1, 'slot' => now(), 'state' => 'Planificada', 'network' => 'YouTube', 'destination' => 'abc', 'delivery' => 'Publicada', 'body' => 'Prueba', 'remote_id' => 'xyz']);
        Http::preventStrayRequests();
        Http::fake(['*/commentThreads*' => Http::response(['error' => ['errors' => [['reason' => 'commentsDisabled']]]], 403)]);
        ChellSync::brand(1, microtime(true));
        $this->get('/empresa/1/pro/salud')->assertOk()->assertSee('Comentarios desactivados')->assertSee('Renovación automática al usar');
        $this->get('/empresa/1/avisos')->assertOk()->assertDontSee('Revisar token');
        DB::table('channels')->update(['renewal' => null]);
        $this->get('/empresa/1/avisos')->assertSee('Revisar token');
    }
}
