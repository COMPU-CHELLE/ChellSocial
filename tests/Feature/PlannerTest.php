<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlannerTest extends TestCase
{
    use RefreshDatabase;

    private function registerOwner(): void
    {
        $this->post('/cuenta/register', ['name' => 'Ana', 'company' => 'Compuchelle', 'email' => 'owner@example.org', 'password' => 'demo-testing-2026', 'password_confirmation' => 'demo-testing-2026'])->assertRedirect('/dashboard');
    }

    private function data(): array
    {
        return ['body' => 'Mensaje privado', 'network' => 'Instagram', 'slot' => '2026-12-24T08:00', 'state' => 'Planificada'];
    }

    public function test_account_and_calendar(): void
    {
        $this->registerOwner();
        $this->get('/dashboard')->assertRedirect('/empresa/1');
        $this->get('/empresa/1?new=1')->assertOk()->assertSee('Crear publicación');
        $this->post('/empresa/1/guardar', $this->data())->assertSessionHasNoErrors();
        $this->get('/empresa/1?day=2026-12-24&edit=1')->assertOk()->assertSee('Mensaje privado');
        $this->post('/empresa/1/guardar', $this->data())->assertSessionHasErrors('slot');
        $this->post('/empresa/1/guardar/1', ['body' => 'Cambio'] + $this->data())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('social_posts', ['body' => 'Cambio']);
        $this->post('/empresa/1/retirar/1')->assertRedirect();
        $this->assertDatabaseCount('social_posts', 0);
        $this->post('/salir')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/cuenta/login', ['email' => 'owner@example.org', 'password' => 'demo-testing-2026'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_private_images_and_membership(): void
    {
        Storage::fake('local');
        $this->registerOwner();
        $file = UploadedFile::fake()->createWithContent('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $this->post('/empresa/1/guardar', $this->data() + ['image' => $file])->assertSessionHasNoErrors();
        $this->get('/empresa/1/imagen/1')->assertOk();
        $other = User::factory()->create();
        $this->actingAs($other)->get('/empresa/1')->assertNotFound();
        $this->get('/empresa/1/imagen/1')->assertNotFound();
        $this->post('/empresa', ['company' => 'Otra']);
        $this->get('/empresa/2/imagen/1')->assertNotFound();
        $this->post('/empresa/2/retirar/1')->assertNotFound();
        $this->actingAs(User::find(1))->post('/empresa/1/equipo', ['email' => $other->email, 'role' => 'Lectura'])->assertSessionHasNoErrors();
        $this->actingAs($other)->get('/empresa/1')->assertOk();
        $this->post('/empresa/1/guardar', $this->data())->assertForbidden();
        $this->post('/empresa/1/retirar/1')->assertForbidden();
        $this->post('/empresa/1/equipo', ['role' => 'Editor'])->assertForbidden();
    }

    public function test_import_preserves_slots_and_is_idempotent(): void
    {
        Storage::fake('local');
        $this->registerOwner();
        foreach ([1, 2] as $attempt) {
            $this->artisan('chell:campana', ['email' => 'owner@example.org'])->assertSuccessful();
            $this->assertDatabaseCount('social_posts', 20);
            $this->assertCount(20, Storage::disk('local')->allFiles());
        }
        $this->get('/empresa/1?day=2026-12-24')->assertOk()->assertSee('premio navideño');
        $this->get('/empresa/1?day=2026-12-30')->assertOk()->assertSee('2027');
    }

    public function test_password_recovery(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/cuenta/forgot', ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user) {
            $this->get('/clave/'.$n->token)->assertOk();
            $this->post('/cuenta/reset', ['email' => $user->email, 'token' => $n->token, 'password' => 'second-demo-password', 'password_confirmation' => 'second-demo-password'])->assertRedirect('/');

            return Hash::check('second-demo-password', $user->fresh()->password);
        });
    }

    public function test_workspace_pages_and_batch(): void
    {
        $this->registerOwner();
        $this->post('/empresa/1/settings', ['name' => 'Compuchelle', 'services' => 'ERP', 'color' => '#abcdef', 'hours' => ['08:00', '11:00', '14:00', null], 'links' => ['Instagram' => 'https://instagram.com/compuchelle']])->assertSessionHasNoErrors();
        $batch = ['network' => 'Instagram', 'first' => '2026-12-24', 'body' => 'Campaña {fecha} {hora}', 'days' => 7];
        foreach ([1, 2] as $i) {
            $this->post('/empresa/1/batch', $batch)->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('social_posts', 21);
        foreach (['dia' => 3, 'semana' => 12, 'mes' => 21] as $view => $count) {
            $this->get('/empresa/1?day=2026-12-24&view='.$view)->assertOk()->assertViewHas('posts', fn ($p) => $p->count() === $count);
        }
        $this->get('/empresa/1?day=2026-12-24&network=&state=&q=14%3A00')->assertOk()->assertViewHas('posts', fn ($p) => $p->count() === 4);
        foreach (['inicio', 'agenda', 'datos', 'marca', 'redes', 'planes', 'ia', 'archivos', 'perfil'] as $page) {
            $this->get('/empresa/1?page='.$page)->assertOk();
        }
    }

    public function test_library_is_private_and_copies_are_independent(): void
    {
        Storage::fake('local');
        $this->registerOwner();
        $file = UploadedFile::fake()->createWithContent('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $this->post('/empresa/1/upload', ['file' => $file])->assertSessionHasNoErrors();
        $this->get('/empresa/1/file/1')->assertOk();
        $this->post('/empresa', ['company' => 'Dos']);
        $this->get('/empresa/2/file/1')->assertNotFound();
        $this->post('/empresa/2/guardar', $this->data() + ['source' => 'f1'])->assertNotFound();
        $this->post('/empresa/1/guardar', $this->data() + ['source' => 'f1'])->assertSessionHasNoErrors();
        $this->post('/empresa/1/file/1')->assertRedirect();
        $this->get('/empresa/1/imagen/1')->assertOk();
    }

    public function test_ai_requires_user_configuration_and_review(): void
    {
        $this->registerOwner();
        $v = ['topic' => 'Consejos', 'network' => 'Instagram'];
        Http::fake(['https://api.openai.com/*' => Http::response(['output' => [['content' => [['type' => 'output_text', 'text' => 'Texto de prueba']]]]])]);
        $this->post('/empresa/1/generate', $v)->assertForbidden();
        config(['chell.key' => 'fake', 'chell.model' => 'fake', 'chell.admin' => 1]);
        $this->post('/empresa/1/generate', $v)->assertSessionHas('_old_input.body', 'Texto de prueba');
        $this->assertDatabaseCount('social_posts',0);
    }
}
