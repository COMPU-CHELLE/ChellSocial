<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\DailyDrafts;
use App\Services\MetaPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('local');
        $this->freezeTime();
        config(['delivery.live' => false, 'delivery.version' => 'v25.0', 'app.url' => 'https://ejemplo.test']);
        URL::forceRootUrl('https://ejemplo.test');
        URL::forceScheme('https');
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Chell');
        DB::table('meta_pages')->insert(['brand_id' => 1, 'page' => '1234', 'instagram' => '5678', 'name' => 'Demo', 'secret' => Crypt::encryptString('FakeToken')]);
    }

    private function makePost(string $net = 'Facebook', bool $image = false)
    {
        $path = null;
        if ($image) {
            $path = 'brands/1/demo.png';
            Storage::disk('local')->put($path, file_get_contents(resource_path('campana/01_24_DIC_0800.png')));
        }
        DB::table('social_posts')->insert(['brand_id' => 1, 'network' => $net, 'slot' => now(MetaPublisher::TZ)->startOfMinute(), 'image' => $path, 'body' => 'Prueba', 'state' => 'Planificada']);

        return DB::table('social_posts')->first();
    }

    private function authorizePost($p, $action = 'live')
    {
        return $this->post('/empresa/1/envio/1', ['action' => $action, 'revision' => MetaPublisher::revision($p), 'nonce' => $p->nonce, 'destination' => $p->network === 'Facebook' ? '1234' : '5678']);
    }

    public function test_simulation_never_sends(): void
    {
        Http::fake();
        $p = $this->makePost();
        $this->authorizePost($p)->assertSessionHasErrors('action');
        $this->authorizePost($p, 'simulate')->assertRedirect();
        $this->post('/empresa/1/retirar/1')->assertStatus(409);
        $this->artisan('chell:enviar')->assertSuccessful();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Simulada']);
        $this->get('/empresa/1?page=envios')->assertOk()->assertSee('Simulada');
        $this->get('/empresa/1?edit=1')->assertOk()->assertSee('volver al calendario local', false);
        Http::assertNothingSent();
    }

    public function test_facebook_success_only_once(): void
    {
        Http::fake(['*/1234/feed' => Http::response(['id' => '1234_555'])]);
        config(['delivery.live' => true]);
        $p = $this->makePost();
        $m = new MetaPublisher;
        $this->assertSame(0, $m->tick());
        $this->authorizePost($p)->assertSessionHasNoErrors();
        $this->assertSame(1, $m->tick());
        $this->assertSame(0, $m->tick());
        $this->assertDatabaseHas('social_posts', ['remote_id' => '1234_555', 'delivery' => 'Publicada']);
        Http::assertSentCount(1);
    }

    public function test_failure_requires_review(): void
    {
        Http::fake(['*/1234/photos' => Http::response(['error' => ['code' => 190]], 400)]);
        config(['delivery.live' => true]);
        $p = $this->makePost('Facebook', true);
        $this->authorizePost($p)->assertSessionHasNoErrors();
        $m = new MetaPublisher;
        $m->tick();
        $m->tick();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Revisar']);
    }

    public function test_container_is_polled_and_one_signed_image_is_shared(): void
    {
        Http::fake(['*/5678/media_publish' => Http::response(['id' => '944']), '*/5678/media' => Http::response(['id' => '777']), '*/777*' => Http::sequence()->push(['status_code' => 'IN_PROGRESS'])->push(['status_code' => 'FINISHED'])]);
        config(['delivery.live' => true]);
        $p = $this->makePost('Instagram', true);
        $this->authorizePost($p)->assertSessionHasNoErrors();
        $m = new MetaPublisher;
        $m->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Esperando', 'container_id' => '777']);
        $url = Http::recorded()[0][0]['image_url'];
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($url.'x')->assertForbidden();
        $m->tick();
        $m->tick();
        $m->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Publicada', 'remote_id' => '944']);
        $this->get($url)->assertNotFound();
        Http::assertSentCount(4);
    }

    public function test_roles_and_stale_approval(): void
    {
        $p = $this->makePost();
        DB::table('social_posts')->update(['body' => 'Modificada']);
        $this->authorizePost($p, 'simulate')->assertSessionHasErrors('action');
        DB::table('brand_members')->update(['role' => 'Editor']);
        $this->authorizePost($p, 'simulate')->assertForbidden();
        $this->assertDatabaseHas('social_posts', ['delivery' => null]);
    }

    public function test_daily_writes_only_drafts_once(): void
    {
        config(['delivery.draft_brand' => 1, 'delivery.draft_network' => 'Facebook', 'chell.key' => 'fake', 'chell.model' => 'fake', 'chell.admin' => 1]);
        DB::table('brands')->update(['details' => json_encode(['services' => 'soporte'])]);
        Http::fake(['api.openai.com/*' => Http::response(['output' => [['content' => [['type' => 'output_text', 'text' => '["Uno","Dos","Tres"]']]]]])]);
        $s = new DailyDrafts;
        $s->run();
        $s->run();
        Http::assertSentCount(1);
        $this->assertSame(3, DB::table('social_posts')->where('state', 'Borrador')->whereNull('delivery')->count());
    }

    public function test_page_verification_encrypts_secret(): void
    {
        Http::fake(['*/me*' => Http::response(['id' => '1234', 'name' => 'Página']), '*/1234*' => Http::response(['instagram_business_account' => ['id' => '456']])]);
        $m = new MetaPublisher;
        $this->assertFalse($m->connect(1, '999', 'test-only'));
        $this->assertTrue($m->connect(1, '1234', 'test-only'));
        $row = DB::table('meta_pages')->first();
        $this->assertSame('456', $row->instagram);
        $this->assertNotEquals('test-only', $row->secret);
        $this->get('/empresa/1?page=redes')->assertOk()->assertDontSee('test-only');
    }

    public function test_cancel_and_immediate_simulation_do_not_use_graph(): void
    {
        Http::fake();
        $p = $this->makePost();
        $this->authorizePost($p, 'now')->assertRedirect();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Simulada']);
        $this->authorizePost(DB::table('social_posts')->first(), 'release')->assertRedirect();
        $this->assertDatabaseHas('social_posts', ['delivery' => null]);
        config(['delivery.live' => true]);
        $this->authorizePost($p)->assertSessionHasNoErrors();
        $this->authorizePost(DB::table('social_posts')->first(), 'release')->assertRedirect();
        $this->assertSame(0, (new MetaPublisher)->tick());
        Http::assertNothingSent();
    }

    public function test_late_work_and_changed_accounts_are_not_sent(): void
    {
        Http::fake();
        config(['delivery.live' => true]);
        $p = $this->makePost();
        $this->authorizePost($p)->assertSessionHasNoErrors();
        DB::table('meta_pages')->update(['page' => '777']);
        $m = new MetaPublisher;
        $m->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Revisar']);
        DB::table('meta_pages')->update(['page' => '1234']);
        DB::table('social_posts')->update(['delivery' => 'En cola']);
        $this->travel(32)->minutes();
        $m->tick();
        $this->assertDatabaseHas('social_posts',['delivery' => 'Revisar', 'result' => 'Fuera de la ventana de 30 minutos.']);
        Http::assertNothingSent();
    }
}
