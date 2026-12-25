<?php

namespace App\Http\Controllers;

use App\Services\Platform;
use App\Services\Renewal;
use App\Services\SocialKeys;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlatformController extends Controller
{
    public function save(Request $r, string $action)
    {
        abort_unless(auth()->id() === config('studio.superuser'), 403);
        try {
            switch ($action) {
                case 'services':
                    return \App\Services\Integrations::manage($r);
                case 'access':
                    $v = $r->validate(['open' => 'required|boolean', 'days' => 'required|integer|min:0|max:365']);
                    Platform::put('access', ['open' => (bool) $v['open'], 'days' => (int) $v['days']]);
                    break;
                case 'plan':
                    $v = $r->validate(['plan' => ['required', Rule::in(Platform::PLANS)], 'mb'=>'nullable|integer|min:0|max:1000000','seats' => 'required|integer|min:0|max:9999', 'channels' => 'required|integer|min:0|max:5']);
                    Platform::put('plan.'.$v['plan'], ['mb'=>(int)($v['mb']??0),'ai'=>$r->boolean('ai'),'seats' => (int) $v['seats'], 'channels' => (int) $v['channels']]);
                    break;
                case 'member':
                    $v = $r->validate(['brand' => 'required|integer|exists:brands,id', 'email' => 'required|email|exists:users,email', 'role' => 'required|in:Admin,Editor,Lectura,Retirar']);
                    Platform::member($v['brand'], DB::table('users')->where('email', $v['email'])->value('id'), $v['role']);
                    break;
                case 'keys':
                    $secret = $r->input('password');
                    $r->request->remove('password');
                    $v = $r->validate(['net' => ['required', Rule::in(Platform::NETS)], 'client' => ['nullable', 'string', 'regex:/^[a-zA-Z0-9._-]{2,255}$/D'], 'config_id' => 'nullable|digits_between:1,30', 'source' => 'nullable|integer']);
                    $net = $v['net'];
                    if (! empty($v['source'])) {
                        abort_unless($net !== 'LinkedIn' && DB::table('brand_members')->where(['user_id' => auth()->id(), 'brand_id' => $v['source'], 'role' => 'Admin'])->exists(), 403);
                        $keys = SocialKeys::read($v['source'], $net);
                    } else {
                        $keys = ['id' => $v['client'] ?? null, 'secret' => $secret, 'config' => $net === 'Facebook' ? ($v['config_id'] ?? null) : null];
                    }
                    if (empty($keys['id']) || ($net === 'Facebook' && ! ctype_digit($keys['id'])) || ! is_string($keys['secret'] ?? null) || ! preg_match('/^[!-~]{4,2048}$/D', $keys['secret'])) {
                        return back()->withErrors(['key' => 'Comprueba el identificador y la clave de la aplicación.']);
                    }
                    $prior = SocialKeys::read(0, $net);
                    if (filled($prior['id'] ?? null) && $prior['id'] !== $keys['id']) {
                        return back()->withErrors(['key' => 'Para proteger las conexiones, solo se admite renovar la misma aplicación global.']);
                    }
                    Platform::put('oauth.'.$net, ['id' => $keys['id'], 'secret' => $keys['secret'], 'config' => $keys['config'] ?? null]);
                    break;
                default: abort(404);
            }
        } catch (Renewal $e) {
            return back()->withErrors(['plan' => $e->getMessage()]);
        }

        return back()->with('notice','Configuración guardada. Se conservan las conexiones existentes.');
    }
}
