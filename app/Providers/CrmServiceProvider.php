<?php

namespace App\Providers;

use App\Contracts\Crm\CrmProviderContract;
use App\Services\Crm\CrmManager;
use Illuminate\Support\ServiceProvider;

class CrmServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('crm.php'), 'crm');

        $this->app->singleton(CrmManager::class, function ($app) {
            return new CrmManager($app);
        });

        $this->app->bind(CrmProviderContract::class, function ($app) {
            return $app->make(CrmManager::class)->driver();
        });
    }
}
