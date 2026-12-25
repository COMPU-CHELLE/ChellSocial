<?php

namespace App\Http\Controllers;

use App\Services\ChannelAuth;
use App\Services\Renewal;
use App\Services\VideoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChannelController extends Controller
{
    private function check(int $brand, string $net): void
    {
        abort_unless(in_array($net, VideoService::NETWORKS, true) && DB::table('brand_members')->where(['brand_id' => $brand, 'user_id' => auth()->id(), 'role' => 'Admin'])->exists(), 403);
    }

    public function start(Request $r, int $brand, string $net, ChannelAuth $oauth)
    {
        $this->check($brand, $net);
        if ($r->boolean('forget')) {
            try {
                DB::transaction(function () use ($brand, $net) {
                    Renewal::lock($brand);
                    Renewal::check($brand, $net, null, null);
                    DB::table('channels')->where(['brand_id' => $brand, 'network' => $net])->delete();
                });
            } catch (Renewal $e) {
                return back()->withErrors(['network' => $e->getMessage()]);
            }
            $r->session()->forget("link.$net");

            return back()->with('notice', 'Acceso local eliminado. Revoca el permiso en la plataforma si corresponde.');
        }
        abort_unless($oauth::ready($net, $brand), 422);
        $old = VideoService::channel($brand, $net);
        $legacy = false;
        if ($net === 'TikTok' && $old && empty(json_decode($old->options, true)['open_id']) && Renewal::jobs($brand, $net)->exists()) {
            try {
                $legacy = (new VideoService)->identify($net, ChannelAuth::token($old))[0] === $old->account;
            } catch (\Throwable) {
            }
            if (! $legacy) {
                return back()->withErrors(['network' => 'No pudimos verificar la cuenta anterior de TikTok. Reintenta más tarde. La cola se conserva.']);
            }
        }
        $state = Str::random(48);
        $r->session()->put("link.$net", ['expected' => $old?->account, 'legacy' => $legacy, 'brand' => $brand, 'user' => auth()->id(), 'until' => time() + 600, 'state' => $state]);

        return redirect()->away($oauth->start($net, $state, $brand, $net === 'TikTok' && $r->boolean('metrics')));
    }

    public function finish(Request $r, string $net, ChannelAuth $oauth, VideoService $video)
    {
        abort_unless(in_array($net, VideoService::NETWORKS, true), 404);
        $job = $r->session()->pull("link.$net");
        abort_unless($job && $job['user'] === auth()->id() && $job['until'] >= time() && is_string($r->state) && hash_equals($job['state'], $r->state), 403);
        $brand = $job['brand'];
        $this->check($brand, $net);
        $to = redirect()->route('brand', [$brand, 'page' => 'redes']);
        try {
            if (! $r->filled('code')) {
                throw new \RuntimeException;
            }
            $res = $oauth->exchange($net, $r->code, $brand);
            $name = $video->connect($brand, $net, $res['access_token'], $res, $job);

            return $to->with('notice', "Cuenta conectada: $name".($net==='YouTube' && !in_array('https://www.googleapis.com/auth/youtube.force-ssl',preg_split('/\s+/',trim($res['scope']??'')),true) ? ' · Permiso de comentarios sin confirmar. Revisa Redes sociales.' : ''));
        } catch (Renewal $e) {
            return $to->withErrors(['network' => $e->getMessage()]);
        } catch (\Throwable) {
            return $to->withErrors(['network' => 'No se conectó la cuenta. Verifica la autorización, los permisos y la URL de retorno.']);
        }
    }
}
