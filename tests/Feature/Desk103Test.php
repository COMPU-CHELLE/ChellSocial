<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\{Centro,Platform};
use App\Http\Controllers\PlannerController;
use Illuminate\Support\Facades\DB;
class Desk103Test extends \Tests\TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_automatic_copies_are_opt_in(){
        $s=User::factory()->create(["password"=>"support-password-103"]);
        config(["studio.superuser"=>$s->id]);
        $this->actingAs($s)->post("/soporte/copias-diarias",["current_password"=>"support-password-103","keep"=>3])->assertSessionHas("notice");
        \App\Services\Auto103::run();
        $ids=Platform::get("automatic103");
        $this->assertCount(1,$ids);
        $file=\App\Services\Snapshot30::folder()."/".$ids[0].".chell";
        $this->assertFileExists($file);
        unlink($file);
        Platform::put("auto103",["keep"=>0]);
        \App\Services\Auto103::run();
        $this->assertSame($ids,Platform::get("automatic103"));
    }
    public function test_balance_grace_and_manual_hold()
    {
        [$s,$a]=User::factory()->count(2)->create();
        config(['studio.superuser'=>$s->id]);
        PlannerController::newBrand($a->id,'Empresa');
        $day=now('America/Bogota')->toImmutable();
        $due=$day->addDays(1)->toDateString();
        $renew=$day->addDays(31)->toDateString();
        DB::table('brands')->where('id',1)->update(['paid_until'=>$due,'suspended'=>true]);
        $code=(string)\Illuminate\Support\Str::uuid();
        $charge=compact('code','due','renew')+['gross'=>100000,'discount'=>10,'grace'=>3,'confirm'=>1];
        $this->actingAs($a)->post('/soporte/cartera/1',$charge)->assertForbidden();
        $this->actingAs($s)->post('/soporte/cartera/1',$charge)->assertSessionHas('notice');
        $this->assertDatabaseHas('brands',['id'=>1,'paid_until'=>$day->addDays(4)->toDateString()]);
        $this->get('/soporte?page=admin&section=billing')->assertOk()->assertSee('90.000');
        $pay=fn($amount)=>$this->post('/soporte/pagos/registrar',['brand'=>1,'charge'=>$code,'method'=>'Efectivo','day'=>$day->toDateString(),'receipt'=>(string)\Illuminate\Support\Str::uuid(),'amount'=>$amount,'confirmed'=>1]);
        $pay(20000)->assertSessionHas('notice');
        $pay(70001)->assertSessionHasErrors('amount');
        $this->assertEquals(70000,(new Centro(1))->rows('charge105')->first()['balance']);
        $pay(70000)->assertSessionHas('notice');
        $this->assertDatabaseHas('brands',['id'=>1,'paid_until'=>$renew,'suspended'=>true]);
        $this->assertEquals(0,(new Centro(1))->rows('charge105')->first()['balance']);
    }

    public function test_company_boundary_and_thread()
    {
        [$s,$a,$b]=User::factory()->count(3)->create();
        config(['studio.superuser'=>$s->id]);
        PlannerController::newBrand($a->id,'Uno');
        PlannerController::newBrand($b->id,'Dos');
        $this->actingAs($a)->post('/ayuda/1',['action'=>'create','image'=>\Illuminate\Http\UploadedFile::fake()->createWithContent('prueba.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=')),'priority'=>'Alta','subject'=>'SoloUno','text'=>'Consulta'])->assertSessionHas('notice');
        $key=(new Centro(1))->rows('ticket103')->keys()->first();
        $this->get('/ayuda')->assertOk()->assertSee('SoloUno');
        $reply=['action'=>'reply','ticket'=>$key,'text'=>'Revisado'];
        $file=(new Centro(1))->rows('attach103')->keys()->first();
        $this->get("/adjunto/1/$file")->assertOk();
        $this->actingAs($b)->get("/adjunto/1/$file")->assertForbidden();
        $this->actingAs($b)->get('/ayuda?company=1')->assertOk()->assertDontSee('SoloUno');
        $this->post('/ayuda/1',$reply)->assertForbidden();
        $this->post('/ayuda/2',$reply)->assertNotFound();
        $this->actingAs($s)->get('/ayuda')->assertSee('SoloUno');
        $this->get('/ayuda?priority=Normal')->assertDontSee('SoloUno');
        $this->get('/ayuda?q=solouno')->assertSee('SoloUno');
        $this->assertDatabaseHas('cs_centro',['kind'=>'toSupport105','brand_id'=>1]);
        $this->post('/ayuda/1',$reply)->assertSessionHas('notice');
        $this->assertDatabaseHas('cs_centro',['kind'=>'toAdmin105','brand_id'=>1]);
        $this->actingAs($a)->get('/ayuda')->assertSee('Revisado');
        $this->post('/ayuda/1',['action'=>'close']+$reply)->assertSessionHas('notice');
        $this->post('/ayuda/1',$reply)->assertStatus(409);
        $this->post('/ayuda/1',['action'=>'reopen']+$reply)->assertSessionHas('notice');
        $ref=(string)\Illuminate\Support\Str::uuid();
        $this->actingAs($s)->post('/soporte/pagos/registrar',['brand'=>1,'method'=>'Efectivo','amount'=>12345,'receipt'=>$ref,'day'=>now('America/Bogota')->toDateString(),'confirmed'=>1])->assertSessionHas('notice');
        $this->get('/soporte')->assertOk()->assertSee('12.345');
        $this->actingAs($a)->get("/recibo/1/$ref")->assertOk()->assertSee('12.345');
        $this->actingAs($b)->get("/recibo/1/$ref")->assertForbidden();
        Platform::put('plan.'.DB::table('brands')->value('plan'),['off'=>['campana']]);
        $this->get('/empresa/2?page=campana')->assertForbidden();
        $this->post('/empresa/2/campanas')->assertForbidden();
    }
}
