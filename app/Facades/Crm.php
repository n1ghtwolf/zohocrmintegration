<?php

namespace App\Facades;

use App\Services\Crm\CrmManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Contracts\Crm\CrmProviderContract driver(?string $driver = null)
 *
 * @see CrmManager
 */
class Crm extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CrmManager::class;
    }
}
