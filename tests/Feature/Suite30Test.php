<?php
namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\{Platform,Snapshot30,Workspace27};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Storage};
use Tests\TestCase;

class Suite30Test extends TestCase
{
    use RefreshDatabase;
    public function test_separate_accounts()
    {
        $owner=User::factory()->create(['password'=>'test-owner-pass']);
        $this->actingAs($owner);
        config(['studio.superuser'=>$owner->id]);
        PlannerController::newBrand($owner->id,'COMPUCHELLE');
        $this->get('/soporte')->assertOk()->assertSee('Configurar administrador de COMPUCHELLE');
        $this->get('/soporte?page=admin')->assertOk()->assertSee('Diagnóstico y mantenimiento');
        $this->get('/soporte?company=1')->assertOk()->assertSee('Correo nuevo del administrador');
        $this->post('/soporte/operaciones/transfer',['current_password'=>'test-owner-pass','brand'=>1,'confirm'=>1,'owner'=>'Admin local','email'=>'local30@example.org','password'=>'test-local-pass','password_confirmation'=>'test-local-pass'])->assertSessionHasNoErrors();
        $this->get('/soporte?company=1')->assertOk()->assertSee('local30@example.org')->assertDontSee('Separar cuentas');
        $this->get('/empresa/1')->assertNotFound();
        $this->actingAs(User::where('email','local30@example.org')->firstOrFail())->get('/empresa/1')->assertOk();
        $this->post('/empresa/1/equipo',['role'=>'Editor','email'=>$owner->email])->assertSessionHasErrors('email');
        $this->get('/soporte')->assertForbidden();
        $this->post('/soporte/mantenimiento')->assertForbidden();
    }

    public function test_media_recovery()
    {
        Storage::fake('local');
        $admin=User::factory()->create(['password'=>'testing-pass-01']);
        $this->actingAs($admin);
        PlannerController::newBrand($admin->id,'Empresa A');
        $path='brands/1/abc.jpg';
        Storage::disk('local')->put($path,'test');
        $id=DB::table('brand_files')->insertGetId(['brand_id'=>1,'path'=>$path,'name'=>'test.jpg','video'=>false]);
        $c=new Workspace27(1);
        $c->put('folder27',(string)$id,'Catálogo');
        $this->post('/empresa/1/file/'.$id)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('brand_files',0);
        $this->get('/empresa/1?page=archivos')->assertOk()->assertSee('Papelera multimedia')->assertSee('test.jpg');
        $key=$c->rows('mediaBin30')->keys()->first();
        $this->post('/empresa/2/multimedia/papelera/'.$key,['operation'=>'restore'])->assertNotFound();
        $this->post('/empresa/1/multimedia/papelera/'.$key,['operation'=>'restore'])->assertSessionHas('notice');
        $this->assertDatabaseCount('brand_files',1);
        $this->post('/empresa/1/multimedia/papelera/'.$key,['operation'=>'restore'])->assertNotFound();
        $next=DB::table('brand_files')->value('id');
        $this->assertSame('Catálogo',$c->personal('folder27',$next));
        $this->post('/empresa/1/file/'.$next);
        $url='/empresa/1/multimedia/papelera/'.$c->rows('mediaBin30')->keys()->first();
        $this->post($url,['operation'=>'purge'])->assertSessionHasErrors('current_password');
        Storage::disk('local')->assertExists($path);
        $this->post($url,['operation'=>'purge','confirm'=>1,'current_password'=>'testing-pass-01'])->assertSessionHas('notice');
        Storage::disk('local')->assertMissing($path);
    }

    public function test_snapshot()
    {
        $admin=User::factory()->create();
        PlannerController::newBrand($admin->id,'Test confidencial');
        $id=Snapshot30::create();
        $p=Snapshot30::folder().'/'.$id.'.chell';
        try{
            $this->assertGreaterThanOrEqual(3,Snapshot30::verify($p,$id));
            $this->assertStringNotContainsString('Test confidencial',file_get_contents($p));
            $lines=file($p);
            array_pop($lines);
            file_put_contents($p,implode('',$lines));
            $this->expectException(\RuntimeException::class);
            Snapshot30::verify($p,$id);
        }finally{unlink($p);}
    }
}
