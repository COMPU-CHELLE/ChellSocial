<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\FacebookController;
use App\Http\Controllers\PlannerController as Planner;
use App\Services\MetaPublisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware(\App\Services\Factor31::class)->group(function(){
Route::middleware(\App\Services\Access28::class)->group(function(){
// Página web pública de ChellSocial
Route::view('/', 'chell.inicio');
Route::view('/terminos', 'chell.terminos');
Route::view('/privacidad', 'chell.privacidad');
Route::view('/documentacion', 'chell.documentacion');
Route::view('/eliminacion-de-datos', 'chell.eliminacion-de-datos');

// Acceso al sistema
Route::middleware('guest')->group(function () {
    Route::view('/ingresar', 'account', ['mode' => 'login'])->name('login');
    Route::match(['get','post'],'/elegir-empresa',[Account::class,'choose'])->middleware('throttle:20,1');
    Route::get('/registro',function(){
        abort_unless(\App\Services\Platform::registration(),404);
        return view('account',['mode'=>'register']);
    });
    Route::view('/recuperar', 'account', ['mode' => 'forgot'])->name('password.request');
    Route::get('/clave/{token}', fn (string $token) => view('account', ['mode' => 'reset', 'token' => $token]))->name('password.reset');
    Route::post('/cuenta/{mode}', [Account::class, 'submit'])->middleware('throttle:6,1');
});
Route::middleware('auth')->group(function () {
    Route::get("/adjunto/{brand}/{key}",[\App\Services\Desk103::class,"download"])->whereNumber("brand")->whereUuid("key");
    Route::get("/ayuda",[\App\Services\Desk103::class,"index"]);
    Route::post("/ayuda/{brand}",[\App\Services\Desk103::class,"save"])->whereNumber("brand")->middleware("throttle:15,1");
    Route::get("/recibo/{brand}/{receipt}",[\App\Services\Desk103::class,"receipt"])->whereNumber("brand")->whereUuid("receipt");
    Route::post('/plataforma/{action}',[\App\Http\Controllers\PlatformController::class,'save'])->middleware('throttle:30,1');
    Route::post('/facebook/elegir',[FacebookController::class,'choose'])->middleware('throttle:15,1');
    Route::post('/empresa/{brand}/quitar-meta',[FacebookController::class,'unlink'])->whereNumber('brand');
    Route::post('/salir', [Account::class, 'logout']);
    Route::get('/dashboard', [Planner::class, 'home'])->name('dashboard');
    Route::post('/empresa/{brand}/campanas',[Planner::class,'campaign101'])->whereNumber('brand')->middleware('throttle:10,1');
    Route::post('/empresa', [Planner::class, 'create']);
    Route::prefix('/empresa/{brand}')->where(['brand' => '[0-9]+'])->group(function () {
        Route::get('/', [Planner::class, 'show'])->name('brand');
        Route::post('/envio/{id}', [Planner::class, 'delivery'])->whereNumber('id')->middleware('throttle:60,1');
        Route::get('/informe', [Planner::class, 'report']);
        Route::post('/plan', [Planner::class, 'plans']);
        Route::post('/arte', [Planner::class, 'artwork'])->middleware('throttle:3,1');
        Route::post('/replicar', [Planner::class, 'replicate'])->middleware('throttle:4,1');
        Route::post('/facebook-diciembre', [Planner::class, 'sendFacebook'])->middleware('throttle:4,1');
        Route::post('/medir/{id}', [Planner::class, 'result'])->whereNumber('id');
        Route::post('/generate', [Planner::class, 'generate'])->middleware('throttle:10,1');
        Route::post('/batch', [Planner::class, 'batch'])->middleware('throttle:10,1');
        Route::post('/profile', [Planner::class, 'profile'])->middleware('throttle:10,1');
        Route::post('/settings', [Planner::class, 'settings'])->middleware('throttle:10,1');
        Route::post('/upload', [Planner::class, 'upload'])->middleware('throttle:10,1');
        Route::match(['get', 'post'], '/file/{id}', [Planner::class, 'file'])->whereNumber('id');
        Route::post('/equipo', [Planner::class, 'team']);
        Route::post('/guardar/{id?}', [Planner::class, 'save'])->whereNumber('id');
        Route::post('/papelera/{code}',[Planner::class,'trash'])->whereUuid('code');
        Route::post('/retirar/{id}', [Planner::class, 'remove'])->whereNumber('id');
        Route::get('/imagen/{id}', [Planner::class, 'image'])->whereNumber('id');
    });
});

Route::get('/meta/imagen/{id}/{nonce}', function (int $id, string $nonce, MetaPublisher $meta) {
    abort_unless(config('delivery.live'), 404);

    $p = DB::table('social_posts')
        ->where('id', $id)
        ->where('nonce', $nonce)
        ->where('network', 'Instagram')
        ->whereIn('delivery', ['Enviando', 'Esperando', 'Procesando'])
        ->first();

    abort_unless($p && $p->image, 404);

    return response($meta->jpeg($p), 200, [
        'Content-Type' => 'image/jpeg',
        'Cache-Control' => 'private, no-store'
    ]);
})->name('meta.image')->middleware(['signed:relative', 'throttle:90,1'])->whereNumber('id');

Route::middleware(['auth', 'throttle:15,1'])->group(function () {
    Route::post('/empresa/{brand}/canal/{net}', [ChannelController::class, 'start'])->whereNumber('brand');
    Route::get('/canales/{net}/regreso', [ChannelController::class, 'finish']);
});

Route::middleware(['auth', 'throttle:10,1'])->group(function () {
    Route::post('/empresa/{brand}/facebook', [FacebookController::class, 'start'])->whereNumber('brand');
    Route::get('/facebook/regreso', [FacebookController::class, 'finish'])->name('facebook.return');
});

Route::middleware(['auth','throttle:12,1'])->group(function () {
    Route::post('/empresa/{brand}/conexion/{net}', [\App\Http\Controllers\SocialSettingsController::class,'save'])->whereNumber('brand');
    Route::post('/empresa/{brand}/instagram-diciembre', [\App\Http\Controllers\SocialSettingsController::class,'campaign'])->whereNumber('brand');
});

\Illuminate\Support\Facades\Route::post('/empresa/{brand}/tiktok-lote', \App\Http\Controllers\TikTokBatchController::class)
    ->whereNumber('brand')->middleware(['auth','throttle:6,1']);


\Illuminate\Support\Facades\Route::post('/empresa/{brand}/youtube-lote', \App\Http\Controllers\YouTubeBatchController::class)
    ->whereNumber('brand')->middleware(['auth','throttle:6,1']);

Route::middleware(['auth','throttle:60,1'])->match(['get','post'],'/empresa/{brand}/centro/{tab}',\App\Http\Controllers\CentroController::class)->whereNumber('brand')->whereIn('tab',['analisis','informes','bandeja']);

Route::middleware(['auth','throttle:10,1'])->group(function(){
 Route::post('/empresa/{brand}/linkedin',[\App\Services\LinkedChannel::class,'start'])->whereNumber('brand');
 Route::get('/linkedin/regreso',[\App\Services\LinkedChannel::class,'finish']);
});

Route::match(['get','post'],'/empresa/{brand}/avisos',\App\Http\Controllers\AvisosController::class)
    ->middleware(['auth','throttle:40,1'])->whereNumber('brand');

Route::match(['get','post'],'/empresa/{brand}/pro/{tab}',\App\Http\Controllers\ProController::class)
 ->middleware(['auth','throttle:20,1'])->whereNumber('brand')->whereIn('tab',['salud','crm','ideas','move','copy','excel','plantilla','batch100','template100']);
Route::get('/empresa/{brand}/avatar/{key}',[\App\Http\Controllers\MediaController::class,'avatar'])->middleware(['auth','throttle:30,1'])->whereNumber('brand')->where('key','[a-f0-9]{64}');
Route::get('/empresa/{brand}/foto/{id}',[\App\Http\Controllers\MediaController::class,'photo'])->middleware('auth')->whereNumber('brand')->whereUuid('id');
Route::get('/media/temporal/{brand}/{id}',[\App\Http\Controllers\MediaController::class,'photo'])->name('pro.photo')->middleware(['signed','throttle:90,1'])->whereNumber('brand')->whereUuid('id');
Route::get('/avisos/tono.wav',[\App\Http\Controllers\MediaController::class,'tone'])->middleware('auth');

Route::middleware(['auth','throttle:15,1'])->group(function(){
 Route::match(['get','post'],'/mi-foto',[\App\Http\Controllers\Team21Controller::class,'photo']);
 Route::post('/empresa/{brand}/invitar',[\App\Http\Controllers\Team21Controller::class,'invite'])->whereNumber('brand');
});
Route::match(['get','post'],'/invitacion/{key}',[\App\Http\Controllers\Team21Controller::class,'accept'])->middleware('throttle:12,1')->where('key','[a-zA-Z0-9]{60}');

Route::post('/empresa/{brand}/preferencias/{section}',[Planner::class,'workspace'])
    ->middleware(['auth','throttle:40,1'])->whereNumber('brand')->whereIn('section',['alerts','permissions','folder','version']);

Route::middleware(['auth','throttle:30,1'])->group(function(){
    Route::get('/soporte',[\App\Http\Controllers\Support28Controller::class,'index']);
    Route::match(['get','post'],'/soporte/archivo',\App\Services\Archive33::class)->middleware('throttle:10,1,archive33');
    Route::post('/soporte/{action}',[\App\Http\Controllers\Support28Controller::class,'save'])->whereIn('action',['upload','company','crm','user'])->middleware('throttle:6,1,support28');
    Route::post('/empresa/{brand}/visibilidad',[\App\Http\Controllers\Support28Controller::class,'visibility'])->whereNumber('brand');
});
});

Route::post('/soporte/operaciones/{operation}',\App\Http\Controllers\Operations29Controller::class)
    ->middleware(['auth','throttle:6,1,ops29'])->whereIn('operation',['renew','transfer','restore']);

Route::post('/empresa/{brand}/multimedia/papelera/{key}',\App\Http\Controllers\MediaBin30Controller::class)
 ->whereNumber('brand')->whereUuid('key')->middleware(['auth',\App\Services\Access28::class,'throttle:12,1,bin30']);

Route::post('/soporte/mantenimiento',function(\Illuminate\Http\Request $r){
    abort_unless(\App\Services\Access28::support(),403);
    $r->validate(['current_password'=>'required|current_password']);
    if(in_array(\App\Services\Platform::get('release.status')['state']??'',['Instalando','Pendiente']))return back()->withErrors(['views'=>'Espera a que finalice la actualización.']);
    abort_if(\Illuminate\Support\Facades\Artisan::call('view:clear')!==0,500);
    return back()->with('notice','Vistas compiladas eliminadas. Se regenerarán automáticamente.');
})->middleware(['auth','throttle:3,1,maintenance30']);
Route::match(['get','post'],'/segundo-factor',[\App\Services\Factor31::class,'challenge'])->middleware(['auth','throttle:8,1,otp31']);
Route::post('/soporte/activar-factor',function(\Illuminate\Http\Request $r){
    abort_unless(\App\Services\Access28::support()&&!\App\Services\Factor31::state(),403);
    $r->validate(['current_password'=>'required|current_password']);
    session(['setup31'=>['key'=>base64_encode(random_bytes(20)),'id'=>bin2hex(random_bytes(16)),'expires'=>time()+600]]);
    return redirect('/soporte?page=admin#security31');
})->middleware(['auth','throttle:4,1,enroll31']);
Route::post('/soporte/verificar/archivos',function(){
    abort_unless(\App\Services\Access28::support(),403);
    try{
        $n=\App\Services\Security31::integrity();
        return back()->with('notice',"Coinciden $n archivos de la última actualización firmada.");
    }catch(\Throwable){
        \App\Services\Security31::alert('No se pudo confirmar la integridad de la última actualización.');
        return back()->withErrors(['package'=>'Revisa la versión, la firma del respaldo y los archivos instalados.']);
    }
})->middleware(['auth','throttle:3,1,integrity31']);
});

Route::post('/soporte/pagos/registrar',[\App\Services\Launch::class,'payment'])->middleware(['auth',\App\Services\Factor31::class,'throttle:12,1']);
Route::post('/cuenta/sesiones/cerrar',[\App\Services\Launch::class,'close'])->middleware(['auth',\App\Services\Factor31::class,'throttle:5,1']);

Route::post('/soporte/copias-diarias',function(\Illuminate\Http\Request $r){
    abort_unless(\App\Services\Access28::support(),403);
    $v=$r->validate(['current_password'=>'required|current_password','keep'=>'required|integer|in:0,3,7,14,30']);
    \App\Services\Platform::put('auto103',['keep'=>(int)$v['keep']]);
    return back()->with('notice','Preferencia de copias guardada.');
})->middleware(['auth',\App\Services\Factor31::class,'throttle:3,1,auto103']);

Route::post('/soporte/cartera/{brand}',[\App\Services\Ledger105::class,'create'])
    ->whereNumber('brand')->middleware(['auth',\App\Services\Factor31::class,'throttle:12,1,ledger105']);
