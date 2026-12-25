<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\ChellSync;
use App\Services\Pro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Suite22Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Empresa');
        config(['studio.stats' => false, 'studio.youtube' => true]);
        DB::table('channels')->insert(['brand_id' => 1, 'network' => 'YouTube', 'account' => 'abc', 'label' => 'test', 'expires' => time() + 40000, 'options' => json_encode(['comments_scope' => true]), 'secret' => Crypt::encryptString('test')]);
        DB::table('social_posts')->insert(['brand_id' => 1, 'slot' => now(), 'state' => 'Planificada', 'network' => 'YouTube', 'destination' => 'abc', 'delivery' => 'Publicada', 'body' => 'Video de muestra', 'remote_id' => 'xyz']);
        Http::preventStrayRequests();
    }

    public function test_public_reply()
    {
        $c = new Pro(1);
        $c->ingest('YouTube', 'Comentario', 'Ug123', null, 'Ana', 'Consulta', now()->toIso8601String(), 'Ug123', 'abc', 'https://www.youtube.com/watch?v=xyz&lc=Ug123');
        $url = '/empresa/1/centro/bandeja';
        $this->get($url.'?kind=Comentario')->assertOk()->assertSee('Video de muestra')->assertSee('Enviar por YouTube');
        $this->get($url.'?kind=Mensaje')->assertOk()->assertDontSee('Video de muestra');
        $args = ['thread' => $c->threads()->keys()->first(), 'action' => 'reply', 'body' => 'Gracias'];
        Http::fake(['youtube.googleapis.com/*' => Http::response(['id' => 'reply1'])]);
        $this->post($url, $args)->assertForbidden();
        Http::assertNothingSent();
        $this->post($url, $args + ['confirm' => 1])->assertSessionHasNoErrors();
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['snippet'] === ['parentId' => 'Ug123', 'textOriginal' => 'Gracias']);
        $this->post($url, $args + ['confirm' => 1])->assertSessionHasErrors('reply');
        Http::assertSentCount(1);
        DB::table('channels')->update(['account' => 'different']);
        $this->assertFalse($c->send($c->threads()->first(), 'Otra'));
        Http::assertSentCount(1);
    }

    public function test_disabled()
    {
        Http::fake(['*/commentThreads*' => Http::response(['error' => ['errors' => [['reason' => 'commentsDisabled']]]], 403)]);
        $c = new Pro(1);
        $c->syncMark('YouTube', 'Comentarios', true);
        ChellSync::brand(1, microtime(true));
        $this->assertTrue($c->rows('syncLog')->get('YouTube-Comentarios')['ok']);
        $this->assertTrue($c->rows('incident')->isEmpty());
        $this->travel(2)->hours();
        ChellSync::brand(1, microtime(true));
        Http::assertSentCount(1);
        $this->travel(5)->hours();
        ChellSync::brand(1, microtime(true));
        Http::assertSentCount(2);
    }

    public function test_mail()
    {
        Mail::shouldReceive('raw')->once()->andReturn(true);
        $this->post('/plataforma/testmail', ['confirm' => 1])->assertForbidden();
        config(['studio.superuser' => auth()->id(), 'mail.default' => 'smtp']);
        $this->post('/plataforma/testmail')->assertStatus(422);
        $this->post('/plataforma/testmail', ['confirm' => 1])->assertSessionHasNoErrors();
        $this->post('/plataforma/testmail',['confirm' => 1])->assertSessionHasErrors('mail');
    }
}
