<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

final class Audit29
{
    public static function record($event):void
    {
        $r=$event->request;
        if(!$r->isMethod('post')||!auth()->check()||!$r->route()||$r->is('*/avisos')||$r->input('action')==='autoInbox')return;
        $brand=(int)($r->route('brand')??$r->integer('brand'));
        if(!$r->is('empresa/*','soporte/*','plataforma/*'))return;
        if(!Access28::support() && (!$brand||!DB::table('brand_members')->where(['brand_id'=>$brand,'user_id'=>auth()->id()])->exists()))return;
        $code=$event->response->getStatusCode();
        $op=$r->route('tab')?:$r->route('operation')?:$r->route('action')?:$r->segment(3)?:$r->route()->uri();
        $sub=$r->input('action');
        if(is_string($sub)&&preg_match('/^[a-zA-Z]{2,20}$/D',$sub))$op.=' · '.$sub;
        $key='audit29.'.date('YmdHis').'.'.bin2hex(random_bytes(6));
        Platform::put($key,['time'=>time(),'brand'=>$brand,'user'=>auth()->id(),'name'=>auth()->user()->name,'op'=>$op,'status'=>$code,'result'=>$code>=400||$r->session()->has('errors')?'Revisar':'Procesada']);
        $cut=DB::table('cs_platform')->where('code','like','audit29.%')->orderByDesc('code')->offset(499)->value('code');
        if($cut)DB::table('cs_platform')->where('code','like','audit29.%')->where('code','<',$cut)->delete();
    }

    public static function list($r)
    {
        $q=DB::table('cs_platform')->where('code','like','audit29.%')->orderByDesc('code')->get();
        return $q->map(fn($v)=>json_decode(\Illuminate\Support\Facades\Crypt::decryptString($v->payload),true))
          ->filter(fn($v)=>(!$r->integer('company')||$r->integer('company')===$v['brand'])&&(!$r->integer('actor')||$r->integer('actor')===$v['user'])&&(!$r->boolean('errors')||$v['result']==='Revisar'));
    }
}
