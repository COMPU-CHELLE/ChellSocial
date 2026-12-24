<?php

namespace App\Http\Controllers;

use App\Services\ChannelAuth;
use App\Services\VideoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChannelController extends Controller
{
    private function check(int $brand, string $net): void
    {
        abort_unless(in_array($net, VideoService::NETWORKS, true) && DB::table('brand_members')->where(['brand_id' => $brand, 'user_id' => auth()->id(), 'role' => 'Admin'])->exists(), 403);
        abort_if(DB::table('social_posts')->where(['brand_id' => $brand, 'network' => $net])->whereIn('delivery', ['En cola', 'Enviando', 'Esperando', 'Procesando'])->exists(), 409, 'Hay envíos pendientes. Cancela o espera su finalización.');
    }

    public function start(Request $r, int $brand, string $net, ChannelAuth $oauth)
    {
        $this->check($brand, $net);
        if ($r->boolean('forget')) {
            DB::table('channels')->where(['brand_id' => $brand, 'network' => $net])->delete();

            return back()->with('notice', 'Acceso local eliminado. Revoca el permiso en la plataforma si corresponde.');
        }
        abort_unless($oauth::ready($net,$brand), 422);
        $state = Str::random(48);
        $r->session()->put("link.$net", ['brand' => $brand, 'user' => auth()->id(), 'until' => time() + 600, 'state' => $state]);

        return redirect()->away($oauth->start($net, $state,$brand));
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
            $res = $oauth->exchange($net, $r->code,$brand);
            $name = $video->connect($brand, $net, $res['access_token'], $res);

            return $to->with('notice', "Cuenta conectada: $name");
        } catch (\Throwable) {
            return $to->withErrors(['network' => 'No se conectó la cuenta. Verifica la autorización, los permisos y la URL de retorno.']);
        }
    }
}
