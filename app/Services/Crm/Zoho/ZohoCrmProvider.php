<?php

namespace App\Services\Crm\Zoho;

use App\Contracts\Crm\CrmProviderContract;
use App\Dto\Crm\AccountData;
use App\Dto\Crm\CrmRecordResult;
use App\Dto\Crm\DealData;

class ZohoCrmProvider implements CrmProviderContract
{
    public function __construct(
        private readonly ZohoApiClient $apiClient,
    ) {}

    public function createAccount(AccountData $account): CrmRecordResult
    {
        try {
            $details = $this->apiClient->createRecord('Accounts', $account->toZohoPayload());

            return CrmRecordResult::successful($details['id'], 'zoho', 'Accounts');
        } catch (\RuntimeException $e) {
            return CrmRecordResult::failed($e->getMessage(), 'zoho', 'Accounts');
        }
    }

    public function createDeal(DealData $deal): CrmRecordResult
    {
        try {
            $details = $this->apiClient->createRecord('Deals', $deal->toZohoPayload());

            return CrmRecordResult::successful($details['id'], 'zoho', 'Deals');
        } catch (\RuntimeException $e) {
            return CrmRecordResult::failed($e->getMessage(), 'zoho', 'Deals');
        }
    }

    /**
     * @return array{account: CrmRecordResult, deal: CrmRecordResult}
     */
    public function createDealWithAccount(DealData $deal, AccountData $account): array
    {
        $accountResult = $this->createAccount($account);

        if (! $accountResult->success) {
            return [
                'account' => $accountResult,
                'deal' => CrmRecordResult::failed(
                    'Account creation failed, deal was not created.',
                    'zoho',
                    'Deals'
                ),
            ];
        }

        $dealWithAccount = $deal->withAccountId($accountResult->id);
        $dealResult = $this->createDeal($dealWithAccount);

        return [
            'account' => $accountResult,
            'deal' => $dealResult,
        ];
    }
}
