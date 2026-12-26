<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;

final class Factor31
{
    public static function state():array
    {
        return Platform::get('factor31.'.auth()->id());
    }

    public static function base32(string $raw):string
    {
        $bits='';
        foreach(str_split($raw) as $c)$bits.=sprintf('%08b',ord($c));
        $out='';
        foreach(str_split($bits,5) as $chunk)$out.='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec(str_pad($chunk,5,'0'))];
        return $out;
    }

    public static function code(string $raw,int $step):string
    {
        $mac=hash_hmac('sha1',pack('N2',0,$step),$raw,true);
        $offset=ord($mac[19])&15;
        $value=unpack('N',substr($mac,$offset,4))[1]&0x7fffffff;
        return sprintf('%06d',$value%1000000);
    }

    public static function accept(array $state,string $code):bool
    {
        $step=intdiv(time(),30);
        foreach([$step,$step-1,$step+1] as $n){
            if(hash_equals(self::code(base64_decode($state['key']),$n),$code))
                return Cache::add('factor31:'.$state['id'].':'.$n,1,100);
        }
        return false;
    }

    public function handle($r,$next)
    {
        if(Access28::support()&&!$r->is('salir','segundo-factor')){
            $state=self::state();
            if($state&&$r->session()->get('passed31')!==$state['id'])return redirect('/segundo-factor');
        }
        if(auth()->check()&&$r->isMethod('post')&&$r->is('empresa/*','mi-foto'))Security31::media($r);
        return $next($r);
    }

    public function challenge(\Illuminate\Http\Request $r)
    {
        abort_unless(Access28::support(),403);
        $state=self::state();
        if($r->isMethod('get')){
            if(!$state)return redirect('/soporte');
            return response()->view('pro.factor31')->header('Cache-Control','no-store');
        }
        $r->validate(['otp'=>'required|digits:6']);
        $setup=empty($state);
        if($setup){
            $r->validate(['current_password'=>'required|current_password']);
            $state=$r->session()->get('setup31');
            abort_unless($state&&$state['expires']>=time(),419);
        }
        if(!self::accept($state,(string)$r->otp)){
            Security31::alert('Código de segundo factor rechazado.');
            return back()->withErrors(['otp'=>'Código no válido, vencido o utilizado.']);
        }
        if($setup)Platform::put('factor31.'.auth()->id(),$state);
        $r->session()->forget('setup31');
        $r->session()->regenerate();
        $r->session()->put('passed31',$state['id']);
        return redirect('/soporte')->with('notice','Segundo factor verificado.');
    }
}
