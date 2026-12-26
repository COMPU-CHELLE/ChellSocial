<?php
namespace Tests\Feature;

use App\Models\User;
use App\Http\Controllers\PlannerController;
use App\Services\Workspace27;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Suite27Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp():void
    {
        parent::setUp();
        $owner=User::factory()->create();
        PlannerController::newBrand($owner->id,'Uno');
        PlannerController::newBrand($owner->id,'Dos');
        $this->actingAs($owner);
        config(['studio.superuser'=>$owner->id]);
    }

    public function test_editor_restrictions()
    {
        $u=User::factory()->create();
        DB::table('brand_members')->insert(['user_id'=>$u->id,'brand_id'=>1,'role'=>'Editor']);
        $this->get('/empresa/1')->assertOk()->assertSee('Restricciones del editor');
        $v=['member'=>$u->id,'off'=>array_keys(Workspace27::MODULES)];
        $this->post('/empresa/2/preferencias/permissions',$v)->assertNotFound();
        $this->post('/empresa/1/preferencias/permissions',$v)->assertRedirect();
        $this->actingAs($u);
        $this->post('/empresa/1/preferencias/permissions',$v)->assertForbidden();
        foreach(['pro/crm','pro/move','pro/copy','pro/excel','upload','preferencias/folder','centro/bandeja'] as $uri)
            $this->post('/empresa/1/'.$uri,['action'=>'manual'])->assertForbidden();
        $this->get('/empresa/1?page=admin')->assertForbidden();
        $this->post('/empresa/2/preferencias/alerts')->assertNotFound();
    }

    public function test_folder_and_alerts()
    {
        $id=DB::table('brand_files')->insertGetId(['brand_id'=>1,'path'=>'brands/1/abc.jpg','name'=>'Imagen especial','video'=>false]);
        $v=['file_id'=>$id,'folder'=>'Diciembre'];
        $this->post('/empresa/2/preferencias/folder',$v)->assertNotFound();
        $this->post('/empresa/1/preferencias/folder',$v)->assertRedirect();
        $this->get('/empresa/1?page=archivos&folder=Diciembre')->assertOk()->assertSee('Imagen especial');
        $this->get('/empresa/1?page=archivos&folder=Otra')->assertOk()->assertDontSee('Imagen especial');
        $this->post('/empresa/1/preferencias/alerts',['off'=>['messages']])->assertRedirect();
        $c=new Workspace27(1);
        $this->assertSame(['messages'],$c->personal('mute27'));
        $this->assertSame([],(new Workspace27(2))->personal('mute27'));
        for($i=0;$i<2;$i++)$c->record(['issues'=>[['network'=>'YouTube','url'=>'/a','when'=>'11:00']]]);
        $this->assertCount(1,$c->personal('log27'));
        $this->get('/empresa/1?page=perfil')->assertOk()->assertSee('Historial personal');
    }

    public function test_panels()
    {
        $c=new Workspace27(1);
        $c->put('audience',$c->today()->toDateString().'|Instagram',17);
        $this->get('/empresa/1')->assertOk()->assertSee('Instagram · 17')->assertSee('ChellSocial 1.02');
        $this->get('/empresa/1?new=1')->assertOk()->assertSee('previewNetworks27');
        $this->get('/empresa/1?page=admin')->assertOk()->assertSee('Resumen global');
        $this->get('/empresa/1/pro/crm')->assertOk()->assertSee('Venta adicional estimada');
        $this->get('/empresa/1/centro/bandeja?focus=waiting')->assertOk()->assertSee('sin respuesta');
    }
}
