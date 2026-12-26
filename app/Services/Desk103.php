<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Desk103
{
    private function scope(int $brand): void
    {
        if (Access28::support()) return;
        abort_unless(Access28::company()===$brand && DB::table('brand_members')
            ->where(['brand_id'=>$brand,'user_id'=>auth()->id(),'role'=>'Admin'])->exists(),403);
    }

    public static function attachment(Request $r,Centro $c):?string
    {
        $r->validate(['image'=>'nullable|image|mimes:png,jpg,jpeg,webp|max:1024']);
        if(!$r->hasFile('image'))return null;
        Security31::media($r);
        $key=(string)Str::uuid();
        $c->put('attach103',$key,['type'=>$r->file('image')->getMimeType(),'bytes'=>base64_encode($r->file('image')->get())]);
        return $key;
    }

    public function download(int $brand,string $key)
    {
        $this->scope($brand);
        $c=new Centro($brand);
        $data=$c->read($c->query('attach103')->where('code',$key)->firstOrFail());
        $ext=match($data['type']){'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>abort(404)};
        return response(base64_decode($data['bytes'],true),200,['Content-Type'=>$data['type'],
            'Content-Disposition'=>'attachment; filename="adjunto.'.$ext.'"','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }

    public function index(Request $r)
    {
        $owner=Access28::support();
        $id=$owner?$r->integer('company'):Access28::company();
        $this->scope($id);
        $companies=DB::table('brands')->when($id,fn($q)=>$q->where('id',$id))->orderBy('name')->pluck('name','id');
        $counts=['Pendiente'=>0,'Respondido'=>0,'Cerrado'=>0];
        $items=[];
        $number=max(1,$r->integer('page',1));
        $total=0;
        $rows=DB::table('cs_centro')->where('kind','ticket103')->whereIn('brand_id',$companies->keys())
            ->latest('updated_at')->orderByDesc('id')->cursor();
        foreach($rows as $row){
            $t=(new Centro($row->brand_id))->read($row);
            $counts[$t['state']]++;
            if(($r->filled('status') && $r->status!==$t['state']) ||
                ($r->filled('priority') && $r->priority!==$t['priority']) ||
                !Str::contains($t['subject'],(string)$r->string('q'),true) && $r->filled('q'))continue;
            if(intdiv($total++,20)===$number-1)$items[]=$row;
        }
        $tickets=(new \Illuminate\Pagination\LengthAwarePaginator($items,$total,20,$number,['path'=>$r->url()]))->withQueryString();
        $page='ayuda';
        $b=$owner?null:DB::table('brands')->where('id',$id)->firstOrFail();
        if($b)$b->role='Admin';
        $details=json_decode($b->details??'{}',true);
        return view('pro.desk103',compact('details','counts','companies','tickets','owner','id','b','page'));
    }

    public function save(Request $r,int $brand)
    {
        $this->scope($brand);
        $owner=Access28::support();
        $v=$r->validate(['ticket'=>'nullable|uuid','action'=>'required|in:create,reply,close,reopen',
            'subject'=>'required_if:action,create|nullable|string|max:110','priority'=>'required_if:action,create|nullable|in:Normal,Alta,Urgente',
            'text'=>'required_if:action,create,reply|nullable|string|max:2500']);
        DB::transaction(function()use($v,$brand,$owner,$r){
            DB::table('brands')->where('id',$brand)->lockForUpdate()->firstOrFail();
            $this->scope($brand);
            $c=new Centro($brand);
            $action=$v['action'];
            if($action==='create'){
                abort_if($owner,403);
                $key=(string)Str::uuid();
                $t=['subject'=>$v['subject'],'priority'=>$v['priority'],'opened'=>time(),'messages'=>[]];
            }else{
                $key=$v['ticket']??'';
                $t=$c->read($c->query('ticket103')->where('code',$key)->firstOrFail());
                abort_if(($t['state']==='Cerrado')!==($action==='reopen'),409);
            }
            if($owner && $action==='reply')$t['first']??=time();
            $t['state']=$action==='close'?'Cerrado':($owner && $action==='reply'?'Respondido':'Pendiente');
            $t['messages'][]=['attachment'=>in_array($action,['reply','create'])?self::attachment($r,$c):null,'by'=>$owner?'Soporte':auth()->user()->name,'at'=>time(),
                'text'=>match($action){'close'=>'Caso cerrado','reopen'=>'Caso reabierto',default=>$v['text']}];
            $c->put('ticket103',$key,$t);
            $c->query('toSupport105')->where('code',$key)->delete();
            $c->query('toAdmin105')->where('code',$key)->delete();
            if($action!=='close')$c->put($owner?'toAdmin105':'toSupport105',$key,['at'=>time()]);
            (new Pro($brand))->logEvent('activity','Ticket '.$key.' · '.$t['state']);
        });
        return back()->with('notice','Solicitud guardada.');
    }

    public function receipt(int $brand,string $receipt)
    {
        $this->scope($brand);
        $payment=(new Centro($brand))->rows('payment100')->firstWhere('receipt',$receipt);
        abort_unless($payment,404);
        return response()->view('pro.receipt103',['payment'=>$payment,'name'=>DB::table('brands')->where('id',$brand)->value('name')])
            ->header('Cache-Control','private, no-store');
    }
}
