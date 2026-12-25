<?php

namespace App\Http\Controllers;
use App\Services\Platform;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function submit(Request $r, string $mode)
    {
        abort_if($mode === 'register' && ! Platform::registration(), 403);
        abort_unless(in_array($mode, ['login', 'register', 'forgot', 'reset']), 404);
        $r->validate(['email' => 'required|email|max:254']);
        $r->merge(['email' => strtolower($r->email)]);
        if ($mode === 'forgot') {
            try { Password::sendResetLink($r->only('email')); } catch (\Throwable) { \Illuminate\Support\Facades\Log::warning("Fallo de entrega de recuperación de acceso."); }

            return back()->with('notice', 'Si la cuenta existe, recibirás un enlace de recuperación.');
        }
        if ($mode === 'login') {
            $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
            if (! Auth::attempt($credentials)) {
                return back()->withErrors(['email' => 'Correo o contraseña incorrectos.']);
            }
        } else {
            $r->validate(['password' => 'required|string|min:12|max:72|confirmed']);
            if ($mode === 'reset') {
                $r->validate(['token' => 'required|string']);
                $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
                    $user->password = $password;
                    $user->setRememberToken(Str::random(60));
                    $user->save();
                    if (config('session.driver') === 'database') {
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                    }
                    event(new PasswordReset($user));
                });

                return $status === Password::PASSWORD_RESET ? redirect('/')->with('notice', 'Contraseña actualizada.') : back()->withErrors(['token' => 'Enlace inválido o vencido.']);
            }
            $r->validate(['name' => 'required|string|max:100', 'email' => 'unique:users,email', 'company' => 'required|string|max:90']);
            $user = DB::transaction(function () use ($r) {
                $u = User::create($r->only('name', 'email', 'password'));
                PlannerController::newBrand($u->id, $r->company);

                return $u;
            });
            Auth::login($user);
        }
        $r->session()->regenerate();

        return redirect('/dashboard');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }
}
