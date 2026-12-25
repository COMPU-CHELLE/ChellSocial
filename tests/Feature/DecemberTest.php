<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\December;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DecemberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::fake();
        $this->travelTo(Carbon::parse('2026-12-23 20:00', 'America/Bogota')->utc());
        $u = User::factory()->create();
        $this->actingAs($u);
        PlannerController::newBrand($u->id, 'Compuchelle');
        $this->artisan('chell:campana', ['email' => $u->email])->assertSuccessful();
    }

    public function test_calendar_matches_and_no_duplicates(): void
    {
        foreach ([1, 2] as $run) {
            $this->post('/empresa/1/replicar')->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('social_posts', 80);
        $this->assertDatabaseCount('brand_files', 20);
        $this->assertSame(0, DB::table('social_posts')->whereNotNull('delivery')->count());
        $this->assertSame(20, DB::table('social_posts')->distinct()->count('slot'));
        foreach (December::NETS as $net) {
            $this->assertSame(20, DB::table('social_posts')->where('network', $net)->count());
        }
        $this->get('/empresa/1?page=campana')->assertOk()->assertSee('Cumplimiento de entregas');
        $this->post('/empresa/1/facebook-diciembre', ['page' => '123', 'confirm' => '1'])->assertForbidden();
        DB::table('meta_pages')->insert(['brand_id' => 1, 'page' => '123', 'secret' => 'fake', 'name' => 'Demo']);
        config(['delivery.live' => true]);
        $this->travelTo(Carbon::parse('2026-12-24 09:00', 'America/Bogota')->utc());
        foreach ([1, 2] as $i) {
            $this->post('/empresa/1/facebook-diciembre', ['page' => '123', 'confirm' => '1'])->assertSessionHasNoErrors();
        }
        $this->assertSame(19, DB::table('social_posts')->where('delivery', 'En cola')->count());
        $this->post('/empresa/1/medir/1', ['status' => 'Publicada', 'actual' => '2026-12-24T08:04', 'likes' => 7, 'comments' => 2])->assertSessionHasNoErrors();
        // Una medición manual no confirma una entrega de Meta.
        $this->assertSame(0,(new December)->stats(DB::table('social_posts')->get())['Instagram']['published']);
        DB::table('social_posts')->where('id',1)->update(['delivery'=>'Publicada']);
        $s = (new December)->stats(DB::table('social_posts')->get());
        $this->assertSame(1, $s['Instagram']['ontime']);
        $this->assertSame(9, $s['Instagram']['interactions']);
        $this->assertSame(0, $s['TikTok']['samples']);
        Http::assertNothingSent();
    }

    public function test_rejects_foreign_and_changed_campaign(): void
    {
        DB::table('social_posts')->where('id', 10)->update(['body' => 'Otro texto']);
        $this->post('/empresa/1/replicar')->assertSessionHasErrors('copy');
        $this->assertDatabaseCount('social_posts', 20);
        $this->assertCount(20, Storage::disk('local')->allFiles());
        $this->actingAs(User::factory()->create())->post('/empresa/1/replicar')->assertNotFound();
    }

    public function test_twenty_pending_survive_repeated_authorization_and_audit(): void
    {
        $this->post('/empresa/1/replicar')->assertSessionHasNoErrors();
        DB::table('meta_pages')->insert(['brand_id' => 1, 'page' => '123', 'secret' => Crypt::encryptString('fake'), 'name' => 'Demo']);
        config(['delivery.live' => true]);
        $send = fn () => $this->post('/empresa/1/facebook-diciembre', ['page' => '123', 'confirm' => '1'])->assertSessionHasNoErrors();
        $send();
        $before = DB::table('social_posts')->where('delivery', 'En cola')->orderBy('slot')->pluck('nonce', 'slot')->all();
        $this->assertCount(20, $before);
        $send();
        $this->artisan('chell:revisar')->assertSuccessful();
        $this->assertSame($before, DB::table('social_posts')->where('delivery', 'En cola')->orderBy('slot')->pluck('nonce', 'slot')->all());
        $this->get('/empresa/1?page=campana')->assertOk()->assertSee('En cola · 20');
        Http::assertNothingSent();
    }
}
