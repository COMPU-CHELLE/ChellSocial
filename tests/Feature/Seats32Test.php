<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\Platform;
use App\Http\Controllers\PlannerController;
class Seats32Test extends \Tests\TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;
    public function test_support_seats(){
        $s=User::factory()->create();
        config(['studio.superuser'=>$s->id]);
        $a=User::factory()->create();
        foreach(['First','Second'] as $name)PlannerController::newBrand($a->id,$name);
        $plan=\Illuminate\Support\Facades\DB::table('brands')->value('plan');
        Platform::put('plan.'.$plan,['seats'=>2]);
        $v=['brand'=>1,'name'=>'Person','email'=>'person@example.org','role'=>'Editor','password'=>'user-password-32','password_confirmation'=>'user-password-32'];
        $this->actingAs($a)->post('/soporte/user',$v)->assertForbidden();
        $this->actingAs($s)->get('/soporte?page=users&company=1')->assertOk()->assertSee('Crear usuario')->assertSee('1 / 2');
        $this->post('/soporte/user',$v)->assertSessionHas('notice');
        $this->get('/soporte?page=users&company=1')->assertSee('Sin cupos disponibles')->assertSee('person@example.org');
        $this->post('/soporte/user',['email'=>'extra@example.org']+$v)->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users',['email'=>'extra@example.org']);
        $this->post('/plataforma/member',['brand'=>2]+$v)->assertSessionHasNoErrors();
        $uid=User::where('email',$v['email'])->firstOrFail()->id;
        $this->assertDatabaseHas('brand_members',['brand_id'=>2,'user_id'=>$uid]);
        $this->post('/plataforma/member',['role'=>'Lectura']+$v)->assertSessionHasNoErrors();
        $this->post('/plataforma/member',['role'=>'Retirar']+$v)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('brand_members',['brand_id'=>1,'user_id'=>$uid]);
        $this->assertDatabaseHas('brand_members',['brand_id'=>2,'user_id'=>$uid]);
    }
}
