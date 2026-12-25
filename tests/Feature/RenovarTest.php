<?php

namespace Tests\Feature;

use App\Http\Controllers\PlannerController;
use App\Models\User;
use App\Services\LinkedChannel;
use App\Services\SocialKeys;
use App\Services\VideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RenovarTest extends TestCase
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

    private function queue($net, $id)
    {
        DB::table('social_posts')->insert(['brand_id' => 1, 'network' => $net, 'body' => 'test', 'state' => 'Planificada', 'slot' => now()->addDay(), 'delivery' => 'En cola', 'destination' => $id]);
    }

    public function test_tiktok()
    {
        $this->exerciseVideo('TikTok');
    }

    public function test_youtube()
    {
        $this->exerciseVideo('YouTube');
    }

    private function exerciseVideo($net)
    {
        SocialKeys::save(1, $net, ['id' => 'mock', 'secret' => 'secret']);
        $name = 'channel1';
        Http::fake(function ($r) use (&$name, $net) {
            if (str_contains($r->url(), 'token')) {
                return Http::response(['access_token' => 'new', 'refresh_token' => 'newrefresh', 'open_id' => 'abc', 'scope' => $net === 'TikTok' ? 'video.publish' : 'https://www.googleapis.com/auth/youtube.upload']);
            }
            if (str_contains($r->url(), 'creator_info')) {
                return Http::response(['data' => ['creator_username' => $name, 'privacy_level_options' => ['SELF_ONLY']]]);
            }
            if (str_contains($r->url(), 'youtube/v3/channels')) {
                return Http::response(['items' => [['id' => $name, 'snippet' => ['title' => 'title']]]]);
            }
            throw new \Exception;
        });
        (new VideoService)->connect(1, $net, 'old');
        $this->queue($net, $name);
        $original = DB::table('social_posts')->first();
        $url = '/empresa/1/canal/'.$net;
        $this->post($url, ['forget' => 1])->assertRedirect()->assertSessionHasErrors('network');
        $this->post($url)->assertRedirect();
        $state = session("link.$net.state");
        $this->assertNotEmpty($state);
        $name = 'other';
        $this->get("/canales/$net/regreso?code=fake&state=$state")->assertSessionHasErrors('network');
        $this->assertSame('old', Crypt::decryptString(VideoService::channel(1, $net)->secret));
        $name = 'channel1';
        $this->post($url)->assertRedirect();
        $state = session("link.$net.state");
        $this->get("/canales/$net/regreso?code=fake&state=$state")->assertSessionHas('notice');
        $this->assertSame('new', Crypt::decryptString(VideoService::channel(1, $net)->secret));
        $this->assertEquals($original, DB::table('social_posts')->first());
    }

    public function test_meta()
    {
        SocialKeys::save(1, 'Facebook', ['id' => '123', 'secret' => 'secret', 'config' => null]);
        SocialKeys::save(1, 'Instagram', ['page' => '321', 'ig' => '322', 'secret' => 'ig']);
        DB::table('meta_pages')->insert(['brand_id' => 1, 'page' => '321', 'instagram' => '322', 'name' => 'P', 'secret' => Crypt::encryptString('old')]);
        $this->queue('Facebook', '321');
        $this->queue('Instagram', '322');
        $ig = '999';
        Http::fake(function ($r) use (&$ig) {
            return Http::response(['access_token' => 'fresh', 'id' => str_contains($r->url(), '/322?') ? '322' : '321', 'name' => 'P', 'instagram_business_account' => ['id' => $ig], 'username' => 'demo']);
        });
        $run = function () {
            $this->post('/empresa/1/facebook', ['page' => '321'])->assertRedirect();

            return $this->get('/facebook/regreso?code=fake&state='.session('facebook.oauth.state'));
        };
        $run()->assertSessionHasErrors('facebook');
        $this->assertSame('old', Crypt::decryptString(DB::table('meta_pages')->value('secret')));
        $ig = '322';
        $run()->assertSessionHas('notice');
        $this->assertSame('fresh', Crypt::decryptString(DB::table('meta_pages')->value('secret')));
        $this->assertSame('ig', SocialKeys::read(1, 'Instagram')['secret']);
        $this->post('/empresa/1/conexion/Instagram', ['mode' => 'page', 'page_token' => 'freshIG'])->assertForbidden();
        $this->post('/empresa/1/conexion/Instagram', ['mode'=>'page'])->assertSessionHas('notice');
        $this->assertSame('fresh', SocialKeys::read(1, 'Instagram')['secret']);
        $this->assertEquals(2, DB::table('social_posts')->where('delivery', 'En cola')->count());
    }

    public function test_linkedin()
    {
        \App\Services\Platform::put('oauth.LinkedIn',['id'=>'abc','secret'=>'notreal']);
        $li = new LinkedChannel(1);
        $li->put('linkedin', 'active', ['account' => 'urn:li:person:profile', 'token' => 'old']);
        $this->queue('LinkedIn', 'urn:li:person:profile');
        Http::fake(['*/accessToken' => Http::response(['access_token' => 'new', 'expires_in' => 8000]), '*/userinfo' => Http::response(['sub' => 'profile'])]);
        $this->post('/empresa/1/linkedin', [])->assertRedirect();
        $this->get('/linkedin/regreso?code=mock&state='.session('li.oauth.state'))->assertSessionHas('notice');
        $this->assertSame('new',$li->active()['token']);
    }
}
