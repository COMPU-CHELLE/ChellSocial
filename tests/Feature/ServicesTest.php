<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\ChellSync;
use App\Services\Integrations;
use App\Services\Platform;
use App\Services\Pro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Demo');
        config(['studio.superuser' => $u->id, 'delivery.version' => 'v27.0']);
        Http::preventStrayRequests();
    }

    public function test_models()
    {
        $url = '/plataforma/services';
        $v = ['service' => 'OpenAI', 'operation' => 'save', 'password' => 'demoKey-123456', 'model' => 'modelo-demo'];
        $this->post($url, $v)->assertSessionHasNoErrors();
        $this->get('/empresa/1?page=admin')->assertOk()->assertSee('modelo-demo')->assertDontSee('demoKey-123456');
        $this->assertStringNotContainsString($v['password'], DB::table('cs_platform')->value('payload'));
        Http::fake(['*/responses' => Http::response(['output' => [['content' => [['type' => 'output_text', 'text' => 'OK']]]]])]);
        $this->post($url, ['service' => 'OpenAI', 'operation' => 'check'])->assertSessionHas('notice');
        Http::assertSentCount(1);
        config(['studio.superuser' => 0]);
        $this->post($url, $v)->assertForbidden();
        $this->post($url, ['service' => 'smtp', 'operation' => 'reset'])->assertForbidden();
    }

    public function test_mail()
    {
        $v = ['service' => 'smtp', 'operation' => 'save', 'host' => 'smtp.hostinger.com', 'username' => 'demo@example.org', 'from' => 'demo@example.org', 'name' => 'Mi negocio', 'port' => 587, 'password' => 'secret-test-456'];
        $mock = \Mockery::mock();
        $mock->shouldReceive('start')->once();
        $mock->shouldReceive('stop')->once();
        $manager = \Mockery::mock();
        $manager->shouldReceive('createSymfonyTransport')->once()->withArgs(fn ($cfg) => $cfg['require_tls'] && $cfg['scheme'] === 'smtp')->andReturn($mock);
        app()->instance('mail.manager', $manager);
        $this->post('/plataforma/services', $v)->assertSessionHasNoErrors();
        Integrations::apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('Mi negocio', config('mail.from.name'));
        $this->get('/empresa/1?page=admin')->assertOk()->assertDontSee($v['password']);
        $v['host'] = 'notallowed.example';
        $this->post('/plataforma/services', $v)->assertSessionHasErrors('host');
        $this->assertSame('smtp.hostinger.com', Platform::get('services.smtp')['host']);
    }

    public function test_failed_mail_preserves_config()
    {
        $v = ['service' => 'smtp', 'operation' => 'save', 'host' => 'smtp.hostinger.com', 'username' => 'demo@example.org', 'from' => 'demo@example.org', 'name' => 'Empresa', 'port' => 465, 'password' => 'test-password'];
        $manager = \Mockery::mock();
        $manager->shouldReceive('createSymfonyTransport')->once()->andThrow(new \RuntimeException('private'));
        app()->instance('mail.manager', $manager);
        $this->post('/plataforma/services', $v)->assertSessionHasErrors('plan');
        $this->assertSame([], Platform::get('services.smtp'));
    }

    public function test_meta_diagnostic()
    {
        $c = new Pro(1);
        DB::table('meta_pages')->insert(['brand_id' => 1, 'name' => 'FB', 'page' => '345', 'instagram' => '456', 'secret' => Crypt::encryptString('demo')]);
        $c->put('auth', 'meta', ['page' => '345', 'token' => 'fake']);
        Http::fake(['*/conversations*' => Http::response(['error' => ['message' => 'private-detail', 'code' => 200, 'error_subcode' => 2534041]], 403)]);
        ChellSync::brand(1, microtime(true));
        $this->get('/empresa/1/pro/salud')->assertOk()->assertSee('2534041')->assertDontSee('private-detail');
    }
}
