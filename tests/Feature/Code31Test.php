<?php
namespace Tests\Feature;
use App\Models\User;
use App\Http\Controllers\PlannerController;
use Illuminate\Foundation\Testing\RefreshDatabase;
class Code31Test extends \Tests\TestCase
{
    use RefreshDatabase;
    public function test_accounts_by_company(){
        $s=User::factory()->create(['password'=>'secret123456']);
        config(['studio.superuser'=>$s->id]);
        $a=User::factory()->create(['password'=>'secret123456']);
        PlannerController::newBrand($a->id,'Company A');
        $data=['email'=>'ADMIN','password'=>'secret123456'];
        $this->post('/cuenta/login',$data)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($a);
        $this->post('/salir');
        PlannerController::newBrand($a->id,'Company B');
        PlannerController::newBrand($s->id,'Private Co');
        $this->post('/cuenta/login',$data)->assertRedirect('/elegir-empresa');
        $this->assertGuest();
        $this->get('/elegir-empresa')->assertSee('Company A')->assertSee('Company B')->assertDontSee('Private Co');
        $this->post('/elegir-empresa',['company'=>3])->assertForbidden();
        $this->post('/elegir-empresa',['company'=>2])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/empresa/2');
        $this->get('/empresa/1')->assertNotFound();
        $this->get('/empresa/2')->assertOk();
        $this->post('/salir');
        $this->post('/cuenta/login',['email'=>'SOPORTE','password'=>'secret123456'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($s);
    }
    public function test_shared_code(){
        config(['studio.superuser'=>999]);
        foreach([1,2] as $i){
            $a=User::factory()->create(['password'=>'secret123456']);
            PlannerController::newBrand($a->id,'Company '.$i);
        }
        $data=['email'=>'ADMIN','password'=>'secret123456'];
        $this->post('/cuenta/login',$data)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/cuenta/login',['email'=>$a->email]+$data)->assertCookie('admin32');
        $this->post('/salir');
        $this->withCookie('admin32',(string)$a->id)->post('/cuenta/login',$data)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($a);
    }
}
