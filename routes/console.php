<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('chell:campana {email} {--empresa=}', function () {
    $query = DB::table('brands')->join('brand_members', 'brands.id', '=', 'brand_members.brand_id')
        ->join('users', 'users.id', '=', 'brand_members.user_id')
        ->where('users.email', strtolower($this->argument('email')))->where('brand_members.role', 'Admin');
    if ($this->option('empresa')) {
        $query->where('brands.id', (int) $this->option('empresa'));
    }
    $brands = $query->get(['brands.id', 'brands.name']);
    if ($brands->count() !== 1) {
        $this->error('Indica el correo del administrador y, si tiene varias empresas, añade --empresa=ID.');
        foreach ($brands as $b) {
            $this->line($b->id.' '.$b->name);
        }

        return 1;
    }
    $brand = $brands->first();
    $folder = resource_path('campana/');
    $handle = fopen($folder.'calendario.csv', 'r');
    fgetcsv($handle, escape: '');
    $rows = [];
    while ($row = fgetcsv($handle, escape: '')) {
        [$num,$day,$hour,$zone,$net,$file,$body] = $row;
        if (! preg_match('/^[0-9]{2}_[0-9]{2}_DIC_[0-9]{4}\.png$/D', $file) || ! is_file($folder.$file) || $zone !== 'America/Bogota' || $net !== 'instagram') {
            throw new RuntimeException('Archivo de campaña no válido.');
        }
        $rows[] = [$day.' '.$hour.':00', $file, $body];
    }
    fclose($handle);
    if (count($rows) !== 20) {
        throw new RuntimeException('Faltan publicaciones.');
    }
    $written = [];
    try {
        $count = DB::transaction(function () use ($rows, $brand, $folder, &$written) {
            $owner = DB::table('brands')->where('id', $brand->id)->lockForUpdate()->first();
            if ($owner->campaign_imported_at) {
                return 0;
            }
            foreach ($rows as [$slot,$file,$body]) {
                $key = ['brand_id' => $brand->id, 'network' => 'Instagram', 'slot' => $slot];
                if (DB::table('social_posts')->where($key)->exists()) {
                    continue;
                }
                $path = 'brands/'.$brand->id.'/'.Str::uuid().'.png';
                (new \App\Services\Pro($brand->id))->quota(filesize($folder.$file));
                if (! Storage::disk('local')->put($path, file_get_contents($folder.$file))) {
                    throw new RuntimeException('No se pudo guardar la imagen.');
                }
                $written[] = $path;
                DB::table('social_posts')->insert($key + ['body' => $body, 'image' => $path, 'state' => 'Borrador', 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('brands')->where('id', $brand->id)->update(['campaign_imported_at' => now()]);

            return count($written);
        });
    } catch (Throwable $e) {
        foreach ($written as $file) {
            Storage::disk('local')->delete($file);
        }
        throw $e;
    }
    $this->info($brand->name." · Borradores añadidos: $count. No se enviaron a redes.");

    return 0;
})->purpose('Copia local de la campaña de diciembre de 2026');

use App\Services\BrandClock;
use App\Services\DailyDrafts;
use App\Services\December;
use App\Services\Insights;
use App\Services\MetaPublisher;
use App\Services\VideoService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schedule;

Artisan::command('chell:meta {brand} {page}', function (MetaPublisher $meta) {
    $brand = (int) $this->argument('brand');
    $page = $this->argument('page');
    if (! ctype_digit($page) || ! DB::table('brands')->where('id', $brand)->exists()) {
        $this->error('Verifica la empresa y el ID de la página.');

        return 1;
    }
    if (DB::table('social_posts')->where('brand_id', $brand)->whereIn('network', ['Facebook', 'Instagram'])->whereIn('delivery', ['En cola', 'Enviando', 'Esperando', 'Procesando'])->exists()) {
        $this->error('Primero completa o cancela los envíos pendientes.');

        return 1;
    }
    $token = $this->secret('Token de acceso de la página de Facebook', false);
    try {
        $ok = $token && $meta->connect($brand, $page, $token);
    } catch (Throwable) {
        $ok = false;
    }
    if (! $ok) {
        $this->error('No se pudo validar la página. Comprueba el token, la versión y los permisos.');

        return 1;
    }
    $this->info('Página verificada. Comprueba la cuenta vinculada en Redes sociales.');

    return 0;
})->purpose('Validar y guardar cifrado el token de página');
Artisan::command('chell:desconectar {brand}', function () {
    $id = (int) $this->argument('brand');
    DB::table('meta_pages')->where('brand_id', $id)->delete();
    DB::table('social_posts')->where('brand_id', $id)->whereIn('network', ['Facebook', 'Instagram'])->whereIn('delivery', ['En cola', 'Esperando'])->update(['delivery' => 'Revisar', 'result' => 'Conexión eliminada.']);
    $this->info('Credencial local eliminada. Un envío en curso podría completarse.');
});
Artisan::command('chell:enviar', function (MetaPublisher $meta) {
    Cache::put('chell_worker', now()->timestamp, 300);
    $this->info('Registros procesados: '.$meta->tick());
})->purpose('Procesar entregas autorizadas y simulaciones');
Schedule::command('chell:enviar')->everyMinute()->withoutOverlapping(15);
Artisan::command('chell:ideas', function (DailyDrafts $drafts) {
    $this->info($drafts->run());
})->purpose('Generar borradores para mañana con la API configurada');
Schedule::command('chell:ideas')->everyMinute()->when(fn () => config('delivery.draft_brand') > 0 && now(BrandClock::zone((int) config('delivery.draft_brand')))->format('H:i') === '18:00')->withoutOverlapping(10);

Artisan::command('chell:canal {brand} {network} {--quitar}', function (VideoService $service) {
    $brand = (int) $this->argument('brand');
    $network = $this->argument('network');
    if (! DB::table('brands')->where('id', $brand)->exists() || ! in_array($network, $service::NETWORKS, true)) {
        $this->error('Usa el ID de empresa y YouTube o TikTok.');

        return 1;
    }
    $key = ['brand_id' => $brand, 'network' => $network];
    if (DB::table('social_posts')->where($key)->whereIn('delivery', ['En cola', 'Enviando', 'Procesando', 'Esperando'])->exists()) {
        $this->error('Resuelve antes los envíos pendientes.');

        return 1;
    }
    if ($this->option('quitar')) {
        DB::table('channels')->where($key)->delete();
        $this->info('Token local eliminado.');

        return 0;
    }
    try {
        $token = $this->secret('Token OAuth de acceso', false);
        if (! $token) {
            throw new RuntimeException;
        }
        $label = $service->connect($brand, $network, $token);
        $this->info("Cuenta verificada: $label");

        return 0;
    } catch (Throwable) {
        $this->error('Cuenta no verificada. Revisa el token y sus permisos.');

        return 1;
    }
});
Artisan::command('chell:metricas {brand?}', function (Insights $metrics) {
    $n = 0;
    $total = 0;
    $posts = DB::table('social_posts')->where('delivery', 'Publicada')->whereNotNull('remote_id')->when($this->argument('brand'), fn ($q, $v) => $q->where('brand_id', (int) $v))->orderByDesc('sent_at')->limit(100)->get();
    foreach ($posts as $p) {
        $total++;
        try {
            $n += (int) $metrics->refresh($p);
        } catch (Throwable) {
        }
    }
    $this->info("Actualizadas $n de $total publicaciones.");
});
Artisan::command('chell:estado', function () {
    $this->line('ChellSocial 1.2 · diagnóstico sin envíos');
    $this->line('Base activa: '.DB::connection()->getDriverName());
    $this->line('GD: '.(function_exists('imagecreatefromstring') ? 'sí' : 'no').' · Tamaño PHP: '.ini_get('upload_max_filesize'));
    foreach (['delivery.live' => 'Meta', 'studio.tiktok' => 'TikTok', 'studio.youtube' => 'YouTube', 'studio.stats' => 'Sincronizar datos', 'studio.daily_images' => 'Imágenes de lote'] as $key => $label) {
        $this->line($label.' · '.(config($key) ? 'activado' : 'desactivado'));
    }
    $this->line('Tareas autorizadas pendientes: '.DB::table('social_posts')->whereIn('delivery', ['En cola', 'Esperando'])->count());
    $this->line('Borradores sin entrega: '.DB::table('social_posts')->where('state', 'Borrador')->whereNull('delivery')->count());
    $this->line('Usuarios administradores por empresa:');
    foreach (DB::table('brands')->join('brand_members', 'brands.id', '=', 'brand_members.brand_id')->where('role', 'Admin')->get() as $b) {
        $this->line('Empresa #'.$b->brand_id.' '.$b->name.' · Administrador #'.$b->user_id);
    }
});

Artisan::command('chell:replicar {brand?}', function (December $campaign) {
    $q = DB::table('brands')->whereNotNull('campaign_imported_at')->where('suspended', false);
    if ($this->argument('brand')) {
        $q->where('id', (int) $this->argument('brand'));
    } else {
        $q->whereRaw('LOWER(name) = ?', ['compuchelle']);
    }
    $brands = $q->get();
    if ($brands->count() !== 1) {
        $this->error('Consulta php artisan chell:estado y ejecuta php artisan chell:replicar ID_EMPRESA con la campaña de Instagram ya importada.');

        return 1;
    }
    $b = $brands->first();
    if ($b->paid_until && $b->paid_until < now('America/Bogota')->toDateString()) {
        return 1;
    }
    [$n,$skipped,$busy] = $campaign->copy($b->id);
    $this->info("$b->name · Creadas: $n. Existentes: $skipped. Sin envíos reales.");
    foreach ($busy as $slot) {
        $this->warn("Ocupado: $slot");
    }

    return 0;
})->purpose('Replicar el calendario de Instagram en Facebook, YouTube y TikTok');

Artisan::command('chell:revisar {brand=1}', function (MetaPublisher $meta) {
    $id = (int) $this->argument('brand');
    $company = DB::table('brands')->find($id);
    if (! $company) {
        $this->error('Empresa inexistente.');

        return 1;
    }
    $zone = BrandClock::zone($id);
    $this->info($company->name.' · '.$zone.' · '.now($zone)->format('Y-m-d H:i').' · revisión local sin envíos');
    $issues = 0;
    $warn = function ($text) use (&$issues) {
        $issues++;
        $this->warn($text);
    };
    if (app()->isProduction() && (config('app.debug') || ! str_starts_with(config('app.url'), 'https://'))) {
        $warn('Desactiva APP_DEBUG y usa APP_URL con HTTPS.');
    }
    $page = DB::table('meta_pages')->where('brand_id', $id)->first();
    $channels = DB::table('channels')->where('brand_id', $id)->get()->keyBy('network');
    foreach ([...$channels->all(), 'Meta' => $page] as $net => $c) {
        if (! $c) {
            continue;
        }
        try {
            Crypt::decryptString($c->secret);
            if (! empty($c->renewal)) {
                Crypt::decryptString($c->renewal);
            }
            $this->line("$net · credencial descifrable. Vigencia externa sin comprobar.");
        } catch (Throwable) {
            $warn("$net · no se pudo descifrar. Revisa APP_KEY.");
        }
    }
    $rows = DB::table('social_posts')->where('brand_id', $id)->get();
    foreach (December::NETS as $net) {
        $set = $rows->where('network', $net);
        $queue = $set->whereIn('delivery', ['En cola', 'Esperando', 'Procesando', 'Enviando'])->sortBy('slot');
        $this->line($net.' · en proceso o en cola '.$queue->count().' · publicadas '.$set->where('delivery', 'Publicada')->count().' · revisar '.$set->where('delivery', 'Revisar')->count().' · próxima '.($queue->first()->slot ?? '—'));
        $video = in_array($net, VideoService::NETWORKS, true);
        if ($queue->count() && ! ($video ? VideoService::enabled($net) : config('delivery.live'))) {
            $warn("$net · envío real desactivado con tareas pendientes.");
        }
        foreach ($queue as $p) {
            $target = $video ? ($channels->get($net)?->account) : MetaPublisher::target($p, $page);
            if (! $target || $p->destination !== $target) {
                $warn("#$p->id · destino diferente o ausente.");
            }
            if ($err = $meta->check($p, true)) {
                $warn("#$p->id · ".$err);
            }
            if ($p->slot < now($zone)->subMinutes(30)->format('Y-m-d H:i:s')) {
                $warn("#$p->id · horario vencido.");
            }
        }
    }
    $files = DB::table('brand_files')->where('brand_id', $id)->pluck('path')->concat($rows->pluck('image'))->filter()->unique();
    foreach ($files as $path) {
        if (! Storage::disk('local')->exists($path)) {
            $warn('Falta un archivo privado · '.basename($path));
        }
    }
    $this->line('Archivos referenciados · '.$files->count().' · alertas '.$issues);
    $this->line(Cache::get('chell_worker') ? 'Procesador detectado en los últimos cinco minutos.' : 'Sin señal reciente del procesador.');

    return $issues ? 1 : 0;
})->purpose('Validar archivos y cola sin acceder a redes ni mostrar secretos');

\Illuminate\Support\Facades\Schedule::call(function(){
 foreach(DB::table('brands')->where('suspended',false)->pluck('id') as $id){
 try{(new \App\Services\Centro($id))->snapshot();}catch(\Throwable $e){report($e);}
 }
})->name('centro-historial')->dailyAt('12:17')->withoutOverlapping(60);

Schedule::call(fn()=>\App\Services\ChellSync::run())->name('chell:sincronizar')->everyMinute()->withoutOverlapping(5);

Schedule::call(function(){
 foreach(DB::table('brands')->where('suspended',false)->pluck('id') as $id){
    try{(new \App\Services\Pro($id))->monthly();}catch(\Throwable $e){report($e);}
 }
})->name('chell-resumen-mensual')->hourlyAt(24)->withoutOverlapping(60);

Schedule::call(fn()=>\App\Services\PanelRelease::run())->name('chell:actualizacion')->everyMinute()->withoutOverlapping(12);

\Illuminate\Support\Facades\Artisan::command('chell:soporte {email}',function(){
    $mail=strtolower(trim($this->argument('email')));
    if(!filter_var($mail,FILTER_VALIDATE_EMAIL)||\App\Models\User::where('email',$mail)->exists()){
        $this->error('Usa un correo válido que no esté registrado.');
        return 1;
    }
    $pass=$this->secret('Contraseña de Soporte (12 a 72 caracteres)');
    if(strlen((string)$pass)<12||strlen($pass)>72||$pass!==$this->secret('Repite la contraseña')){
        $this->error('Comprueba la longitud y la confirmación.');
        return 1;
    }
    $u=\App\Models\User::create(['email'=>$mail,'name'=>($mail==='soporte@chellsocial.com'?'FABIAN ARRIETA':'Soporte'),'password'=>$pass]);
    $this->info('Cuenta creada sin privilegios. Para activar Soporte configura CHELL_SUPERADMIN_ID='.$u->id.' en .env y limpia la caché de configuración.');
});

Artisan::command('chell:copia {id?} {--recuperar-en-vacio}',function(){
    $id=$this->argument('id');
    if(!$id){
        if($this->option('recuperar-en-vacio'))return 1;
        $this->info(\App\Services\Snapshot30::create());
        return 0;
    }
    if(!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{12}$/D',$id))return 1;
    $path=\App\Services\Snapshot30::folder().'/'.$id.'.chell';
    $n=\App\Services\Snapshot30::verify($path,$id);
    $this->info("Copia verificada · $n filas");
    if(!$this->option('recuperar-en-vacio'))return 0;
    if(!app()->environment(['local','testing']))throw new \RuntimeException('Recupera en una base de pruebas aislada.');
    DB::transaction(function()use($path,$id){
        foreach(\App\Services\Snapshot30::TABLES as $t)if(DB::table($t)->exists())throw new \RuntimeException('La base debe estar vacía.');
        \App\Services\Snapshot30::verify($path,$id,function($table,$row){
            if($table==='cs_platform'&&in_array($row['code'],['release.status','snapshot.pending']))return;
            DB::table($table)->insert($row);
        });
    });
    $this->info('Datos recuperados. Mantén el cron apagado en esta copia.');
});

Artisan::command('chell:recuperar-factor',function(){
    $uid=(int)config('studio.superuser');
    if(!$uid||!$this->confirm('¿Desactivar el segundo factor de Soporte e invalidar su configuración?'))return 1;
    \App\Services\Platform::put('factor31.'.$uid,[]);
    \App\Services\Security31::alert('Segundo factor desactivado desde terminal. Configúralo de nuevo.');
});

Artisan::command('chell:revisar-paquete {base}',function(){
    $tag=$this->argument('base');
    if(!preg_match('/^v[0-9]+(?:\.[0-9]+){1,3}$/D',$tag))throw new \RuntimeException('Indica una etiqueta como v3.1.');
    $git=function(...$args){
        return (new \Symfony\Component\Process\Process(['git',...$args],base_path()))->mustRun()->getOutput();
    };
    if($git('status','--porcelain')!=='')throw new \RuntimeException('Revisa los cambios sin confirmar antes de continuar.');
    $paths=array_filter(explode("\0",$git('diff','--no-renames','--name-only','-z','refs/tags/'.$tag,'HEAD','--')));
    if(!$paths||count($paths)>250)throw new \RuntimeException('No hay cambios o superan los 250 archivos.');
    foreach($paths as $path){
        if(!preg_match('~^(app|routes|resources/views|tests)/[a-zA-Z0-9_./-]+[.]php$~D',$path)||str_contains($path,'..')||!is_file(base_path($path))||is_link(base_path($path)))throw new \RuntimeException('Cambio incompatible con actualización incremental.');
        $code=$git('show','HEAD:'.$path);
        if(strlen($code)>4194304)throw new \RuntimeException('Archivo demasiado grande.');
        \App\Services\Security31::checkCode($code);
        if(!str_ends_with($path,'.blade.php')){
            (new \Symfony\Component\Process\Process([PHP_BINARY,'-l']))->setInput($code)->mustRun();
        }
        $this->line($path);
    }
    $this->info('Revisión básica completada. Revisa el diff y ejecuta las pruebas antes de firmar.');
});

\Illuminate\Support\Facades\Schedule::call(fn()=>\App\Services\Archive33::automatic())
    ->name('archivo-comercial')->timezone('America/Bogota')->dailyAt('03:15')->withoutOverlapping(30);

Schedule::call(fn()=>\App\Services\Auto103::run())->name('chell-copias-diarias')->dailyAt('02:20')->timezone('America/Bogota')->withoutOverlapping(180);
