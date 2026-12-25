<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\Platform;
use App\Services\Pro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $this->actingAs($user);
        PlannerController::newBrand($user->id, 'Demo');
        PlannerController::newBrand(User::factory()->create()->id, 'Externa');
        $this->travelTo(now()->setDate(2027, 3, 1)->setTime(16, 0));
    }

    public function test_views_and_membership()
    {
        foreach (['pro/salud', 'pro/crm', '?page=inicio', '?page=ia', '?page=agenda&new=1', 'centro/informes'] as $end) {
            $this->get('/empresa/1'.($end[0] === '?' ? '' : '/').$end)->assertOk();
        }
        $this->get('/empresa/2/pro/crm')->assertNotFound();
        DB::table('brand_members')->where('brand_id', 1)->update(['role' => 'Lectura']);
        $this->get('/empresa/1/pro/crm')->assertForbidden();
        $this->get('/empresa/1/pro/salud')->assertForbidden();
        $this->post('/empresa/1/pro/excel')->assertForbidden();
    }

    public function test_crm()
    {
        $c = new Pro(1);
        $c->ingest('Facebook', 'Mensaje', '12', '12', 'Eva', 'Info', now()->toIso8601String(), 'm', '55');
        $key = $c->threads()->keys()->first();
        $this->post('/empresa/1/pro/crm', ['code' => $key, 'name' => 'Eva', 'stage' => 'Cotizado', 'net' => 'Facebook', 'amount' => 120000, 'due' => '2027-02-26'])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/empresa/1/pro/crm?contact='.$key)->assertOk()->assertSee('Eva')->assertSee('120.000');
        $this->get('/empresa/1/avisos')->assertJsonPath('reminders.0.network', 'CRM');
        $this->assertSame(1, $c->dashboard(true)['due']);
        $this->assertTrue($c->query('activity')->exists());
        $this->assertSame(0, (new Pro(2))->leads()->count());
        $this->get('/empresa/1/centro/bandeja')->assertOk()->assertSee('Abrir ficha CRM');
    }

    public function test_calendar()
    {
        $p = new Pro(1);
        $old = '2027-03-03 08:30:00';
        $id = $p->postsAll()->insertGetId(['brand_id' => 1, 'slot' => $old, 'body' => 'Mensaje', 'network' => 'Facebook', 'state' => 'Planificada']);
        $args = ['id' => $id, 'original' => $old, 'slot' => '2027-03-04T08:30'];
        $this->post('/empresa/1/pro/copy', $args)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('social_posts', ['state' => 'Borrador', 'slot' => '2027-03-04 08:30:00', 'delivery' => null]);
        $this->post('/empresa/1/pro/move', $args)->assertSessionHasErrors('pro');
        $args['slot'] = '2027-03-05T09:10';
        $this->post('/empresa/1/pro/move', $args)->assertRedirect();
        $this->assertDatabaseHas('social_posts', ['id' => $id, 'slot' => '2027-03-05 09:10:00']);
        $p->postsAll()->update(['delivery' => 'En cola']);
        $args['original'] = '2027-03-05 09:10:00';
        $args['slot'] = '2027-03-06T09:10';
        $this->post('/empresa/1/pro/move', $args)->assertSessionHasErrors('pro');
    }

    public function test_import()
    {
        $file = tempnam(sys_get_temp_dir(), 'cs');
        $zip = new \ZipArchive;
        $zip->open($file, \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet><sheetData><row/><row><c r="A2"><v>2027-05-15 08:00</v></c><c r="B2"><v>Facebook</v></c><c r="C2"><v>Buen día</v></c></row></sheetData></worksheet>');
        $zip->close();
        $this->post('/empresa/1/pro/excel', ['book' => new UploadedFile($file, 'Demo.xlsx', null, null, true)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('social_posts', ['body' => 'Buen día', 'state' => 'Borrador']);
        unlink($file);
    }

    public function test_monthly_and_sync()
    {
        $p = new Pro(1);
        $p->syncMark('Facebook', 'Bandeja', false);
        $p->syncMark('Facebook', 'Bandeja', true);
        $this->get('/empresa/1/pro/salud')->assertOk()->assertSee('consulta fallida');
        $this->post('/empresa/1/pro/salud', ['mail' => 1, 'tone' => 'cálido'])->assertSessionHasNoErrors();
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $p->monthly();
        $p->monthly();
        $this->assertSame('Aceptado por correo', $p->rows('mailLog')->get('2027-02')['state']);
        $this->assertSame(1, $p->query('mailLog')->count());
    }

    public function test_attachments()
    {
        $this->travelBack();
        config(['delivery.version' => 'v27.0', 'delivery.live' => true]);
        Storage::fake('local');
        $p = new Pro(1);
        DB::table('meta_pages')->insert(['brand_id' => 1, 'page' => '55', 'name' => 'FB', 'secret' => Crypt::encryptString('fake')]);
        $m = ['id' => 'hi', 'from' => ['id' => '88', 'name' => 'Abc'], 'created_time' => now()->toIso8601String(), 'attachments' => ['data' => [['image_data' => ['url' => 'https://cdn.fbcdn.net/sample.jpg']]]]];
        Http::fake(['*/conversations*' => Http::response(['data' => [['messages' => ['data' => [$m]]]]]), '*/messages' => Http::response(['message_id' => 'ok'])]);
        $p->pull('Facebook', 'Mensaje', null);
        $key = $p->threads()->keys()->first();
        $this->get('/empresa/1/centro/bandeja')->assertOk()->assertSee('sample.jpg');
        $this->post('/empresa/1/centro/bandeja', ['thread' => $key, 'action' => 'reply', 'confirm' => 1, 'photo' => UploadedFile::fake()->image('p.png')])->assertSessionHasNoErrors();
        $id = $p->threads()->first()['items']->firstWhere('mode', 'reply')['photoId'];
        $this->get('/empresa/1/foto/'.$id)->assertOk();
        $this->get('/media/temporal/1/'.$id)->assertForbidden();
        $this->get('/empresa/2/foto/'.$id)->assertForbidden();
    }

    public function test_ideas()
    {
        config(['chell.key' => 'fake', 'chell.model' => 'fake']);
        $v = ['net' => 'Facebook', 'task' => 'Hashtags', 'month' => '2027-04', 'brief' => 'audiencia'];
        $this->post('/empresa/1/pro/ideas', $v)->assertForbidden();
        Platform::put('plan.Local', ['ai' => true]);
        Http::fake(['*/responses' => Http::response(['output' => [['content' => [['type' => 'output_text', 'text' => '#demo']]]]])]);
        $this->post('/empresa/1/pro/ideas', $v)->assertSessionHasNoErrors();
        $this->get('/empresa/1?page=ia')->assertOk()->assertSee('#demo');
        $this->assertDatabaseCount('social_posts', 0);
    }

    public function test_template_roundtrip()
    {
        $res = $this->get('/empresa/1/pro/plantilla')->assertOk();
        $path = $res->baseResponse->getFile()->getPathname();
        $this->post('/empresa/1/pro/excel', ['book' => new UploadedFile($path, 'Plantilla.xlsx', null, null, true)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('social_posts', ['network' => 'Facebook', 'state' => 'Borrador']);
        unlink($path);
        $this->get('/avisos/tono.wav')->assertOk()->assertHeader('Content-Type', 'audio/wav');
    }

    public function test_quota()
    {
        Storage::fake('local');
        Platform::put('plan.Local', ['mb' => 1]);
        $this->post('/empresa/1/upload',['file' => UploadedFile::fake()->image('image.png')->size(1300)])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('brand_files',0);
    }
}
