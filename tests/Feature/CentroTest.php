<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\Bandeja;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CentroTest extends TestCase
{
    use RefreshDatabase;

    public function test_centro(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $this->actingAs($user);
        $id = PlannerController::newBrand($user->id, 'Compuchelle');
        $c = new Bandeja($id);
        $url = "/empresa/$id/centro";
        $day = $c->today()->toDateString();
        foreach ([0, 7, null] as $k => $likes) {
            DB::table('social_posts')->insert(['brand_id' => $id, 'network' => 'Instagram', 'body' => 'Prueba & <texto>', 'slot' => $day." 1$k:00:00", 'state' => 'Planificada', 'delivery' => 'Publicada', 'metrics' => json_encode(['likes' => $likes, 'comments' => 0])]);
        }
        $r = $c->report($day, $day);
        $this->assertEquals(2, $r['total']['samples']);
        $this->assertEquals(7, $r['total']['actions']);
        $c->snapshot();
        $this->get("$url/analisis")->assertOk()->assertSee('Interacciones');
        $this->post("$url/analisis", ['action' => 'extra', 'id' => 1, 'reach' => 12, 'impressions' => 55])->assertRedirect();
        $this->post("$url/analisis", ['action' => 'audience', 'network' => 'Instagram', 'date' => $day, 'followers' => 55])->assertRedirect();
        $this->post("$url/informes", ['action' => 'save', 'title' => 'Mi resumen'])->assertRedirect();
        $key = $c->rows('report')->keys()->first();
        $this->get("$url/informes?saved=$key")->assertOk()->assertSee('Mi resumen');
        foreach (['xlsx', 'pptx'] as $f) {
            $res = $this->get("$url/informes?format=$f")->assertOk();
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
            $this->assertStringContainsString($f === 'xlsx' ? 'Prueba' : 'Compuchelle', $zip->getFromName($f === 'xlsx' ? 'xl/worksheets/sheet1.xml' : 'ppt/slides/slide1.xml'));
            $zip->close();
        }
        $this->get("$url/bandeja")->assertOk();
        $this->post("$url/bandeja", ['action' => 'manual', 'channel' => 'Correo', 'name' => 'Ana', 'body' => 'Hola'])->assertRedirect();
        $t = $c->threads()->keys()->first();
        $this->get("$url/bandeja")->assertOk()->assertSee('Ana');
        $this->post("$url/bandeja", ['action' => 'note', 'thread' => $t, 'body' => 'Verificar'])->assertRedirect();
        $this->get("$url/bandeja")->assertOk()->assertSee('Verificar');
        $this->post("$url/bandeja", ['action' => 'reply', 'thread' => $t, 'body' => 'Test'])->assertForbidden();
        $this->actingAs(User::factory()->create());
        $this->get("$url/bandeja")->assertNotFound();
        $this->get("$url/informes?saved=$key")->assertNotFound();
    }

    public function test_meta_and_roles(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $id = PlannerController::newBrand($user->id, 'Demo');
        $c = new Bandeja($id);
        $url = "/empresa/$id/centro/bandeja";
        DB::table('meta_pages')->insert(['brand_id' => $id, 'page' => '123', 'secret' => Crypt::encryptString('fake'), 'name' => 'Demo']);
        config(['delivery.live' => true, 'delivery.version' => 'v27.0']);
        Http::fake(['*/conversations*' => Http::response(['data' => [['messages' => ['data' => [['id' => 'abc', 'from' => ['id' => '321', 'name' => 'Juan'], 'message' => 'Texto de prueba', 'created_time' => now()->toIso8601String()]]]]]]), '*/messages' => Http::response(['message_id' => '1'])]);
        foreach ([1, 2] as $i) {
            $this->post($url, ['channel' => 'Facebook', 'type' => 'Mensaje', 'action' => 'pull'])->assertRedirect();
        }
        $this->assertCount(1, $c->threads());
        $this->assertCount(1, $c->rows('message'));
        $this->assertStringNotContainsString('Texto de prueba', $c->query('message')->value('payload'));
        $this->get($url)->assertOk()->assertSee('Juan');
        $thread = $c->threads()->keys()->first();
        $this->post($url, ['action' => 'reply', 'thread' => $thread, 'body' => 'Gracias', 'confirm' => 1])->assertRedirect();
        $this->get($url)->assertSee('Gracias');
        Http::assertSentCount(3);
        DB::table('brand_members')->where('user_id', $user->id)->update(['role' => 'Lectura']);
        $this->get($url)->assertForbidden();
        $this->get("/empresa/$id/centro/informes")->assertOk();
        $this->post("/empresa/$id/centro/informes", ['action' => 'save', 'title' => 'abc'])->assertForbidden();
        $this->travelTo(Carbon::parse('2027-01-01 12:00:00', 'America/Bogota'));
        $c->snapshot();
        $c->snapshot();
        $this->assertCount(1,$c->rows('report'));
    }
}
