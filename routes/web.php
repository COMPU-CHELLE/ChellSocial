<?php

use App\Http\Controllers\AccountController as Account;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\FacebookController;
use App\Http\Controllers\PlannerController as Planner;
use App\Services\MetaPublisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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
    Route::get('/registro',function(){
        abort_unless(\App\Services\Platform::registration(),404);
        return view('account',['mode'=>'register']);
    });
    Route::view('/recuperar', 'account', ['mode' => 'forgot'])->name('password.request');
    Route::get('/clave/{token}', fn (string $token) => view('account', ['mode' => 'reset', 'token' => $token]))->name('password.reset');
    Route::post('/cuenta/{mode}', [Account::class, 'submit'])->middleware('throttle:6,1');
});
Route::middleware('auth')->group(function () {
    Route::post('/plataforma/{action}',[\App\Http\Controllers\PlatformController::class,'save'])->middleware('throttle:30,1');
    Route::post('/facebook/elegir',[FacebookController::class,'choose'])->middleware('throttle:15,1');
    Route::post('/empresa/{brand}/quitar-meta',[FacebookController::class,'unlink'])->whereNumber('brand');
    Route::post('/salir', [Account::class, 'logout']);
    Route::get('/dashboard', [Planner::class, 'home'])->name('dashboard');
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
 ->middleware(['auth','throttle:20,1'])->whereNumber('brand')->whereIn('tab',['salud','crm','ideas','move','copy','excel','plantilla']);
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
    ->middleware(['auth','throttle:40,1'])->whereNumber('brand')->whereIn('section',['alerts','permissions','folder']);

Route::middleware(['auth','throttle:30,1'])->group(function(){
    Route::get('/soporte',[\App\Http\Controllers\Support28Controller::class,'index']);
    Route::post('/soporte/{action}',[\App\Http\Controllers\Support28Controller::class,'save'])->whereIn('action',['upload','company','crm'])->middleware('throttle:6,1,support28');
    Route::post('/empresa/{brand}/visibilidad',[\App\Http\Controllers\Support28Controller::class,'visibility'])->whereNumber('brand');
});
});
