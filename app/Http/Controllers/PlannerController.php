<?php

namespace App\Http\Controllers;
use App\Services\Platform;

use App\Services\Artwork;
use App\Services\BrandClock;
use App\Services\December;
use App\Services\MetaPublisher;
use App\Services\VideoService;
use App\Services\Writer;
use Carbon\CarbonImmutable as Day;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlannerController extends Controller
{
    const NETWORKS = ['Instagram', 'Facebook', 'TikTok', 'YouTube', 'LinkedIn'];

    public static function newBrand(int $user, string $name): int
    {
        return DB::transaction(function () use ($user, $name) {
            $days=(int)(Platform::get('access')['days']??0);
            $trial=$days>0?['plan'=>'Prueba','paid_until'=>now()->addDays($days)->toDateString()]:[];
            $id = DB::table('brands')->insertGetId($trial+['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('brand_members')->insert(['user_id' => $user, 'brand_id' => $id, 'role' => 'Admin']);

            return $id;
        });
    }

    private function brands()
    {
        return DB::table('brands')->join('brand_members', 'brands.id', '=', 'brand_members.brand_id')->where('user_id', auth()->id())->orderBy('brands.id');
    }

    private function access(int $brand, bool $write = false)
    {
        $b = $this->brands()->where('brands.id', $brand)->first();
        abort_unless($b, 404);
        abort_if($write && ($b->suspended || ($b->paid_until && $b->paid_until < now(BrandClock::zone($brand))->toDateString())), 403, 'Plan inactivo.');
        abort_if($write && $b->role === 'Lectura', 403);

        return $b;
    }

    private function posts(int $brand)
    {
        return DB::table('social_posts')->where('brand_id', $brand);
    }

    public function home()
    {
        if(\App\Services\Access28::support())return redirect('/soporte');
        $id = \App\Services\Access28::company();

        return $id ? redirect()->route('brand', $id) : view('newbrand');
    }

    public function create(Request $r)
    {
        abort_unless(\App\Services\Access28::support(),403);
        return redirect('/soporte?page=companies');
    }

    public function workspace(Request $r,int $brand,string $section)
    {
        $b=$this->access($brand,!in_array($section,['alerts','version']));
        $c=new \App\Services\Workspace27($brand);
        if($section==='version'){
            $notice=\App\Services\Notice31::current();
            if($notice&&$r->input('event')===$notice['id'])$c->put('version31',(string)auth()->id(),['id'=>$notice['id']]);
            return back();
        }
        if($section==='alerts'){
            $r->validate(['off'=>'sometimes|array','off.*'=>['string',Rule::in(array_keys($c::ALERTS))]]);
            $c->put('mute27',(string)auth()->id(),array_values(array_unique($r->input('off',[]))));
        }elseif($section==='permissions'){
            abort_unless($b->role==='Admin',403);
            $r->validate(['member'=>'required|integer','off'=>'sometimes|array','off.*'=>['string',Rule::in(array_keys($c::MODULES))]]);
            $member=(int)$r->member;
            abort_unless(DB::table('brand_members')->where(['brand_id'=>$brand,'user_id'=>$member,'role'=>'Editor'])->exists(),404);
            $c->put('deny27',(string)$member,array_values(array_unique($r->input('off',[]))));
        }else{
            $c::check($brand,'media',$b->role);
            $r->validate(['file_id'=>'required|integer','folder'=>'nullable|string|max:50']);
            $id=(int)$r->file_id;
            abort_unless(DB::table('brand_files')->where('brand_id',$brand)->where('id',$id)->exists(),404);
            $c->put('folder27',(string)$id,trim((string)$r->folder));
        }
        return back()->with('notice','Preferencias guardadas.');
    }

    public function team(Request $r, int $brand)
    {
        abort_unless($this->access($brand)->role === 'Admin', 403);
        $r->validate(['email' => 'required|email', 'role' => 'required|in:Editor,Lectura,Retirar']);
        $uid = DB::table('users')->where('email', strtolower($r->email))->value('id');
        if (! $uid || $uid == auth()->id()) {
            return back()->withErrors(['email' => 'Usa otra cuenta registrada.']);
        }
        abort_if(DB::table('brand_members')->where(['brand_id'=>$brand,'user_id'=>$uid,'role'=>'Admin'])->exists(),403);
        try { Platform::member($brand,$uid,$r->role); }
        catch(\App\Services\Renewal $e){ return back()->withErrors(['team'=>$e->getMessage()]); }

        return back()->with('notice', 'Equipo actualizado.');
    }

    public function show(Request $r, int $brand)
    {
        $b = $this->access($brand);
        $brands = $this->brands()->get();
        $r->validate(['day' => 'sometimes|date_format:Y-m-d', 'edit' => 'sometimes|integer', 'network' => ['nullable', Rule::in(self::NETWORKS)]]);
        $today = Day::now(BrandClock::zone($brand));
        $day = $r->day ? Day::parse($r->day) : $today;
        $r->validate(['page' => 'sometimes|in:campana,admin,envios,inicio,agenda,archivos,marca,planes,datos,perfil,ia,redes', 'view' => 'sometimes|in:dia,semana,mes', 'q' => 'nullable|string|max:100', 'state' => 'nullable|in:Borrador,Planificada']);
        $page = $r->input('page', ($r->hasAny(['day', 'edit', 'new', 'view', 'network']) ? 'agenda' : 'inicio'));
        $view = $r->input('view', 'semana');
        $day = $day->startOfDay();
        $start = match ($view) {
            'dia' => $day,'mes' => $day->startOfMonth(),default => $day->startOfWeek(1)
        };
        $end = match ($view) {
            'dia' => $start->addDay(),'mes' => $start->addMonth(),default => $start->addWeek()
        };
        $prev = match ($view) {
            'dia' => $start->subDay(),'mes' => $start->subMonth(),default => $start->subWeek()
        };
        $posts = $this->posts($brand)->where('slot', '>=', $start)->where('slot', '<', $end)
            ->when($r->network, fn ($q, $v) => $q->where('network', $v))->when($r->state, fn ($q, $v) => $q->where('state', $v))->when($r->filled('q'), fn ($q) => $q->where('body', 'like', '%'.$r->input('q').'%'))->orderBy('slot')->get();
        $days = (int) $start->diffInDays($end);
        $details = json_decode($b->details ?? '{}', true);
        $hours = $details['hours'] ?? ['08:00', '11:00', '14:00'];
        $ai = $this->aiEnabled($details['writer'] ?? 'OpenAI');
        $r->validate(['mediaQ'=>'nullable|string|max:90','mediaKind'=>'nullable|in:image,video']);
        $files = in_array($page, ['archivos', 'marca']) ? DB::table('brand_files')->where('brand_id', $brand)->latest('id')->when($page==='archivos',fn($q)=>$q->when($r->filled('mediaQ'),fn($q)=>$q->where('name','like','%'.$r->mediaQ.'%'))->when($r->filled('mediaKind'),fn($q)=>$q->where('video',$r->mediaKind==='video')))->get() : [];
        $images = $page === 'archivos' ? $this->posts($brand)->whereNotNull('image')->latest('slot')->get() : [];
        $alerts = $this->posts($brand)->where('state', 'Borrador')->whereBetween('slot', [$today, $today->addHours(48)])->orderBy('slot')->get();
        $edit = $r->edit ? $this->posts($brand)->find($r->edit) : null;
        abort_if($r->edit && ! $edit, 404);
        $team = $b->role === 'Admin' ? DB::table('brand_members')->join('users', 'users.id', '=', 'user_id')->where('brand_id', $brand)->get(['email','role','user_id']) : [];
        $networks = self::NETWORKS;

        $connection = DB::table('meta_pages')->select('page', 'name', 'instagram')->where('brand_id', $brand)->first();
        $outbox = $page==='envios'?\App\Services\DeliveryOverview::load($r,$brand,$today,$networks):[];
        $draftRun = DB::table('draft_runs')->where('brand_id', $brand)->latest('id')->first();

        $managed = [];
        if ($page === 'admin') {
            abort_unless(auth()->id() === config('studio.superuser'), 403);
            if($r->header('X-Chell-Panel')==='release'){
                return response()->view('pro.release',compact('today'))->header('Cache-Control','private, no-store');
            }
            $r->validate(['empresaQ'=>'nullable|string|max:80','tier'=>['nullable',Rule::in(Platform::PLANS)],'situation'=>'nullable|in:paused,soon']);
            $managed = DB::table('brands')->when($r->filled('empresaQ'),fn($q)=>$q->where('name','like','%'.$r->input('empresaQ').'%'))->when($r->filled('tier'),fn($q)=>$q->where('plan',$r->tier))->when($r->situation==='paused',fn($q)=>$q->where('suspended',true))->when($r->situation==='soon',fn($q)=>$q->where('suspended',false)->whereBetween('paid_until',[$today->toDateString(),$today->addDays(7)->toDateString()]))->orderBy('name')->orderBy('id')->paginate(10,['*'],'empresas')->withQueryString();
        }
        $channels = DB::table('channels')->where('brand_id', $brand)->get(['account', 'network', 'label', 'options'])->keyBy('network');
        $videos = ($edit || $r->has('new')) ? DB::table('brand_files')->where('brand_id', $brand)->where('video', true)->get() : [];

        if($r->attributes->get('noMedia28')){
            $videos=[];
            $files=collect();
            abort_if($edit?->video_id,403);
        }
        $pieces = $page === 'campana' ? $this->posts($brand)->whereNotNull('dec_piece')->orderBy('slot')->get() : collect();
        $summary = $page === 'campana' ? (new December)->stats($pieces, BrandClock::zone($brand)) : [];

        return view('planner', compact('pieces', 'summary', 'managed', 'channels', 'videos', 'connection', 'outbox', 'draftRun', 'page', 'view', 'days', 'prev', 'details', 'hours', 'ai', 'files', 'images', 'alerts', 'b', 'brands', 'posts', 'edit', 'day', 'start', 'end', 'today', 'networks', 'team'));
    }

    public function save(Request $r, int $brand, ?int $id = null)
    {
        $this->access($brand, true);
        $old = $id ? $this->posts($brand)->find($id) : null;
        abort_if($id && ! $old, 404);
        abort_if($old?->delivery !== null, 409);
        $v = $r->validate(['network' => ['required', Rule::in(self::NETWORKS)], 'body' => 'required|string|max:5000', 'slot' => 'required|date_format:Y-m-d\\TH:i', 'state' => 'required|in:Borrador,Planificada', 'image' => 'nullable|image|mimes:jpeg,png,webp|max:5120']);
        $extras = $r->validate(['video_id' => ['nullable', 'integer', Rule::exists('brand_files', 'id')->where(fn ($q) => $q->where('brand_id', $brand)->where('video', true))], 'headline' => 'nullable|string|max:100']);
        $v['video_id'] = $extras['video_id'] ?? null;
        $v['headline'] = $extras['headline'] ?? null;
        if ($v['video_id'] && (! in_array($v['network'], VideoService::NETWORKS) || $r->hasFile('image') || $r->filled('source') || ($old?->image && ! $r->boolean('clear_image')))) {
            return back()->withInput()->withErrors(['video_id' => 'Utiliza un video sin imagen para YouTube o TikTok.']);
        }
        if ($old?->dec_piece && $v['network'] !== $old->network) {
            return back()->withErrors(['network' => 'Esta pieza está vinculada a una red de la campaña.']);
        }
        $v['slot'] = str_replace('T', ' ', $v['slot']).':00';
        $busy = $this->posts($brand)->where('network', $v['network'])->where('slot', $v['slot'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
        if ($busy) {
            return back()->withInput()->withErrors(['slot' => 'Ese horario ya está ocupado en esta red.']);
        }
        unset($v['image']);
        if ($r->hasFile('image')) {
            (new \App\Services\Pro($brand))->quota($r->file('image')->getSize());
            $v['image'] = $r->file('image')->store("brands/$brand", 'local');
            abort_unless($v['image'], 500);
        } elseif ($r->filled('source')) {
            $r->validate(['source' => 'regex:/^[fp][0-9]+$/']);
            $sid = (int) substr($r->source, 1);
            $path = $r->source[0] === 'p' ? $this->posts($brand)->where('id', $sid)->value('image') : DB::table('brand_files')->where('brand_id', $brand)->where('video', false)->where('id', $sid)->value('path');
            abort_unless($path, 404);
            $copy = 'brands/'.$brand.'/'.Str::uuid().'.'.pathinfo($path, PATHINFO_EXTENSION);
            (new \App\Services\Pro($brand))->quota(Storage::disk('local')->size($path));
            abort_unless(Storage::disk('local')->copy($path, $copy), 500);
            $v['image'] = $copy;
        } elseif ($r->boolean('clear_image')) {
            $v['image'] = null;
        }
        $v['updated_at'] = now();
        if ($old) {
            abort_unless($this->posts($brand)->where('id', $id)->whereNull('delivery')->update($v) || $this->posts($brand)->where('id', $id)->whereNull('delivery')->exists(), 409);
        } else {
            DB::table('social_posts')->insert($v + ['brand_id' => $brand, 'created_at' => now()]);
        }
        if ($old?->image && array_key_exists('image', $v)) {
            Storage::disk('local')->delete($old->image);
        }

        return redirect()->route('brand', [$brand, 'day' => substr($v['slot'], 0, 10)])->with('notice', 'Guardada en el calendario local.');
    }

    public function remove(int $brand, int $id)
    {
        $this->access($brand, true);
        DB::transaction(function()use($brand,$id){
            $post=$this->posts($brand)->lockForUpdate()->find($id);
            abort_unless($post,404);
            abort_if($post->delivery!==null||$post->remote_id||$post->container_id,409);
            $c=new \App\Services\Pro($brand);
            $c->put('trash',(string)Str::uuid(),['at'=>time(),'by'=>auth()->user()->name,'post'=>array_intersect_key((array)$post,array_flip(['network','body','slot','image','video_id','headline']))]);
            $this->posts($brand)->where('id',$id)->delete();
            $c->logEvent('activity',auth()->user()->name." · Papelera · #$id");
        });
        return redirect()->route('brand',[$brand,'page'=>'agenda'])->with('notice','Publicación movida a la papelera.');
    }

    public function trash(Request $r,int $brand,string $code)
    {
        $b=$this->access($brand,true);
        $v=$r->validate(['op'=>'required|in:restore,purge','slot'=>'required_if:op,restore|nullable|date_format:Y-m-d\TH:i']);
        return DB::transaction(function()use($b,$brand,$code,$v){
            \App\Services\Renewal::lock($brand);
            $c=new \App\Services\Pro($brand);
            $q=$c->query('trash')->where('code',$code);
            $row=$q->lockForUpdate()->first();
            abort_unless($row,404);
            $data=$c->read($row)['post'];
            if($v['op']==='purge'){
                abort_unless($b->role==='Admin',403);
                $q->delete();
                $path=$data['image']??null;
                if($path && str_starts_with($path,"brands/$brand/") && !$this->posts($brand)->where('image',$path)->exists() && !$c->rows('trash')->contains(fn($x)=>($x['post']['image']??null)===$path) && !DB::table('brand_files')->where('path',$path)->exists()){
                    DB::afterCommit(fn()=>Storage::disk('local')->delete($path));
                }
                $c->logEvent('activity',auth()->user()->name.' · Eliminación definitiva · '.$data['network']);
                return back()->with('notice','Publicación eliminada de la papelera.');
            }
            $slot=str_replace('T',' ',$v['slot']).':00';
            if($this->posts($brand)->where('slot',$slot)->where('network',$data['network'])->exists())return back()->withErrors(['slot'=>'Horario ocupado. Elige otra fecha en la papelera.']);
            if(!empty($data['video_id'])&&!DB::table('brand_files')->where('brand_id',$brand)->where('id',$data['video_id'])->exists())return back()->withErrors(['video'=>'Video de origen no disponible.']);
            $data['slot']=$slot;
            $new=DB::table('social_posts')->insertGetId($data+['brand_id'=>$brand,'state'=>'Borrador','created_at'=>now(),'updated_at'=>now()]);
            $q->delete();
            $c->logEvent('activity',auth()->user()->name." · Borrador restaurado #$new");
            return redirect()->route('brand',[$brand,'page'=>'agenda','day'=>substr($slot,0,10),'edit'=>$new])->with('notice','Borrador restaurado. Revisa el contenido antes de autorizarlo.');
        });
    }

    public function image(int $brand, int $id)
    {
        $this->access($brand);
        $path = $this->posts($brand)->where('id', $id)->value('image');
        abort_unless($path, 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function settings(Request $r, int $brand)
    {
        $b = $this->access($brand);
        abort_unless($b->role === 'Admin', 403);
        $v = $r->validate(['timezone' => ['sometimes', Rule::in(timezone_identifiers_list())], 'writer' => 'sometimes|in:OpenAI,Claude', 'mark' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:max_width=3000,max_height=3000', 'name' => 'required|string|max:90', 'logo' => ['nullable', 'integer', Rule::exists('brand_files', 'id')->where(fn ($q) => $q->where('brand_id', $brand)->where('video', false))], 'services' => 'nullable|string|max:1600', 'contact' => 'nullable|string|max:160', 'color' => 'required|regex:/^#[0-9a-fA-F]{6}$/', 'links' => 'sometimes|array', 'links.*' => 'nullable|url:https|max:300', 'hours' => 'required|array|min:1|max:6', 'hours.*' => 'nullable|date_format:H:i']);
        $v+=$r->validate(['short_brand'=>'nullable|string|max:20','slogan'=>'nullable|string|max:90','secondary'=>'nullable|regex:/^#[a-fA-F0-9]{6}$/D']);
        $v['hours'] = array_values(array_unique(array_filter($v['hours'])));
        if (! $v['hours']) {
            return back()->withErrors(['hours' => 'Indica al menos una hora.']);
        }
        $name = $v['name'];
        unset($v['name'],$v['mark']);
        $v['timezone'] ??= BrandClock::zone($brand);
        if ($v['timezone'] !== BrandClock::zone($brand) && $this->posts($brand)->whereIn('delivery', ['En cola', 'Enviando', 'Esperando', 'Procesando'])->exists()) {
            return back()->withErrors(['timezone' => 'Hay entregas activas. Conserva la zona actual hasta que terminen.']);
        }
        if ($r->hasFile('mark')) {
            $file = $r->file('mark');
            if ($r->boolean('palette') && function_exists('imagecreatefromstring')) {
                $v['color'] = BrandClock::color($file);
            }
            (new \App\Services\Pro($brand))->quota($file->getSize());
            $path = $file->store("brands/$brand", 'local');
            abort_unless($path, 500);
            $v['logo'] = DB::table('brand_files')->insertGetId(['brand_id' => $brand, 'name' => 'Logo · '.mb_substr($file->getClientOriginalName(), 0, 120), 'path' => $path, 'video' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('brands')->where('id', $brand)->update(['name' => $name, 'details' => json_encode($v, JSON_THROW_ON_ERROR), 'updated_at' => now()]);

        return back()->with('notice', 'Datos de la empresa actualizados.');
    }

    public function profile(Request $r, int $brand)
    {
        $this->access($brand);
        $v = $r->validate(['name' => 'required|string|max:100', 'password' => 'nullable|string|min:12|max:72|confirmed', 'current_password' => 'required_with:password|nullable|current_password']);
        $u = $r->user();
        $u->name = $v['name'];
        if ($r->filled('password')) {
            $u->password = $v['password'];
            $r->session()->regenerate();
        }
        $u->save();

        return back()->with('notice', 'Perfil actualizado.');
    }

    public function batch(Request $r, int $brand)
    {
        $b = $this->access($brand, true);
        $v = $r->validate(['network' => ['required', Rule::in(self::NETWORKS)], 'body' => 'required|string|max:4800', 'first' => 'required|date_format:Y-m-d', 'days' => 'required|integer|min:1|max:31']);
        $hours = json_decode($b->details ?? '{}', true)['hours'] ?? ['08:00', '11:00', '14:00'];
        $count = DB::transaction(function () use ($brand, $v, $hours) {
            DB::table('brands')->where('id', $brand)->lockForUpdate()->first();
            $count = 0;
            for ($i = 0; $i < $v['days']; $i++) {
                $date = Day::parse($v['first'])->addDays($i)->toDateString();
                foreach ($hours as $time) {
                    $slot = $date.' '.$time.':00';
                    if ($this->posts($brand)->where('network', $v['network'])->where('slot', $slot)->exists()) {
                        continue;
                    }
                    DB::table('social_posts')->insert(['brand_id' => $brand, 'network' => $v['network'], 'body' => strtr($v['body'], ['{fecha}' => $date, '{hora}' => $time]), 'state' => 'Borrador', 'slot' => $slot, 'created_at' => now(), 'updated_at' => now()]);
                    $count++;
                }
            }

            return $count;
        });

        return redirect()->route('brand', [$brand, 'day' => $v['first']])->with('notice', "Borradores creados: $count. Se omitieron los horarios ocupados.");
    }

    public function upload(Request $r, int $brand)
    {
        \App\Services\Workspace27::check($brand,'media',$this->access($brand)->role);
        $this->access($brand, true);
        $r->validate(['file' => 'required|file|mimes:jpeg,png,webp,mp4,webm|max:20480']);
        $f = $r->file('file');
        (new \App\Services\Pro($brand))->quota($f->getSize());
            $path = $f->store("brands/$brand", 'local');
        abort_unless($path, 500);
        DB::table('brand_files')->insert(['brand_id' => $brand, 'name' => mb_substr($f->getClientOriginalName(), 0, 160), 'path' => $path, 'video' => str_starts_with($f->getMimeType(), 'video/'), 'created_at' => now(), 'updated_at' => now()]);

        if($r->expectsJson())return response()->json(['saved'=>true]);
        return back()->with('notice', 'Archivo guardado en la biblioteca.');
    }

    public function file(Request $r, int $brand, int $id)
    {
        if($r->isMethod('post')) \App\Services\Workspace27::check($brand,'media',$this->access($brand)->role);
        $this->access($brand, $r->isMethod('post'));
        $file = DB::table('brand_files')->where('brand_id', $brand)->find($id);
        abort_unless($file, 404);
        if ($r->isMethod('post')) {
            $info = json_decode($this->access($brand)->details ?? '{}', true);
            if ((int) ($info['logo'] ?? 0) === $id) {
                return back()->withErrors(['file' => 'Cambia el logotipo de la empresa antes de eliminar esta imagen.']);
            }
            if ($this->posts($brand)->where('video_id', $id)->exists() || (new \App\Services\Pro($brand))->rows('trash')->contains(fn($x)=>(int)($x['post']['video_id']??0)===$id)) {
                return back()->withErrors(['file' => 'Video en uso. Revisa el calendario y la papelera.']);
            }
            return DB::transaction(function()use($brand,$id){
                $company=DB::table('brands')->where('id',$brand)->lockForUpdate()->first();
                $q=DB::table('brand_files')->where('brand_id',$brand)->where('id',$id);
                $item=$q->lockForUpdate()->first();
                abort_unless($item,404);
                if((int)(json_decode($company->details??'{}',true)['logo']??0)===$id||$this->posts($brand)->where('video_id',$id)->exists())return back()->withErrors(['file'=>'Archivo en uso.']);
                $c=new \App\Services\Workspace27($brand);
                $c->put('mediaBin30',(string)Str::uuid(),['file'=>(array)$item,'folder'=>$c->personal('folder27',$id)?:'','by'=>auth()->user()->name,'at'=>now(BrandClock::zone($brand))->format('d/m/Y H:i')]);
                $c->query('folder27')->where('code',(string)$id)->delete();
                $q->delete();
                return back()->with('notice','Archivo enviado a la papelera multimedia.');
            });
        }

        return response()->file(Storage::disk('local')->path($file->path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function aiEnabled(string $provider): bool
    {
        return Writer::ready($provider) && (string) auth()->id() === (string) config('chell.admin');
    }

    public function generate(Request $r, int $brand)
    {
        $b = $this->access($brand, true);
        $provider = json_decode($b->details ?? '{}', true)['writer'] ?? 'OpenAI';
        abort_unless($this->aiEnabled($provider), 403);
        $r->validate(['topic' => 'required|string|max:600', 'network' => ['required', Rule::in(self::NETWORKS)]]);
        \App\Services\Launch::usage($brand,true);
            try {
            $text = Writer::text($provider, [
                'model' => config('chell.model'), 'store' => false, 'max_output_tokens' => 900,
                'instructions' => 'Redacta solo un texto breve para la red indicada, en español colombiano, con una llamada a la acción. No inventes datos, precios ni garantías.',
                'input' => json_encode([$b->name, json_decode($b->details ?? '{}', true)['services'] ?? '', $r->network, $r->topic], JSON_UNESCAPED_UNICODE),
            ]);
            $body = ['text' => $text];
        } catch (ConnectionException) {
            $body = null;
        }
        if (empty($body['text'])) {
            return back()->withInput()->withErrors(['topic' => 'Sin respuesta de texto. Revisa el modelo, la conexión y el saldo de la API.']);
        }

        return redirect()->route('brand', [$brand, 'new' => 1, 'network' => $r->network])->withInput(['body' => $body['text']]);
    }

    public function delivery(Request $r, int $brand, int $id, MetaPublisher $meta)
    {
        abort_unless($this->access($brand, $r->input('action') !== 'release')->role === 'Admin', 403);
        $v = $r->validate(['action' => 'required|in:simulate,now,live,release', 'revision' => 'required|string', 'nonce' => 'nullable|string', 'destination' => 'nullable|string']);

        return DB::transaction(function () use ($r, $v, $id, $brand, $meta) {
            $q = $this->posts($brand)->where('id', $id);
            $p = (clone $q)->lockForUpdate()->first();
            abort_unless($p, 404);
            if ($v['revision'] !== $meta::revision($p) || ($v['nonce'] ?? null) !== $p->nonce) {
                return back()->withErrors(['action' => 'Cambió la publicación. Recarga y revisa su contenido.']);
            }
            if ($v['action'] === 'release') {
                abort_unless(in_array($p->delivery, ['En cola', 'Simular', 'Simulada', 'Revisar', 'Esperando']), 409);
                if($p->delivery==='Revisar'){
                    if($p->remote_id||!$r->boolean('checked_network'))return back()->withErrors(['retry'=>'Verifica primero que no se publicó. Un identificador remoto requiere revisión manual.']);
                    (new \App\Services\Pro($brand))->logEvent('incident','Revisión manual #'.$p->id.' · '.Str::limit($p->result??'',120));
                }
                $q->update(['delivery' => null, 'nonce' => null, 'destination' => null, 'container_id' => null, 'result' => null, 'updated_at' => now()]);

                return back()->with('notice', 'Publicación devuelta al calendario local.');
            }
            abort_if($p->delivery !== null, 409);
            $live = $v['action'] === 'live';
            $dest = null;
            $prefs = null;
            if ($live) {
                $video = in_array($p->network, VideoService::NETWORKS);
                if ($p->network==='LinkedIn'){
                    $ln=(new \App\Services\LinkedChannel($brand))->active();
                    if(!$ln||$ln['expires']<=time()||!$r->boolean('linkedin'))return back()->withErrors(['action'=>'Verifica el destino y confirma la publicación pública en LinkedIn.']);
                    $dest=$ln['account'];$prefs=['linkedin'=>true,'revision'=>$v['revision']];
                } elseif ($video) {
                    $channel = VideoService::channel($brand, $p->network);
                    $dest = $channel?->account;
                    $options = json_decode($channel?->options ?? '{}', true);
                    $prefs = $r->validate(['consent' => 'accepted', 'privacy' => ['required', Rule::in($options['privacy_level_options'] ?? [])], 'kids' => $p->network === 'YouTube' ? 'required|in:yes,no' : 'nullable', 'own' => 'sometimes|boolean', 'partner' => 'sometimes|boolean', 'comment' => 'sometimes|boolean', 'duet' => 'sometimes|boolean', 'stitch' => 'sometimes|boolean', 'synthetic' => 'sometimes|boolean']);
                    if (! empty($prefs['partner']) && $prefs['privacy'] === 'SELF_ONLY') {
                        return back()->withErrors(['privacy' => 'El contenido de terceros no admite privacidad Solo yo.']);
                    }
                } else {
                    $dest = $meta::target($p, DB::table('meta_pages')->where('brand_id', $brand)->first());
                }
                if (! ($video ? VideoService::enabled($p->network) : config('delivery.live')) || ! $dest || $dest !== ($v['destination'] ?? null) || $p->state !== 'Planificada') {
                    return back()->withErrors(['action' => 'Revisa la conexión y guarda primero como Planificada.']);
                }
                if ($p->slot < now(BrandClock::zone($brand))->startOfMinute()->format('Y-m-d H:i:s')) {
                    return back()->withErrors(['action' => 'Elige una hora futura antes de autorizar.']);
                }
            }
            if ($error = $meta->check($p, $live)) {
                return back()->withErrors(['action' => $error]);
            }
            if ($v['action'] === 'now') {
                $q->update(['nonce' => Str::random(42), 'delivery' => 'Simulada', 'result' => 'Contenido comprobado localmente. Sin comunicación con Meta.', 'updated_at' => now()]);

                return back()->with('notice', 'Simulación completada. La pieza no se publicó.');
            }
            $q->update(['nonce' => Str::random(42), 'preferences' => $prefs ? json_encode($prefs) : null, 'delivery' => $live ? 'En cola' : 'Simular', 'destination' => $dest, 'result' => null, 'updated_at' => now()]);

            return back()->with('notice', $live ? 'Envío autorizado. Requiere el programador activo.' : 'Simulación en cola. No se enviará a la red.');
        });
    }

    public function artwork(Request $r, int $brand, Artwork $art)
    {
        $b = $this->access($brand, true);
        \App\Services\Workspace27::check($brand,'media',$this->access($brand)->role);
        abort_unless(config('chell.key') && config('studio.images') && (int) config('chell.admin') === auth()->id(), 403);
        $r->validate(['prompt' => 'required|string|max:1000']);
        try {
            $path = $art->generate($b, $r->prompt);
        } catch (\Throwable) {
            return back()->withErrors(['prompt' => 'La API no devolvió una imagen válida. Comprueba modelo, saldo y conexión.']);
        }
        DB::table('brand_files')->insert(['brand_id' => $brand, 'name' => 'Diseño IA '.now(BrandClock::zone($brand))->format('d/m H:i'), 'video' => false, 'path' => $path, 'created_at' => now(), 'updated_at' => now()]);

        return redirect()->route('brand', [$brand, 'page' => 'archivos'])->with('notice', 'Imagen creada. Selecciona Usar imagen para añadirla a una publicación.');
    }

    public function report(int $brand)
    {
        $b = $this->access($brand);

        return response()->streamDownload(function () use ($brand) {
            $f = fopen('php://output', 'wb');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Hora Bogotá', 'Red', 'Texto', 'Estado', 'Referencia', 'Vistas', 'Reacciones', 'Comentarios', 'Compartidos', 'Medición'], ';', '"', '');
            foreach ($this->posts($brand)->orderBy('slot')->cursor() as $p) {
                $m = json_decode($p->metrics ?? '{}', true);
                $fields = [$p->slot, $p->network, $p->body, $p->delivery ?? $p->state, $p->remote_id, $m['views'] ?? null, $m['likes'] ?? null, $m['comments'] ?? null, $m['shares'] ?? null, $m['checked'] ?? null];
                fputcsv($f, array_map(fn ($s) => preg_match('/^\s*[=+@-]/u', (string) $s) ? "'".$s : $s, $fields), ';', '"', '');
            }
            fclose($f);
        }, "chellsocial-$brand.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function plans(Request $r, int $brand)
    {
        abort_unless(auth()->id() === config('studio.superuser'), 403);
        $v = $r->validate(['plan' => 'required|in:Local,Prueba,Profesional,Empresa', 'paid_until' => 'nullable|date_format:Y-m-d', 'suspended' => 'required|boolean']);
        if($v['plan']==='Prueba'&&empty($v['paid_until'])){
            $days=(int)(Platform::get('access')['days']??0);
            if(!$days)return back()->withErrors(['plan'=>'Define una fecha de fin o configura los días de prueba.']);
            $v['paid_until']=now(BrandClock::zone($brand))->addDays($days)->toDateString();
        }
        DB::table('brands')->where('id', $brand)->update($v + ['updated_at' => now()]);
        (new \App\Services\Pro($brand))->logEvent('activity',auth()->user()->name.' · Plan '.$v['plan'].' · '.($v['suspended']?'Suspendida':'Activa').' · '.($v['paid_until']??'Sin vencimiento'));

        return back()->with('notice', 'Estado administrativo guardado.');
    }

    public function campaign101(Request $r,int $brand)
    {
        $b=$this->access($brand,true);
        foreach(['compose','agenda'] as $rule)\App\Services\Workspace27::check($brand,$rule,$b->role);
        $data=$r->validate([
            'name'=>'required|string|max:80','goal'=>'nullable|string|max:150',
            'start'=>'required|date_format:Y-m-d','time'=>'required|date_format:H:i',
            'count'=>'required|integer|between:1,40','interval'=>'required|integer|between:1,30',
            'channels'=>'required|array|min:1|max:5','channels.*'=>['distinct',Rule::in(self::NETWORKS)],
            'body'=>'required|string|max:4000'
        ]);
        $start=\Carbon\CarbonImmutable::parse($data['start'].' '.$data['time'],BrandClock::zone($brand));
        if($start->isPast())return back()->withErrors(['start'=>'Selecciona una fecha y hora futuras.'])->withInput();
        return DB::transaction(function()use($brand,$data,$start){
            \App\Services\Renewal::lock($brand);
            \App\Services\Platform::capacity($brand);
            $ids=[];
            for($i=0;$i<$data['count'];$i++){
                $date=$start->addDays($i*$data['interval']);
                foreach($data['channels'] as $net){
                    $slot=$date->toDateTimeString();
                    if($this->posts($brand)->where(['slot'=>$slot,'network'=>$net])->exists())
                        throw \Illuminate\Validation\ValidationException::withMessages(['time'=>"Horario ocupado en $net · $slot. No se crearon borradores."]);
                    $body=strtr($data['body'],['{numero}'=>(string)($i+1),'{fecha}'=>$date->format('d/m/Y'),'{red}'=>$net]);
                    $ids[]=DB::table('social_posts')->insertGetId(['brand_id'=>$brand,'network'=>$net,'body'=>$body,'slot'=>$slot,'state'=>'Borrador','created_at'=>now(),'updated_at'=>now()]);
                }
            }
            // Keep the template for future draft copies.
            (new \App\Services\Centro($brand))->put('campaign101',(string)\Illuminate\Support\Str::uuid(),$data+['ids'=>$ids,'end'=>$date->toDateString()]);
            return redirect("/empresa/$brand?page=campana")->with('notice',count($ids).' borradores creados. Sin envíos.');
        });
    }

    public function replicate(int $brand, December $campaign)
    {
        abort_unless($this->access($brand, true)->role === 'Admin', 403);
        try {
            [$count,$skips,$busy] = $campaign->copy($brand);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['copy' => get_class($e) === \RuntimeException::class ? $e->getMessage() : 'No se completó la copia. Revisa el almacenamiento y el calendario.']);
        }

        return redirect()->route('brand', [$brand, 'page' => 'campana'])->with('notice', "Se crearon $count publicaciones locales. Ya existían $skips. Horarios ocupados: ".count($busy).'. '.implode(', ', $busy));
    }

    public function result(Request $r, int $brand, int $id)
    {
        abort_unless($this->access($brand, true)->role === 'Admin', 403);
        $post = $this->posts($brand)->whereNotNull('dec_piece')->find($id);
        abort_unless($post, 404);
        $v = $r->validate(['status' => 'required|in:Pendiente,Publicada,Fallida', 'actual' => 'nullable|date_format:Y-m-d\\TH:i', 'likes' => 'nullable|integer|min:0|max:999999999', 'comments' => 'nullable|integer|min:0|max:999999999']);
        if ($v['actual'] ?? null) {
            $v['actual'] = str_replace('T', ' ', $v['actual']);
            if ($v['actual'] > now(BrandClock::zone($brand))->format('Y-m-d H:i')) {
                return back()->withErrors(['actual' => 'La hora real no puede estar en el futuro.']);
            }
        }
        unset($v['status']);
        $previous=json_decode($post->dec_report??'{}',true);
        if (isset($previous['status'])) $v['status']=$previous['status'];
        $v = array_filter($v, fn ($x) => $x !== null);
        $this->posts($brand)->where('id', $id)->update(['dec_report' => json_encode($v)]);

        return back()->with('notice', 'Medición guardada.');
    }

    public function sendFacebook(Request $r, int $brand)
    {
        abort_unless($this->access($brand, true)->role === 'Admin', 403);
        $r->validate(['confirm' => 'accepted', 'page' => 'required|string']);
        $meta = new MetaPublisher;
        $count = DB::transaction(function () use ($brand, $meta, $r) {
            $page = DB::table('meta_pages')->where('brand_id', $brand)->lockForUpdate()->first();
            abort_unless(config('delivery.live') && $page && $page->page === $r->input('page'), 403);
            $items = $this->posts($brand)->whereNotNull('dec_piece')->where('network', 'Facebook')->where('state', 'Planificada')->whereNull('delivery')->where('slot', '>', now(BrandClock::zone($brand)))->lockForUpdate()->get();
            $source = collect((new December)->source())->keyBy('piece');
            $n = 0;
            foreach ($items as $p) {
                $item = $source->get($p->dec_piece);
                if (! $item || $item['slot'] !== $p->slot || $p->body !== $item['text'] || ! $p->image || $meta->check($p, true) || hash_file('sha256', Storage::disk('local')->path($p->image)) !== $item['hash']) {
                    continue;
                }
                $n += $this->posts($brand)->where('id', $p->id)->whereNull('delivery')->update(['delivery' => 'En cola', 'destination' => $page->page, 'nonce' => Str::random(42), 'result' => 'Campaña diciembre · Facebook', 'updated_at' => now()]);
            }

            return $n;
        });

        return back()->with('notice', "Facebook: $count piezas nuevas autorizadas. Consulta el total en cola debajo. Se omiten piezas modificadas, anteriores o en cola.");
    }
}
