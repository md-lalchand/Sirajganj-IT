<?php

namespace Sirajganj\CmsAddons;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Sirajganj\CmsAddons\Services\CmsAddonSettings;
use Sirajganj\CmsAddons\Support\TenantContext;

class CmsAddonsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->mergeConfigFrom(__DIR__.'/../config/cms-addons.php', 'cms-addons');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'cms-addons');
        View::composer('*', function ($view): void {
            $view->with('cmsAddonSettings', app(CmsAddonSettings::class));
        });
        $this->publishes([
            __DIR__.'/../config/cms-addons.php' => config_path('cms-addons.php'),
        ], 'cms-addons-config');
    }
}
