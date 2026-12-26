<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

final class Launch
{
    public static function label($v): string
    {
        return match($v){'4.0'=>'1.00','4.1'=>'1.01','4.2'=>'1.02','4.3'=>'1.03','4.4'=>'1.04','4.5'=>'1.05',default=>(string)$v};
    }

    public static function usage(int $brand,bool $reserve=false): array
    {
        return DB::transaction(function()use($brand,$reserve){
            $b=DB::table('brands')->where('id',$brand)->when($reserve,fn($q)=>$q->lockForUpdate())->firstOrFail();
            $month=now(BrandClock::zone($brand))->format('Y-m');
            $cap=(int)(Platform::limits($b->plan)['requests']??0);
            $c=new Centro($brand);
            $row=$c->query('usage100')->where('code',$month)->first();
            $used=$row?$c->read($row)['used']:0;
            if($reserve){
                if($cap && $used>=$cap)throw ValidationException::withMessages(['ai'=>'Se agotaron las solicitudes de IA de este mes.']);
                $c->put('usage100',$month,['used'=>++$used]);
            }
            return compact('used','cap','month');
        });
    }

    public function payment(Request $r)
    {
        abort_unless(Access28::support(),403);
        $v=$r->validate(['brand'=>'required|integer|exists:brands,id','method'=>'required|in:Efectivo,Transferencia',
            'amount'=>'required|integer|min:1|max:999999999999','ref'=>'nullable|required_if:method,Transferencia|string|max:80',
            'day'=>'required|date_format:Y-m-d|before_or_equal:'.now('America/Bogota')->toDateString(),
            'until'=>'nullable|date_format:Y-m-d','charge'=>'nullable|uuid','receipt'=>'required|uuid','confirmed'=>'accepted']);
        $v['ref']=trim($v['ref']??'');
        $id=(int)$v['brand'];
        return DB::transaction(function()use($v,$id,$r){
            $b=DB::table('brands')->where('id',$id)->lockForUpdate()->firstOrFail();
            $c=new Centro($id);
            $key=$v['method']==='Transferencia'?hash('sha256',mb_strtoupper($v['ref'])):$v['receipt'];
            if($c->query('payment100')->where('code',$key)->exists())
                throw ValidationException::withMessages(['ref'=>'El pago ya se registró en esta empresa.']);
            Ledger105::apply($c,$b,$v);
            if(!empty($v['until'])){
                if($v['until']<now(BrandClock::zone($id))->toDateString() || ($b->paid_until && $v['until']<=$b->paid_until))
                    throw ValidationException::withMessages(['until'=>'Usa una fecha vigente posterior al vencimiento actual.']);
                DB::table('brands')->where('id',$id)->update(['paid_until'=>$v['until']]);
            }
            $c->put('payment100',$key,$v+['proof'=>Desk103::attachment($r,$c),'plan'=>$b->plan,'actor'=>auth()->user()->name,'previous'=>$b->paid_until,'at'=>time()]);
            (new Pro($id))->logEvent('activity','Pago registrado · '.$v['method'].' · '.$v['receipt']);
            return back()->with('notice','Pago registrado en '.$b->name.'.');
        });
    }

    public static function agenda(Request $r,Pro $c,string $tab)
    {
        if($tab==='template100'){
            $v=$r->validate(['title'=>'required|string|max:70','text'=>'required|string|max:5000']);
            $c->put('copy100',hash('sha256',$v['title']),$v);
            return back()->with('notice','Plantilla guardada para esta empresa.');
        }
        $v=$r->validate(['slots'=>'required|array|min:1|max:100','slots.*'=>'required|date_format:Y-m-d H:i:s','days'=>'required|integer|between:-365,365|not_in:0']);
        return DB::transaction(function()use($v,$c){
            Renewal::lock($c->brand);
            $ids=array_keys($v['slots']);
            $posts=$c->postsAll()->whereIn('id',$ids)->orderBy('slot',$v['days']>0?'desc':'asc')->lockForUpdate()->get();
            if($posts->count()!==count($ids))abort(404);
            foreach($posts as $p){
                $date=\Carbon\CarbonImmutable::parse($p->slot,BrandClock::zone($c->brand))->addDays((int)$v['days']);
                if($p->delivery||$p->remote_id||$p->container_id||!in_array($p->state,['Planificada','Borrador'])||
                    ($v['slots'][$p->id]??null)!==$p->slot||$date->isPast()||
                    $c->postsAll()->where(['network'=>$p->network,'slot'=>$date->toDateTimeString()])->exists())
                    throw ValidationException::withMessages(['slots'=>'Hay un cambio de estado, fecha pasada u horario ocupado. Se canceló todo el lote.']);
                $c->postsAll()->where('id',$p->id)->update(['slot'=>$date->toDateTimeString(),'updated_at'=>now()]);
            }
            return back()->with('notice',count($ids).' fechas actualizadas sin autorizar envíos.');
        });
    }

    public function close(Request $r)
    {
        $r->validate(['current_password'=>'required|current_password']);
        abort_unless(config('session.driver')==='database',409);
        $n=DB::connection(config('session.connection'))->table(config('session.table','sessions'))->where('user_id',auth()->id())->where('id','<>',$r->session()->getId())->delete();
        return back()->with('notice',"Otras sesiones cerradas: $n");
    }
}
