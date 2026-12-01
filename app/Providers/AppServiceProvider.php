<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Canal do código de verificação do login do cliente. LogOtpChannel é só para desenvolvimento
        // (recusa operar em produção): para produção é preciso um provedor real de SMS/WhatsApp.
        $this->app->bind(\App\Contracts\OTPServiceInterface::class, \App\Services\OTP\LogOtpChannel::class);

        // Provedor de rotas da estimativa de deslocamento do instalador (ver docs/ROTAS.md)
        $this->app->bind(\App\Services\Routing\RoutingProvider::class, \App\Services\Routing\OpenRouteService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Permissões sobre solicitações e visitas (o resto é por middleware de papel: admin, is_professional, is_customer)
        Gate::policy(\App\Models\ServiceRequest::class, \App\Policies\ServiceRequestPolicy::class);
        Gate::policy(\App\Models\Visit::class, \App\Policies\VisitPolicy::class);

        // Disco "database": arquivos enviados guardados no banco (ver DatabaseFilesystemAdapter)
        \Illuminate\Support\Facades\Storage::extend('database', function ($app, array $config) {
            $adapter = new \App\Support\Storage\DatabaseFilesystemAdapter();

            return new \Illuminate\Filesystem\FilesystemAdapter(new \League\Flysystem\Filesystem($adapter, $config), $adapter, $config);
        });

        // Identidade visual da empresa (nome e logotipo) nos layouts
        \Illuminate\Support\Facades\View::composer([
            'layouts.app', 'layouts.guest', 'layouts.sidebar',
            'components.client-layout', 'auth.login', 'site.home',
        ], \App\View\Composers\BrandingComposer::class);

        // Badges de pendências no menu lateral do painel
        \Illuminate\Support\Facades\View::composer('layouts.sidebar', \App\View\Composers\AdminSidebarComposer::class);
    }
}
