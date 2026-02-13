<?php

namespace App\Services\Crm;

use App\Contracts\Crm\CrmProviderContract;
use App\Contracts\Crm\TokenStorageContract;
use App\Services\Crm\Zoho\ZohoApiClient;
use App\Services\Crm\Zoho\ZohoCrmProvider;
use App\Services\Crm\Zoho\ZohoTokenService;
use Illuminate\Support\Manager;

/**
 * @method CrmProviderContract driver(?string $driver = null)
 */
class CrmManager extends Manager
{
    /** @var array<string, TokenStorageContract> */
    protected array $tokenServices = [];

    public function getDefaultDriver(): string
    {
        return $this->config->get('crm.default', 'zoho');
    }

    public function getTokenService(?string $driver = null): TokenStorageContract
    {
        $driver ??= $this->getDefaultDriver();

        if (! isset($this->tokenServices[$driver])) {
            $this->driver($driver);
        }

        return $this->tokenServices[$driver];
    }

    public function createZohoDriver(): CrmProviderContract
    {
        $config = $this->config->get('crm.providers.zoho');

        $tokenService = new ZohoTokenService($config);
        $this->tokenServices['zoho'] = $tokenService;

        $apiClient = new ZohoApiClient($tokenService, $config);

        return new ZohoCrmProvider($apiClient);
    }
}
