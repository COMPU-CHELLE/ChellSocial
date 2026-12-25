<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\Platform;
use App\Services\SocialKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $a = User::factory()->create();
        $this->actingAs($a);
        PlannerController::newBrand($a->id, 'Principal');
        config(['studio.superuser' => $a->id, 'delivery.version' => 'v27.0']);
        Http::preventStrayRequests();
    }

    public function test_isolation()
    {
        SocialKeys::save(1, 'TikTok', ['id' => 'old', 'secret' => 'keep-old']);
        $this->post('/plataforma/keys', ['source' => 1, 'net' => 'TikTok'])->assertSessionHas('notice');
        $this->assertStringNotContainsString('keep-old', DB::table('cs_platform')->value('payload'));
        $this->get('/empresa/1?page=admin')->assertOk()->assertSee('Aplicaciones globales')->assertDontSee('keep-old');
        $u = User::factory()->create();
        PlannerController::newBrand($u->id, 'Segunda');
        $this->actingAs($u);
        $this->get('/empresa/2?page=redes')->assertOk()->assertDontSee('App Secret')->assertDontSee('keep-old')->assertDontSee('video.list')->assertDontSee('page_token');
        $this->get('/empresa/1?page=redes')->assertNotFound();
        $this->post('/empresa/1/quitar-meta')->assertForbidden();
        $this->post('/plataforma/keys', [])->assertForbidden();
        $this->post('/empresa/2/conexion/TikTok', ['mode' => 'app'])->assertForbidden();
        $this->assertSame('keep-old', SocialKeys::read(2, 'TikTok')['secret']);
        $this->assertDatabaseMissing('social_credentials', ['brand_id' => 2]);
        $this->assertDatabaseCount('channels', 0);
        $this->assertDatabaseCount('social_posts', 0);
    }

    public function test_trial()
    {
        $this->post('/plataforma/access', ['open' => 1, 'days' => 14])->assertSessionHas('notice');
        $this->post('/salir');
        $this->get('/registro')->assertOk();
        $this->post('/cuenta/register', ['company' => 'Nueva', 'name' => 'Demo', 'email' => 'demo@example.com', 'password' => 'example-test-123', 'password_confirmation' => 'example-test-123'])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('brands', ['name' => 'Nueva', 'plan' => 'Prueba', 'paid_until' => now()->addDays(14)->toDateString()]);
        $this->assertDatabaseHas('brands', ['name' => 'Principal', 'plan' => 'Local']);
    }

    public function test_members()
    {
        $this->post('/plataforma/plan', ['plan' => 'Local', 'channels' => 1, 'seats' => 1])->assertSessionHas('notice');
        $u = User::factory()->create();
        $this->post('/empresa/1/equipo', ['email' => $u->email, 'role' => 'Editor'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('brand_members', 1);
        $this->post('/plataforma/member', ['brand' => 1, 'email' => auth()->user()->email, 'role' => 'Retirar'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('brand_members', 1);
    }

    public function test_page_picker()
    {
        Platform::put('oauth.Facebook', ['id' => '123', 'secret' => 'secret', 'config' => null]);
        Platform::put('plan.Local', ['channels' => 1]);
        Http::fake(function ($req) {
            if (str_contains($req->url(), 'me/accounts')) {
                return Http::response(['data' => [['id' => '888', 'name' => 'Demo FB']]]);
            }

            return Http::response(['id' => '888', 'access_token' => 'privateToken', 'name' => 'Demo FB', 'instagram_business_account' => ['id' => '999']]);
        });
        $this->post('/empresa/1/facebook')->assertRedirect();
        $this->get('/facebook/regreso?code=test&state='.session('facebook.oauth.state'))->assertSessionHas('facebook.choice');
        $this->get('/empresa/1?page=redes')->assertOk()->assertSee('Demo FB')->assertDontSee('privateToken');
        $this->post('/facebook/elegir', ['page' => '888'])->assertSessionHas('notice');
        $this->assertDatabaseHas('meta_pages', ['brand_id' => 1, 'page' => '888', 'instagram' => null]);
        $this->post('/facebook/elegir', ['page' => '888'])->assertForbidden();
        $this->post('/empresa/1/quitar-meta')->assertSessionHas('notice');
        $this->assertDatabaseCount('meta_pages',0);
    }
}
