<?php
namespace Tests\Feature;
use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\Pro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CrmDisplayTest extends TestCase {
 use RefreshDatabase;
 public function test_crm_states(){
  $u=User::factory()->create();$this->actingAs($u);PlannerController::newBrand($u->id,'Demo');
  $url='/empresa/1/pro/crm';
  $check=fn($q)=>$this->get($url.$q)->assertOk()->assertDontSee('@if')->assertDontSee('@endforelse')->assertDontSee('@empty');
  $check('')->assertSee('Para iniciar una oportunidad')->assertDontSee('Sin resultados');
  $check('?stage=Ganado')->assertSee('Quitar filtros')->assertDontSee('Para iniciar una oportunidad');
  (new Pro(1))->put('lead','abc',['name'=>'Cliente ejemplo','net'=>'Instagram','stage'=>'Nuevo']);
  foreach(['','?stage=Nuevo','?search=ejemplo'] as $q)$check($q)->assertSee('Cliente ejemplo')->assertDontSee('Sin resultados');
  $check('?search=nadie')->assertSee('Sin resultados')->assertDontSee('Cliente ejemplo');
 }
}
