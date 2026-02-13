<?php

namespace App\Contracts\Crm;

use App\Dto\Crm\AccountData;
use App\Dto\Crm\CrmRecordResult;
use App\Dto\Crm\DealData;

interface CrmProviderContract
{
    public function createAccount(AccountData $account): CrmRecordResult;

    public function createDeal(DealData $deal): CrmRecordResult;

    /**
     * @return array{account: CrmRecordResult, deal: CrmRecordResult}
     */
    public function createDealWithAccount(DealData $deal, AccountData $account): array;
}
