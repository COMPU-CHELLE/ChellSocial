<?php
namespace Tests\Feature;
use App\Models\User;
use App\Http\Controllers\PlannerController;
use App\Services\{Platform,Factor31,Security31};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Suite31Test extends TestCase
{
    use RefreshDatabase;
    protected function setUp():void
    {
        parent::setUp();
        $u=User::factory()->create(['password'=>'example-owner-password']);
        config(['studio.superuser'=>$u->id]);
        $this->actingAs($u);
        PlannerController::newBrand($u->id,'Demo');
    }

    public function test_totp()
    {
        $this->assertSame('287082',Factor31::code('12345678901234567890',1));
        $this->assertSame('MZXW6',Factor31::base32('foo'));
        $pass=['current_password'=>'example-owner-password'];
        $this->post('/soporte/activar-factor',$pass)->assertRedirect();
        $this->get('/soporte?page=admin')->assertOk()->assertSee('Confirmar activación');
        $secret=session('setup31');
        $code=Factor31::code(base64_decode($secret['key']),intdiv(time(),30));
        $this->post('/segundo-factor',$pass+['otp'=>$code])->assertRedirect('/soporte');
        $this->assertFalse(Factor31::accept($secret,$code));
        session()->forget('passed31');
        $this->get('/soporte')->assertRedirect('/segundo-factor');
        $this->post('/soporte/mantenimiento',$pass)->assertRedirect('/segundo-factor');
        $this->post('/soporte/pagos/registrar',[])->assertRedirect('/segundo-factor');
        $this->get('/segundo-factor')->assertOk();
    }

    public function test_notice()
    {
        $u=User::factory()->create();
        PlannerController::newBrand($u->id,'Otra');
        $this->actingAs($u);
        $job=['version'=>'3.5','state'=>'Pendiente','scheduled'=>time()+3600,'notes'=>['Mejoras del calendario'],'at'=>time()];
        Platform::put('release.status',$job);
        $this->get('/empresa/2')->assertOk()->assertSee('Actualización programada')->assertSee('3.5')->assertSee('Mejoras del calendario')->assertDontSee('Avisar y programar');
        $this->get('/empresa/2/avisos')->assertJsonFragment(['network'=>'ChellSocial']);
        $this->post('/empresa/2/preferencias/version',['event'=>\App\Services\Notice31::current()['id']])->assertRedirect();
        $this->get('/empresa/2')->assertDontSee('Actualización programada');
        $this->get('/empresa/2?page=perfil')->assertSee('Mejoras del calendario');
        $this->post('/plataforma/release')->assertForbidden();
        $job['state']='Instalada';
        Platform::put('release.status',$job);
        $this->get('/empresa/2')->assertDontSee('Tu aplicación se ha actualizado');
        $job['version']='4.2';
        Platform::put('release.status',$job);
        $this->get('/empresa/2')->assertSee('Tu aplicación se ha actualizado')->assertSee('Consultar versión y detalles');
        $this->get('/soporte')->assertForbidden();
    }

    public function test_media()
    {
        $this->post('/empresa/1/upload',['file'=>UploadedFile::fake()->createWithContent('foto.jpg','texto')])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('brand_files',0);
        $this->assertNotEmpty(Platform::get('security31'));
    }
}
