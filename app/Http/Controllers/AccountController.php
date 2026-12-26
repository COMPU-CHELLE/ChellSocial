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
        $r->session()->forget(['pick32','company32']);
        if ($mode === 'login') {
            $r->validate(['email'=>'required|string|max:254','password'=>'required|string']);
            $code = strtoupper(trim($r->email));
            if (in_array($code,['SOPORTE','ADMIN'],true)) {
                $owner = (int)config('studio.superuser');
                $id = $owner;
                if ($code === 'ADMIN') {
                    $admins=DB::table('brand_members')->where('role','Admin')->where('user_id','<>',$owner);
                    $hint=(int)$r->cookie('admin32',0);
                    $ids=(clone $admins)->distinct()->limit(2)->pluck('user_id');
                    $id=$ids->count()===1 ? $ids->first() : ($hint && $admins->where('user_id',$hint)->exists() ? $hint : 0);
                }
                $target = $id ? User::find($id) : null;
                if (!$target || $target->code !== $code)
                    return back()->withErrors(['email'=>'Revisa tus datos o inicia sesión con tu correo.']);
                $r->merge(['email'=>$target->email]);
            }
        }
        $r->validate(['email' => 'required|email|max:254']);
        $r->merge(['email' => strtolower($r->email)]);
        if ($mode === 'forgot') {
            try { Password::sendResetLink($r->only('email')); } catch (\Throwable) { \Illuminate\Support\Facades\Log::warning("Fallo de entrega de recuperación de acceso."); }

            return back()->with('notice', 'Si la cuenta existe, recibirás un enlace de recuperación.');
        }
        if ($mode === 'login') {
            $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
            if (! Auth::validate($credentials)) {
                if(config('studio.superuser')&&\App\Models\User::whereKey(config('studio.superuser'))->where('email',$r->email)->exists()&&\Illuminate\Support\Facades\Cache::add('login31.failed',true,60))
                    \App\Services\Security31::alert('Acceso fallido a la cuenta de Soporte.');
                return back()->withErrors(['email' => 'Verifica tus datos. Si usaste ADMIN, prueba con tu correo.']);
            }
            $account=Auth::guard()->getLastAttempted();
            if ($account->id !== config('studio.superuser')) {
                $options=$this->options($account->id);
                if ($options->count()>1) {
                    $r->session()->regenerate();
                    $r->session()->put('pick32',[$account->id,hash_hmac('sha256',$account->getAuthPassword(),config('app.key')),time()+180]);
                    return redirect('/elegir-empresa');
                }
                if ($options->count()) $r->session()->put('company32',(int)$options->first()->id);
            }
            return $this->finish($r,$account);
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
        $r->session()->forget(['passed31','setup31']);
        $r->session()->regenerate();

        return redirect('/dashboard');
    }

    private function options(int $uid)
    {
        return DB::table('brands')->join('brand_members','brands.id','=','brand_members.brand_id')
            ->where('user_id',$uid)->orderBy('brands.name')->get(['brands.id','brands.name']);
    }

    public function choose(Request $r)
    {
        [$uid,$password,$expiry]=$r->session()->get('pick32',[0,'',0]);
        $user=$expiry>time()?User::find($uid):null;
        if (!$user || $uid===config('studio.superuser') || !hash_equals($password,hash_hmac('sha256',$user->getAuthPassword(),config('app.key')))) {
            $r->session()->forget('pick32');
            return redirect('/ingresar')->withErrors(['email'=>'Vuelve a iniciar sesión.']);
        }
        $options=$this->options($uid);
        if ($r->isMethod('get')) return response()->view('choose32',compact('options'))->header('Cache-Control','no-store, private');
        $r->validate(['company'=>'required|integer|min:1']);
        $id=$r->integer('company');
        abort_unless($options->contains('id',$id),403);
        $r->session()->put('company32',$id);
        return $this->finish($r,$user);
    }

    private function finish(Request $r,User $user)
    {
        $r->session()->forget(['pick32','passed31','setup31']);
        Auth::login($user);
        $log='login100.'.$user->id;
        Platform::put($log,array_slice(array_merge([['at'=>now('America/Bogota')->format('d/m/Y H:i'),'device'=>mb_substr((string)$r->userAgent(),0,120)]],Platform::get($log)),0,20));
        $r->session()->regenerate();
        $response=redirect('/dashboard');
        if ($user->code==='ADMIN') $response->cookie('admin32',(string)$user->id,43200,'/',null,$r->isSecure(),true,false,'lax');
        return $response;
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }
}
