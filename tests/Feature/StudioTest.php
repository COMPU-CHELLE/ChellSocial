<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\ChannelAuth;
use App\Services\DailyDrafts;
use App\Services\Insights;
use App\Services\MetaPublisher;
use App\Services\VideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        $this->freezeTime();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Compuchelle');
        config(['studio.youtube' => true, 'studio.tiktok' => true, 'studio.superuser' => 0]);
    }

    private function movie(string $network): object
    {
        Storage::disk('local')->put('movie.mp4', pack('N', 32).'ftypisom'.str_repeat("\0", 200));
        DB::table('brand_files')->insert(['name' => 'post.mp4', 'path' => 'movie.mp4', 'brand_id' => 1, 'video' => true]);
        $this->post('/empresa/1/guardar', ['body' => 'Texto video', 'state' => 'Planificada', 'network' => $network, 'slot' => now(MetaPublisher::TZ)->format('Y-m-d\\TH:i'), 'video_id' => 1, 'headline' => 'Título de prueba'])->assertSessionHasNoErrors();

        return DB::table('social_posts')->first();
    }

    private function permit(object $p, string $account, string $privacy)
    {
        $this->get('/empresa/1?edit=1')->assertOk()->assertSee('Visibilidad y consentimiento');
        $v = ['action' => 'live', 'destination' => $account, 'revision' => MetaPublisher::revision($p), 'privacy' => $privacy, 'kids' => 'no'];
        $this->post('/empresa/1/envio/1', $v)->assertSessionHasErrors('consent');
        $this->post('/empresa/1/envio/1', $v + ['consent' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'En cola']);
    }

    public function test_youtube_upload_and_measurement(): void
    {
        Http::fake(['*/channels*' => Http::response(['items' => [['id' => 'UC001', 'snippet' => ['title' => 'Canal']]]]), '*/upload/youtube/*' => Http::response('', 200, ['Location' => 'https://www.googleapis.com/video-session']), '*/video-session' => Http::response(['id' => 'abc123', 'status' => ['privacyStatus' => 'private']]), '*/youtube/v3/videos*' => Http::response(['items' => [['statistics' => ['viewCount' => '25']]]])]);
        (new VideoService)->connect(1, 'YouTube', 'fake-token');
        $p = $this->movie('YouTube');
        $this->permit($p, 'UC001', 'private');
        (new MetaPublisher)->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Publicada', 'remote_id' => 'abc123']);
        $this->assertTrue((new Insights)->refresh(DB::table('social_posts')->first()));
        $this->get('/empresa/1?page=datos')->assertOk()->assertSee('25');
        $this->assertStringContainsString('abc123', $this->get('/empresa/1/informe')->streamedContent());
        $this->post('/empresa/1/file/1')->assertSessionHasErrors('file');
    }

    public function test_tiktok_stays_pending_until_confirmed(): void
    {
        Http::fake(['*/creator_info/query/*' => Http::response(['data' => ['creator_username' => 'che', 'privacy_level_options' => ['SELF_ONLY']]]), '*/video/init/*' => Http::response(['data' => ['upload_url' => 'https://open-upload.tiktokapis.com/content', 'publish_id' => 'v001']]), '*/content' => Http::response('', 201), '*/status/fetch/*' => Http::response(['data' => ['status' => 'PUBLISH_COMPLETE', 'publicaly_available_post_id' => ['333']]])]);
        (new VideoService)->connect(1, 'TikTok', 'fake');
        $this->permit($this->movie('TikTok'), 'che', 'SELF_ONLY');
        $m = new MetaPublisher;
        $m->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Esperando']);
        $m->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Publicada', 'remote_id' => '333']);
        $this->assertSame(0, $m->tick());
    }

    public function test_image_api_and_daily_generation(): void
    {
        config(['studio.images' => 'mock-image', 'chell.admin' => 1, 'chell.key' => 'mock', 'chell.model' => 'mock', 'delivery.draft_brand' => 1, 'delivery.draft_network' => 'Instagram', 'studio.daily_images' => true]);
        DB::table('brands')->update(['details' => json_encode(['services' => 'Desarrollo web', 'hours' => ['08:00']])]);
        $im = imagecreatetruecolor(1024, 1024);
        ob_start();
        imagepng($im);
        $png = ob_get_clean();
        Http::fake(['*/images/generations' => Http::response(['data' => [['b64_json' => base64_encode($png)]]]), '*/responses' => Http::response(['output' => [['content' => [['type' => 'output_text', 'text' => '["Contenido"]']]]]])]);
        $this->post('/empresa/1/arte', ['prompt' => 'Diseño'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('brand_files', 1);
        $service = new DailyDrafts;
        $service->run();
        $service->run();
        $p = DB::table('social_posts')->first();
        $this->assertNotNull($p->image);
        $this->assertNull($p->delivery);
        Storage::disk('local')->assertExists($p->image);
        Http::assertSentCount(3);
    }

    public function test_management_and_tenant_boundaries(): void
    {
        $this->get('/empresa/1?page=admin')->assertForbidden();
        $this->post('/empresa/1/plan', [])->assertForbidden();
        config(['studio.superuser' => 1]);
        $this->get('/empresa/1?page=admin')->assertOk();
        $this->post('/empresa/1/plan', ['plan' => 'Profesional', 'suspended' => 1])->assertSessionHasNoErrors();
        $this->post('/empresa/1/guardar', [])->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/empresa/1/informe')->assertNotFound();
    }

    public function test_auto_delivery_requires_exact_destination_and_obeys_stop(): void
    {
        $tomorrow = now(MetaPublisher::TZ)->addDay();
        config(['delivery.live' => true, 'delivery.draft_brand' => 1, 'delivery.draft_network' => 'Facebook', 'chell.admin' => 1, 'chell.key' => 'fake', 'chell.model' => 'mock', 'studio.auto_target' => '987', 'studio.auto_until' => $tomorrow->toDateString()]);
        DB::table('brands')->update(['details' => json_encode(['services' => 'soporte', 'hours' => ['08:00']])]);
        DB::table('meta_pages')->insert(['brand_id' => 1, 'page' => '987', 'name' => 'Demo', 'secret' => 'fake']);
        Http::fake(['*/responses' => Http::response(['output' => [['content' => [['type' => 'output_text', 'text' => '["Nuevo"]']]]]])]);
        $service = new DailyDrafts;
        $this->assertFalse($service::automatic(1, 'Facebook', '222', $tomorrow->toDateString()));
        $service->run();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'En cola', 'destination' => '987']);
        config(['studio.auto_target' => null]);
        $this->travelTo($tomorrow->setTime(8, 0)->utc());
        (new MetaPublisher)->tick();
        $this->assertDatabaseHas('social_posts', ['delivery' => 'Revisar']);
        Http::assertSentCount(1);
    }

    public function test_oauth_and_refresh(): void
    {
        config(['studio.google_id' => 'test', 'studio.google_secret' => 'demo']);
        Http::fake(['oauth2.googleapis.com/token' => Http::sequence()->push(['access_token' => 'short', 'refresh_token' => 'long', 'expires_in' => 1])->push(['access_token' => 'new', 'expires_in' => 3000]), '*/channels*' => Http::response(['items' => [['id' => 'UC001', 'snippet' => ['title' => 'Demo']]]])]);
        $this->get('/canales/YouTube/regreso?code=x&state=no')->assertForbidden();
        $this->post('/empresa/1/canal/YouTube')->assertRedirect();
        $state = session('link.YouTube.state');
        $this->get('/canales/YouTube/regreso?code=x&state='.$state)->assertSessionHasNoErrors();
        $c = VideoService::channel(1, 'YouTube');
        $this->assertNotNull($c);
        $this->assertSame('new', ChannelAuth::token($c));
        $this->get('/canales/YouTube/regreso?code=x&state='.$state)->assertForbidden();
        $this->post('/empresa/1/canal/YouTube',['forget' => 1])->assertRedirect();
        $this->assertDatabaseCount('channels',0);
    }
}
