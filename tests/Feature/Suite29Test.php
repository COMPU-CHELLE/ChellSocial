<?php
namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\{Platform,Workspace27,Recovery29};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Suite29Test extends TestCase
{
    use RefreshDatabase;
    protected function setUp():void
    {
        parent::setUp();
        $u=User::factory()->create(['password'=>'testing-support-pass']);
        $this->actingAs($u);
        config(['studio.superuser'=>$u->id]);
        PlannerController::newBrand($u->id,'Demo');
    }

    public function test_renewal_and_transfer()
    {
        $this->get('/soporte')->assertOk()->assertSee('Renovaciones por atender');
        $this->get('/soporte?company=1')->assertOk()->assertSee('Separar cuentas');
        DB::table('brands')->where('id',1)->update(['paid_until'=>'2096-01-31','suspended'=>true]);
        $v=['brand'=>1,'confirm'=>1,'months'=>1,'plan'=>'Profesional','previous'=>'2096-01-31'];
        $this->post('/soporte/operaciones/renew',$v)->assertSessionHas('notice');
        $this->assertDatabaseHas('brands',['id'=>1,'paid_until'=>'2096-02-29','suspended'=>true]);
        $this->post('/soporte/operaciones/renew',$v)->assertSessionHasErrors('renew');
        $t=['brand'=>1,'owner'=>'Nueva Admin','email'=>'owner29@example.org','password'=>'testing-owner-pass','password_confirmation'=>'testing-owner-pass','confirm'=>1];
        $this->post('/soporte/operaciones/transfer',$t)->assertSessionHasErrors('current_password');
        $this->post('/soporte/operaciones/transfer',$t+['current_password'=>'testing-support-pass'])->assertSessionHas('notice');
        $this->assertDatabaseMissing('brand_members',['user_id'=>auth()->id()]);
        $this->get('/empresa/1')->assertNotFound();
        $this->get('/soporte?page=activity')->assertOk()->assertSee('transfer')->assertDontSee('testing-owner-pass');
        $this->actingAs(User::where('email',$t['email'])->firstOrFail())->get('/empresa/1')->assertOk();
        $this->get('/soporte')->assertForbidden();
        $this->post('/soporte/operaciones/restore')->assertForbidden();
        $this->post('/soporte/operaciones/renew',$v)->assertForbidden();
    }

    public function test_restrictions()
    {
        $u=User::factory()->create();
        Platform::member(1,$u->id,'Editor');
        $this->post('/empresa/1/preferencias/permissions',['member'=>$u->id,'off'=>array_keys(Workspace27::MODULES)])->assertSessionHasNoErrors();
        $this->post('/empresa/1/visibilidad',['member'=>$u->id,'hide'=>['onlycrm']])->assertSessionHasNoErrors();
        $this->assertSame(['clients'],(new Workspace27(1))->personal('hide28',$u->id));
        $this->actingAs($u);
        $this->get('/empresa/1/pro/crm')->assertForbidden();
        $this->get('/empresa/1/centro/bandeja')->assertOk();
        $this->get('/empresa/1/centro/informes?format=xlsx&action=reply')->assertForbidden();
        foreach(['guardar','retirar/1','envio/1','pro/ideas','centro/bandeja','generate','papelera/00000000-0000-4000-8000-000000000001'] as $url)
            $this->post('/empresa/1/'.$url,['action'=>'reply'])->assertForbidden();
        $this->get('/empresa/1/centro/informes?format=xlsx')->assertForbidden();
        $this->get('/empresa/1/informe')->assertForbidden();
    }

    public function test_no_restore_without_backup()
    {
        $this->assertSame([],Recovery29::available());
        $this->post('/soporte/operaciones/restore',['password'=>'testing-support-pass','target'=>'2.8','confirmed'=>1])->assertSessionHasErrors('restore');
        $this->assertSame([],Platform::get('release.status'));
    }
}
