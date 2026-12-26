<?php
namespace Tests\Feature;
use App\Models\User;
use App\Http\Controllers\PlannerController;
use App\Services\{Centro,Launch,Platform};
use Illuminate\Support\Facades\DB;
class LaunchTest extends \Tests\TestCase{
    use \Illuminate\Foundation\Testing\RefreshDatabase;
    public function test_restrictions_and_archive(){
        $a=User::factory()->create();PlannerController::newBrand($a->id,"Equipo");
        Platform::put("plan.".DB::table("brands")->value("plan"),["off"=>["crm"]]);
        $this->actingAs($a)->get("/empresa/1/pro/crm")->assertForbidden();
        $this->get("/soporte/archivo")->assertForbidden();
        config(["studio.superuser"=>$a->id]);
        $this->post("/soporte/archivo",["operation"=>"policy","password"=>"password","keep"=>4])->assertSessionHasNoErrors();
        $this->assertSame(4,Platform::get("archive100")["keep"]);
    }
    public function test_manual_payments(){
        $s=User::factory()->create(); $a=User::factory()->create();
        config(['studio.superuser'=>$s->id]);
        PlannerController::newBrand($a->id,'First');
        $url='/soporte/pagos/registrar';
        $v=['brand'=>1,'amount'=>120000,'method'=>'Transferencia','ref'=>'ABC19','day'=>'2025-01-01','until'=>'2040-01-01','confirmed'=>1,'receipt'=>(string)\Illuminate\Support\Str::uuid()];
        $this->actingAs($a)->post($url,$v)->assertForbidden();
        $this->actingAs($s)->post($url,$v)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('brands',['id'=>1,'paid_until'=>'2040-01-01']);
        $this->post($url,$v)->assertSessionHasErrors('ref');
        unset($v['until'],$v['ref']);
        $this->post($url,$v)->assertSessionHasErrors('ref');
        $this->post($url,['method'=>'Efectivo']+$v)->assertSessionHasNoErrors();
        $this->assertCount(2,(new Centro(1))->rows('payment100'));
        $this->actingAs($a)->get('/empresa/1?page=perfil')->assertOk()->assertSee('ABC19');
    }
    public function test_crm_schedule(){
        $a=User::factory()->create();$other=User::factory()->create();
        PlannerController::newBrand($a->id,'First');PlannerController::newBrand($other->id,'Second');
        $this->actingAs($a)->get('/empresa/2/pro/crm?xlsx=1')->assertNotFound();
        $this->post('/empresa/1/pro/crm',['name'=>'Luna','stage'=>'Nuevo','net'=>'Web','owner100'=>$a->id])->assertSessionHasNoErrors();
        $this->assertCount(1,(new Centro(1))->rows('crm100'));
        $this->get('/empresa/1/pro/crm?xlsx=1')->assertOk();
        $this->post('/empresa/1/pro/template100',['text'=>'Feliz día','title'=>'Saludo'])->assertSessionHasNoErrors();
        $this->get('/empresa/1?new=1')->assertOk()->assertSee('Saludo');
        $ids=[];
        foreach([1,2] as $i){
            $slot="2040-01-0$i 10:00:00";
            $id=DB::table('social_posts')->insertGetId(['brand_id'=>1,'network'=>'Facebook','body'=>'demo','state'=>'Borrador','slot'=>$slot]);
            $ids[$id]=$slot;
        }
        $this->post('/empresa/1/pro/batch100',['slots'=>array_slice($ids,0,1,true),'days'=>1])->assertSessionHasErrors('slots');
        $this->post('/empresa/1/pro/batch100',['slots'=>$ids,'days'=>1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('social_posts',['id'=>$id,'slot'=>'2040-01-03 10:00:00']);
        Platform::put('plan.'.DB::table('brands')->value('plan'),['requests'=>1]);
        $this->assertSame(1,Launch::usage(1,true)['used']);
        $this->assertSame(0,Launch::usage(2)['used']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        Launch::usage(1,true);
    }
}
