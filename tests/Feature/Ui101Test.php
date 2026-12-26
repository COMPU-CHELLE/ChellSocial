<?php
namespace Tests\Feature;
use App\Models\User;
use App\Http\Controllers\PlannerController;
use Illuminate\Support\Facades\DB;

class Ui101Test extends \Tests\TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;
    public function test_panels_and_campaign(){
        $s=User::factory()->create(['name'=>'Soporte']);
        $a=User::factory()->create(['name'=>'Administrador']);
        config(['studio.superuser'=>$s->id]);
        PlannerController::newBrand($a->id,'COMPUCHELLE');
        $this->actingAs($s)->get('/soporte')->assertOk()->assertSee('Pagos recibidos');
        $this->get('/soporte?page=admin')->assertOk()->assertSee('data-show="billing"',false);
        $this->actingAs($a)->get('/empresa/1')->assertOk()->assertSeeInOrder(['Publicaciones confirmadas','Comparación por red']);
        $this->get('/empresa/1?page=ia')->assertOk()->assertDontSee('CHELL_IMAGE_MODEL')->assertDontSee('archivo .env');
        $this->get('/empresa/1?page=campana')->assertOk()->assertDontSee('Campaña de diciembre');
        $v=['name'=>'Lanzamiento','start'=>'2035-01-31','time'=>'09:00','count'=>2,'interval'=>2,'channels'=>['Facebook','Instagram'],'body'=>'{red} {numero}'];
        $this->post('/empresa/1/campanas',$v)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('social_posts',4);
        $this->assertDatabaseHas('social_posts',['slot'=>'2035-02-02 09:00:00','body'=>'Instagram 2','state'=>'Borrador','delivery'=>null]);
        $this->get('/empresa/1?page=campana')->assertOk()->assertSee('Lanzamiento');
        $code=DB::table('cs_centro')->where('kind','campaign101')->value('code');
        $this->get('/empresa/1/centro/analisis?campaign='.$code)->assertOk()->assertSee('Lanzamiento');
        $this->post('/empresa/1/campanas',['channels'=>['TikTok','Instagram']]+$v)->assertSessionHasErrors('time');
        $this->assertDatabaseCount('social_posts',4);
        $other=User::factory()->create();
        PlannerController::newBrand($other->id,'Otra');
        $this->actingAs($other)->post('/empresa/1/campanas',$v)->assertNotFound();
        $this->get('/empresa/2/centro/informes?campaign='.$code)->assertSessionHasErrors('campaign');
        $this->get('/empresa/2?page=campana')->assertDontSee('Lanzamiento</h2>',false);
    }
}
