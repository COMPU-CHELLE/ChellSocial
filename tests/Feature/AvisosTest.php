<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\Bandeja;
use App\Services\Insights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AvisosTest extends TestCase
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

    public function test_cursor(): void
    {
        $c = new Bandeja(1);
        $send = fn ($id, $date) => $c->ingest('Instagram', 'Mensaje', '123', '123', 'Fabian', 'private text', $date->toIso8601String(), $id, '222');
        $url = '/empresa/1/avisos';
        $send('old', now()->subDays(8));
        $send('first', now());
        $id = $this->getJson($url)->assertOk()->assertDontSee('private text')->assertJsonPath('total', 1)->json('through');
        $send('next', now());
        $this->postJson($url, ['through' => $id])->assertOk()->assertJsonPath('total', 1);
        $this->getJson($url)->assertJsonPath('threads', 1);
        $this->actingAs(User::factory()->create())->getJson($url)->assertNotFound();
    }

    public function test_background(): void
    {
        DB::table('meta_pages')->insert(['brand_id' => 1, 'name' => 'P', 'page' => '321', 'instagram' => '322', 'secret' => Crypt::encryptString('posting')]);
        $c = new Bandeja(1);
        $c->put('auth', 'meta', ['token' => 'reading', 'page' => '321']);
        DB::table('social_posts')->insert(['network' => 'Facebook', 'brand_id' => 1, 'body' => 'Hola', 'slot' => now('America/Bogota'), 'state' => 'Planificada', 'delivery' => 'Publicada', 'destination' => '321', 'remote_id' => '321_11']);
        Http::fake(['*/321_11/insights*' => Http::response(['data' => [['name' => 'post_media_view', 'values' => [['value' => 51]]], ['name' => 'post_total_media_view_unique', 'values' => [['value' => 42]]]]]), '*/321_11*' => Http::response(['comments' => ['summary' => ['total_count' => 0]]])]);
        (new Insights)->refresh(DB::table('social_posts')->first());
        $data = json_decode(DB::table('social_posts')->value('metrics'));
        $this->assertSame(51, $data->views);
        $this->assertSame(42, $data->reach);
        $this->assertFalse(isset($data->impressions));
    }
}
