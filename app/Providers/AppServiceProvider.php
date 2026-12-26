<?php

namespace App\Providers;

use App\Services\Integrations;
use App\Services\Pro;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(RouteMatched::class, function ($event) {
            if (! $event->request->is('empresa/*', 'cuenta/*', 'plataforma/*')) {
                return;
            }
            Integrations::apply();
        });
        Event::listen(CommandStarting::class, function ($event) {
            if (str_starts_with((string) $event->command, 'chell:') || in_array($event->command, ['schedule:run', 'schedule:work'])) {
                Integrations::apply();
            }
        });
        Event::listen(RequestHandled::class, function ($event) {
            try { \App\Services\Audit29::record($event); } catch (\Throwable $error) { report($error); }
            $r = $event->request;
            if (! $r->isMethod('post') || $r->input('action') === 'autoInbox' || ! $r->route() || ! auth()->check() || $r->is('*/avisos')) {
                return;
            }
            $brand = (int) $r->route('brand');
            if (! $brand || $event->response->getStatusCode() >= 400) {
                return;
            }
            try {
                $role = DB::table('brand_members')->where(['brand_id' => $brand, 'user_id' => auth()->id()])->exists();
                if (! $role && auth()->id() !== config('studio.superuser')) {
                    return;
                }
                $name = auth()->user()->name;
                $op = $r->route('tab') ?: str_replace('empresa/{brand}/', '', $r->route()->uri());
                $action = $r->input('action');
                if (is_string($action) && preg_match('/^[a-zA-Z]{2,20}$/D', $action)) {
                    $op .= ' · '.$action;
                }
                $result = $r->session()->has('errors') ? ' · Revisar' : '';
                (new Pro($brand))->logEvent('activity', "$name · $op$result");
            } catch (\Throwable) {
            }
        });
    }
}
