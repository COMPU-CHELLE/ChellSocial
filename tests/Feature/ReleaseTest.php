<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\BrandClock;
use App\Services\MetaPublisher;
use App\Services\Writer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReleaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('local');
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Chell');
    }

    public function test_logo_and_zone(): void
    {
        $file = UploadedFile::fake()->image('logo.png', 90, 90);
        $this->post('/empresa/1/settings', ['name' => 'Chell', 'timezone' => 'Europe/Madrid', 'writer' => 'Claude', 'mark' => $file, 'palette' => '1', 'color' => '#aaaaaa', 'hours' => ['08:00']])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('brand_files', 1);
        $this->get('/empresa/1?page=marca')->assertOk()->assertSee('Europe/Madrid')->assertSee('Claude');
        $this->assertSame('Europe/Madrid', BrandClock::zone(1));
    }

    public function test_cannot_move_queue(): void
    {
        DB::table('social_posts')->insert(['brand_id' => 1, 'network' => 'Facebook', 'delivery' => 'En cola', 'slot' => now()->addDay(), 'state' => 'Planificada', 'body' => 'Prueba']);
        $this->post('/empresa/1/settings', ['name' => 'Chell', 'timezone' => 'Europe/Madrid', 'color' => '#aaaaaa', 'hours' => ['08:00']])->assertSessionHasErrors('timezone');
        $this->artisan('chell:revisar')->assertExitCode(1);
        Http::assertNothingSent();
    }

    public function test_clock_dispatch(): void
    {
        DB::table('brands')->where('id', 1)->update(['details' => '{"timezone":"Asia/Tokyo"}']);
        DB::table('social_posts')->insert(['brand_id' => 1, 'network' => 'Facebook', 'delivery' => 'Simular', 'slot' => now('Asia/Tokyo')->subMinute(), 'state' => 'Planificada', 'body' => 'Prueba']);
        $this->assertSame(1, (new MetaPublisher)->tick());
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Simulada']);
        $this->artisan('chell:revisar')->assertSuccessful();
        Http::assertNothingSent();
    }

    public function test_claude(): void
    {
        config(['chell.claude_key' => 'test', 'chell.claude_model' => 'model']);
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Hola']]])]);
        $this->assertSame('Hola', Writer::text('Claude', ['instructions' => 'write', 'input' => 'test', 'max_output_tokens' => 500]));
        Http::assertSentCount(1);
    }

    public function test_facebook_callback_once(): void
    {
        config(['chell.meta_id' => '123', 'chell.meta_secret' => 'test']);
        Http::fake(['*/oauth/access_token' => Http::response(['access_token' => 'u']), '*/me?*' => Http::response(['id' => '234', 'name' => 'Marca']), '*/234?*' => Http::sequence()->push(['access_token' => 'p'])->push([])]);
        $response = $this->post('/empresa/1/facebook', ['page' => '234']);
        $response->assertRedirect();
        $state = session('facebook.oauth.state');
        $this->get('/facebook/regreso?code=test&state='.$state)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('meta_pages', ['brand_id' => 1, 'page' => '234']);
        $this->get('/facebook/regreso?code=test&state='.$state)->assertForbidden();
    }
}
