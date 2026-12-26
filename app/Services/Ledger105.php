<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;

final class Ledger105
{
    public function create(Request $r,int $brand)
    {
        abort_unless(Access28::support(),403);
        $v=$r->validate(['code'=>'required|uuid','gross'=>'required|integer|min:1|max:999999999',
            'discount'=>'required|integer|between:0,99','due'=>'required|date_format:Y-m-d',
            'grace'=>'required|integer|between:0,30','renew'=>'nullable|date_format:Y-m-d|after:due',
            'confirm'=>'accepted']);
        return DB::transaction(function()use($brand,$v){
            $b=DB::table('brands')->where('id',$brand)->lockForUpdate()->firstOrFail();
            $c=new Centro($brand);
            if($c->query('charge105')->where('code',$v['code'])->exists() || $c->rows('charge105')->contains(fn($x)=>$x['balance']>0))
                throw ValidationException::withMessages(['code'=>'Revisa el cobro existente antes de crear otro.']);
            $limit=CarbonImmutable::parse($v['due'])->addDays((int)$v['grace'])->toDateString();
            if($v['grace'] || !empty($v['renew'])){
                if($b->paid_until!==$v['due'] || $limit<now(BrandClock::zone($brand))->toDateString() || (!empty($v['renew']) && $v['renew']<=$limit))
                    throw ValidationException::withMessages(['due'=>'Para automatizar, usa la vigencia actual como vencimiento y una renovación posterior a la gracia.']);
                if($v['grace'])DB::table('brands')->where('id',$brand)->update(['paid_until'=>$limit]);
            }
            $net=(int)round($v['gross']*(100-$v['discount'])/100);
            if(!$net)throw ValidationException::withMessages(['gross'=>'El total debe ser mayor que cero.']);
            $c->put('charge105',$v['code'],$v+['net'=>$net,'balance'=>$net,'limit'=>$limit,'actor'=>auth()->id(),'plan'=>$b->plan]);
            (new Pro($brand))->logEvent('activity','Cobro creado · '.$net.' COP · '.$v['code']);
            return back()->with('notice','Cobro registrado.');
        });
    }

    public static function apply(Centro $c,$b,array &$v):void
    {
        if(empty($v['charge'])){
            if($c->rows('charge105')->contains(fn($x)=>$x['balance']>0))
                throw ValidationException::withMessages(['charge'=>'Actualiza la página y aplica el pago al saldo pendiente.']);
            return;
        }
        $row=$c->query('charge105')->where('code',$v['charge'])->firstOrFail();
        $x=$c->read($row);
        if($v['amount']>$x['balance'] || !empty($v['until']))
            throw ValidationException::withMessages(['amount'=>'Revisa el saldo y deja vacía la vigencia manual al aplicar un abono.']);
        $x['balance']-=$v['amount'];
        if(!$x['balance'] && !empty($x['renew'])){
            if($b->paid_until===$x['limit'] && $b->plan===$x['plan'] && $x['renew']>=now(BrandClock::zone($c->brand))->toDateString())
                $v['until']=$x['renew'];
            else $x['review']=true;
        }
        $c->put('charge105',$row->code,$x);
    }
}
