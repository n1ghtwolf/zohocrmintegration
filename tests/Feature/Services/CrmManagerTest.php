<?php

namespace Tests\Feature\Services;

use App\Contracts\Crm\CrmProviderContract;
use App\Facades\Crm;
use App\Services\Crm\CrmManager;
use App\Services\Crm\Zoho\ZohoCrmProvider;
use Tests\TestCase;

class CrmManagerTest extends TestCase
{
    public function test_it_resolves_from_container(): void
    {
        $manager = $this->app->make(CrmManager::class);

        $this->assertInstanceOf(CrmManager::class, $manager);
    }

    public function test_default_driver_returns_zoho_provider(): void
    {
        $manager = $this->app->make(CrmManager::class);
        $driver = $manager->driver();

        $this->assertInstanceOf(CrmProviderContract::class, $driver);
        $this->assertInstanceOf(ZohoCrmProvider::class, $driver);
    }

    public function test_contract_binding_resolves_to_default_driver(): void
    {
        $provider = $this->app->make(CrmProviderContract::class);

        $this->assertInstanceOf(ZohoCrmProvider::class, $provider);
    }

    public function test_facade_resolves_manager(): void
    {
        $driver = Crm::driver();

        $this->assertInstanceOf(CrmProviderContract::class, $driver);
    }

    public function test_manager_is_singleton(): void
    {
        $first = $this->app->make(CrmManager::class);
        $second = $this->app->make(CrmManager::class);

        $this->assertSame($first, $second);
    }
}
