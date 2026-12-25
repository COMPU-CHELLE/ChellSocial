<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\ChannelAuth;
use App\Services\Pro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class Suite21Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Empresa');
    }

    public function test_permissions()
    {
        $a = new ChannelAuth;
        $this->assertStringContainsString('youtube.force-ssl', $a->start('YouTube', 'test', 1));
        $this->assertStringNotContainsString('video.list', $a->start('TikTok', 'test', 1));
    }

    public function test_move()
    {
        $c = new Pro(1);
        $code = (string) Str::uuid();
        $c->put('lead', $code, ['stage' => 'Nuevo', 'notes' => 'conservar', 'name' => 'Ana', 'net' => 'Instagram']);
        $data = ['action' => 'stage', 'code' => $code, 'prior' => 'Nuevo', 'stage' => 'Cotizado'];
        $this->get('/empresa/1/pro/crm')->assertOk()->assertSee('dealBoard');
        $this->post('/empresa/1/pro/crm', $data)->assertRedirect();
        $this->assertSame('Cotizado', $c->leads()->get($code)['stage']);
        $this->assertSame('conservar', $c->leads()->get($code)['notes']);
        $this->post('/empresa/1/pro/crm', $data)->assertSessionHasErrors('stage');
    }

    public function test_invite()
    {
        $key = Str::random(60);
        Cache::put('team21:'.hash('sha256', $key), ['owner' => auth()->id(), 'brand' => 1, 'email' => 'invite@example.org', 'role' => 'Lectura'], 300);
        auth()->logout();
        $this->get('/invitacion/'.$key)->assertOk()->assertSee('Empresa');
        $this->post('/invitacion/'.$key, ['name' => 'Ana', 'password' => 'password123456', 'password_confirmation' => 'password123456'])->assertRedirect('/empresa/1');
        $this->assertDatabaseHas('brand_members', ['brand_id' => 1, 'user_id' => auth()->id(), 'role' => 'Lectura']);
        $this->get('/invitacion/'.$key)->assertStatus(410);
        $this->post('/empresa/1/invitar', ['email' => 'a@example.org', 'role' => 'Editor'])->assertForbidden();
    }

    public function test_photo_validation()
    {
        $this->post('/mi-foto', [])->assertSessionHasErrors('foto');
        $this->get('/empresa/1?page=perfil')->assertOk()->assertSee('Foto personal');
    }
}
