<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BrandClock;
use App\Services\Platform;
use App\Services\Renewal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class Team21Controller extends Controller
{
    public function photo(Request $r)
    {
        $path = storage_path('app/private/perfil/'.auth()->id().'.jpg');
        if ($r->isMethod('get')) {
            abort_unless(is_file($path), 404);

            return response()->file($path, ['Cache-Control' => 'private, no-store']);
        }
        if ($r->boolean('remove')) {
            File::delete($path);

            return back()->with('notice', 'Foto retirada.');
        }
        $r->validate(['foto' => 'required|file|mimes:jpg,jpeg,png|max:2048|dimensions:max_width=3000,max_height=3000']);
        if (! function_exists('imagecreatefromstring')) {
            return back()->withErrors(['foto' => 'Activa GD en PHP.']);
        }
        $img = @imagecreatefromstring(file_get_contents($r->file('foto')->path()));
        abort_unless($img, 422);
        $w = imagesx($img);
        $h = imagesy($img);
        $s = min($w, $h);
        $thumb = imagecreatetruecolor(256, 256);
        imagecopyresampled($thumb, $img, 0, 0, intdiv($w - $s, 2), intdiv($h - $s, 2), 256, 256, $s, $s);
        File::ensureDirectoryExists(dirname($path), 0750);
        ob_start();
        imagejpeg($thumb, null, 86);
        $data = ob_get_clean();
        abort_unless($data, 500);
        File::replace($path, $data);

        return back()->with('notice', 'Foto actualizada.');
    }

    private function company($brand, $owner)
    {
        $b = DB::table('brands')->where('id', $brand)->first();
        abort_unless($b && ! $b->suspended && (! $b->paid_until || $b->paid_until >= now(BrandClock::zone($brand))->toDateString()) && DB::table('brand_members')->where(['brand_id' => $brand, 'user_id' => $owner, 'role' => 'Admin'])->exists(), 403);

        return $b;
    }

    public function invite(Request $r, int $brand)
    {
        $owner = auth()->id();
        $b = $this->company($brand, $owner);
        $r->validate(['email' => 'required|email|max:254', 'role' => 'required|in:Lectura,Editor']);
        $email = strtolower($r->email);
        $role = $r->role;
        if (config('mail.default') !== 'smtp') {
            return back()->withErrors(['email' => 'Configura SMTP antes de invitar.']);
        }
        $key = Str::random(60);
        $url = rtrim(config('app.url'), '/').'/invitacion/'.$key;
        $index = 'team21:'.hash('sha256', $key);
        if (! Cache::put($index, compact('email', 'role', 'owner', 'brand'), now()->addHours(48))) {
            abort(503);
        }
        try {
            Mail::raw("Te invitan a {$b->name} en ChellSocial con acceso $role. Abre este enlace en las próximas 48 horas para aceptar. Si no reconoces la invitación, ignórala.\n$url", fn ($m) => $m->to($email)->subject('Invitación a ChellSocial'));
        } catch (\Throwable) {
            Cache::forget($index);

            return back()->withErrors(['email' => 'No se pudo enviar. Revisa el correo saliente.']);
        }

        return back()->with('notice', 'Invitación enviada.');
    }

    public function accept(Request $r, string $key)
    {
        $index = 'team21:'.hash('sha256', $key);
        $v = Cache::get($index);
        abort_unless($v, 410);
        $b = $this->company($v['brand'], $v['owner']);
        $u = User::where('email', $v['email'])->first();
        if ($r->isMethod('get')) {
            return response()->view('pro.invite', ['company' => $b->name, 'role' => $v['role'], 'existing' => (bool) $u])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
        }
        if ($u) {
            abort_unless(auth()->id() === $u->id, 403);
        } else {
            abort_if(auth()->check(), 403);
            $r->validate(['name' => 'required|string|max:100', 'password' => 'required|string|min:12|max:72|confirmed']);
        }
        try {
            $person = DB::transaction(function () use ($index, $v, $r, $u) {
                Renewal::lock($v['brand']);
                abort_unless(Cache::get($index) === $v, 410);
                $this->company($v['brand'], $v['owner']);
                $person = $u ?? User::create(['name' => $r->name, 'email' => $v['email'], 'password' => $r->password]);
                abort_if(DB::table('brand_members')->where(['user_id' => $person->id, 'brand_id' => $v['brand']])->exists(), 409);
                Platform::member($v['brand'], $person->id, $v['role']);

                return $person;
            });
        } catch (Renewal $e) {
            return back()->withErrors(['role' => $e->getMessage()]);
        }
        Cache::forget($index);
        if (! $u) {
            Auth::login($person);
            $r->session()->regenerate();
        }

        return redirect('/empresa/'.$v['brand'])->with('notice','Invitación aceptada.');
    }
}
