<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\Bandeja;
use App\Services\ChellSync;
use App\Services\LinkedChannel;
use App\Services\MetaPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutoCentroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Compuchelle');
        config(['delivery.live' => true, 'studio.stats' => true, 'delivery.version' => 'v27.0']);
        Http::preventStrayRequests();
    }

    public function test_linkedin(): void
    {
        \App\Services\Platform::put('oauth.LinkedIn',['id'=>'abc','secret'=>'notreal']);
        $this->get('/empresa/1?page=redes')->assertOk()->assertSee('Autorizar LinkedIn');
        Http::fake(['*/accessToken' => Http::response(['access_token' => 'FAKE', 'expires_in' => 8000]), '*/userinfo' => Http::response(['sub' => 'profile', 'name' => 'Demo']), '*/rest/posts' => Http::response([], 201, ['x-restli-id' => 'urn:li:share:123'])]);
        $this->post('/empresa/1/linkedin', [])->assertRedirect();
        $state = session('li.oauth.state');
        $this->assertNotEmpty($state);
        $this->get('/linkedin/regreso?code=mock&state='.$state)->assertRedirect();
        $acc = (new LinkedChannel(1))->active()['account'];
        $this->assertSame('urn:li:person:profile', $acc);
        $slot = now('America/Bogota')->startOfMinute();
        DB::table('social_posts')->insert(['network' => 'LinkedIn', 'brand_id' => 1, 'body' => 'Hola', 'slot' => $slot, 'state' => 'Planificada']);
        $post = DB::table('social_posts')->first();
        $this->get('/empresa/1?day='.$slot->toDateString().'&edit=1')->assertOk()->assertSee('Perfil · Demo');
        $v = ['action' => 'live', 'destination' => $acc, 'revision' => MetaPublisher::revision($post)];
        $this->post('/empresa/1/envio/1', $v)->assertSessionHasErrors('action');
        $this->post('/empresa/1/envio/1', $v + ['linkedin' => 1])->assertRedirect();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'En cola']);
        (new MetaPublisher)->tick();
        (new MetaPublisher)->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Publicada', 'remote_id' => 'urn:li:share:123']);
        Http::assertSentCount(3);
    }

    public function test_background(): void
    {
        DB::table('meta_pages')->insert(['brand_id' => 1, 'name' => 'P', 'page' => '321', 'instagram' => '322', 'secret' => Crypt::encryptString('posting')]);
        $c = new Bandeja(1);
        $c->put('auth', 'meta', ['token' => 'reading', 'page' => '321']);
        DB::table('social_posts')->insert(['network' => 'Facebook', 'brand_id' => 1, 'body' => 'Hola', 'slot' => now('America/Bogota'), 'state' => 'Planificada', 'delivery' => 'Publicada', 'destination' => '321', 'remote_id' => '321_11']);
        Http::fake(['*/conversations*' => Http::response(['data' => []]), '*/comments*' => Http::response(['data' => [['from' => ['id' => '2', 'name' => 'Test'], 'id' => '23', 'message' => 'Hola', 'created_time' => now()->toIso8601String()]]]), '*/321_11*' => Http::response(['reactions' => ['summary' => ['total_count' => 2]], 'comments' => ['summary' => ['total_count' => 1]]]), '*' => Http::response(['followers_count' => 15])]);
        ChellSync::run();
        ChellSync::run();
        Http::assertSent(fn ($r) => str_contains($r->url(), '321_11?') && $r->hasHeader('Authorization', 'Bearer reading'));
        $this->assertSame(2, json_decode(DB::table('social_posts')->value('metrics'))->likes);
        $this->assertCount(1, $c->threads());
        $this->get('/empresa/1/centro/bandeja?period=today')->assertOk()->assertSee('Hola')->assertDontSee('Consultar mensajes');
        $this->get('/empresa/1/centro/bandeja?period=custom&since=2001-01-01&until=2001-01-02')->assertOk()->assertSee('No hay conversaciones');
        $this->get('/empresa/1/centro/analisis')->assertOk()->assertDontSee('Consultar red');
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }
}
