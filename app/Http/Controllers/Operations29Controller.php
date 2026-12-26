<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Services\{Access28,Platform,Recovery29,BrandClock,Pro};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class Operations29Controller
{
    public function __invoke(Request $r,string $operation)
    {
        abort_unless(Access28::support(),403);
        if($operation==='restore')return Recovery29::queue($r);
        $r->validate(['brand'=>'required|integer|exists:brands,id']);
        $id=$r->integer('brand');
        return DB::transaction(function()use($operation,$id,$r){
            $brand=DB::table('brands')->where('id',$id)->lockForUpdate()->first();
            if($operation==='renew'){
                $v=$r->validate(['months'=>'required|integer|min:1|max:24','plan'=>['required',Rule::in(Platform::PLANS)],'previous'=>'nullable|string','confirm'=>'accepted']);
                if(($brand->paid_until??'')!==($r->previous??''))return back()->withErrors(['renew'=>'La vigencia cambió. Revisa la fecha actual.']);
                $now=now(BrandClock::zone($id))->startOfDay();
                $until=($brand->paid_until && $brand->paid_until>$now->toDateString()?$now->parse($brand->paid_until,$now->timezone):$now)->addMonthsNoOverflow((int)$v['months'])->toDateString();
                DB::table('brands')->where('id',$id)->update(['plan'=>$v['plan'],'paid_until'=>$until,'updated_at'=>now()]);
                $message='Suscripción '.$v['plan'].' renovada hasta '.$until.'. Se conserva el estado de suspensión.';
            }else{
                $r->validate(['current_password'=>'required|current_password','confirm'=>'accepted','owner'=>'required|string|max:90','email'=>'required|email|max:200|unique:users,email','password'=>'required|string|min:12|max:72|confirmed']);
                $own=DB::table('brand_members')->where(['brand_id'=>$id,'user_id'=>auth()->id(),'role'=>'Admin']);
                abort_unless($own->exists(),403);
                $user=User::create(['name'=>$r->owner,'email'=>strtolower($r->email),'password'=>$r->password]);
                $own->update(['user_id'=>$user->id]);
                $prefs=(new Pro($id))->prefs();
                if(($prefs['mail']??null)==auth()->id()){
                    $prefs['mail']=null;
                    (new Pro($id))->put('pro','settings',$prefs);
                }
                $message='Administración transferida al usuario #'.$user->id.'. Revisa los informes mensuales en Salud.';
            }
            (new Pro($id))->logEvent('activity',auth()->user()->name.' · '.$message);
            return redirect('/soporte?company='.$id)->with('notice',$message);
        });
    }
}
