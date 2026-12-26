<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\Platform;
use App\Http\Controllers\PlannerController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Support28Test extends TestCase
{
    use RefreshDatabase;
    public function test_support_and_scope()
    {
        $support=User::factory()->create();
        config(['studio.superuser'=>$support->id]);
        $this->actingAs($support)->get('/dashboard')->assertRedirect('/soporte');
        foreach(['overview','companies','crm','admin'] as $page)$this->get('/soporte?page='.$page)->assertOk();
        $v=['company'=>'Demo Co','email'=>'demo@example.org','plan'=>'Empresa'];
        $this->post('/soporte/crm',$v+['stage'=>'Nuevo','amount'=>900])->assertSessionHasNoErrors();
        $this->get('/soporte?page=crm')->assertSee('Demo Co');
        $this->post('/soporte/company',$v+['owner'=>'Owner','password'=>'example-long-pass','password_confirmation'=>'example-long-pass'])->assertRedirect('/soporte?company=1');
        $this->get('/soporte?company=1')->assertOk()->assertSee('Demo Co');
        $this->get('/soporte?page=admin&company=1')->assertOk();
        $admin=User::where('email',$v['email'])->firstOrFail();
        PlannerController::newBrand($admin->id,'Second');
        $this->actingAs($admin)->get('/empresa/1')->assertOk()->assertDontSee('aria-label="Empresa"',false);
        $this->get('/empresa/2')->assertNotFound();
        $this->get('/soporte')->assertForbidden();
        $this->post('/empresa',['company'=>'Otro'])->assertForbidden();
        $user=User::factory()->create();
        Platform::member(1,$user->id,'Editor');
        $this->post('/empresa/1/visibilidad',['member'=>$user->id,'hide'=>['clients','media']])->assertRedirect();
        $this->actingAs($user)->get('/empresa/1')->assertRedirect('/empresa/1?page=perfil');
        $this->get('/empresa/1?page=perfil')->assertOk()->assertDontSee('title="Bandeja"',false);
        foreach(['?page=archivos','/pro/crm','/centro/bandeja','/file/1','/avisos'] as $path)$this->get('/empresa/1'.$path)->assertForbidden();
        $this->get('/empresa/1?new=1')->assertOk();
        $this->post('/empresa/1/guardar',['source'=>'f1'])->assertForbidden();
        $this->post('/soporte/upload')->assertForbidden();
    }
}
