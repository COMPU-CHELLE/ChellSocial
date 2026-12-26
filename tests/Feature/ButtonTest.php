<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_visibility()
    {
        $u = User::factory()->create();
        $this->actingAs($u);
        config(['studio.superuser' => $u->id]);
        PlannerController::newBrand($u->id, 'X');
        foreach (['inicio', 'agenda', 'campana', 'archivos'] as $p) {
            $this->get('/empresa/1?page='.$p)->assertOk()->assertSee('＋ Nueva publicación');
        }
        foreach (['datos', 'admin', 'marca', 'perfil', 'redes', 'envios', 'ia', 'planes'] as $p) {
            $this->get('/empresa/1?page='.$p)->assertOk()->assertDontSee('＋ Nueva publicación');
        }
        foreach ([['suspended' => true], ['suspended' => false, 'paid_until' => '2020-01-01']] as $v) {
            DB::table('brands')->update($v);
            $this->get('/empresa/1?page=agenda')->assertOk()->assertDontSee('＋ Nueva publicación')->assertDontSee('class="plus"', false);
        }
        DB::table('brands')->update(['paid_until' => null]);
        DB::table('brand_members')->update(['role' => 'Lectura']);
        $this->get('/empresa/1?page=inicio')->assertOk()->assertDontSee('＋ Nueva publicación');
    }
}
