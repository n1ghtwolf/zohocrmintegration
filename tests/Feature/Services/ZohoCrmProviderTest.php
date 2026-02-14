<?php

namespace Tests\Feature\Services;

use App\Dto\Crm\AccountData;
use App\Dto\Crm\DealData;
use App\Models\CrmToken;
use App\Services\Crm\Zoho\ZohoApiClient;
use App\Services\Crm\Zoho\ZohoCrmProvider;
use App\Services\Crm\Zoho\ZohoTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZohoCrmProviderTest extends TestCase
{
    use RefreshDatabase;

    private function makeProvider(): ZohoCrmProvider
    {
        $config = config('crm.providers.zoho');
        $tokenService = new ZohoTokenService($config);
        $apiClient = new ZohoApiClient($tokenService, $config);

        return new ZohoCrmProvider($apiClient);
    }

    public function test_create_account_returns_success(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [[
                    'code' => 'SUCCESS',
                    'details' => ['id' => '111000'],
                    'status' => 'success',
                ]],
            ]),
        ]);

        $result = $this->makeProvider()->createAccount(
            new AccountData(name: 'Acme Corp')
        );

        $this->assertTrue($result->success);
        $this->assertSame('111000', $result->id);
        $this->assertSame('zoho', $result->provider);
        $this->assertSame('Accounts', $result->entity);
    }

    public function test_create_deal_returns_success(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Deals' => Http::response([
                'data' => [[
                    'code' => 'SUCCESS',
                    'details' => ['id' => '222000'],
                    'status' => 'success',
                ]],
            ]),
        ]);

        $result = $this->makeProvider()->createDeal(
            new DealData(name: 'Big Deal', stage: 'Qualification')
        );

        $this->assertTrue($result->success);
        $this->assertSame('222000', $result->id);
        $this->assertSame('Deals', $result->entity);
    }

    public function test_create_deal_with_account_passes_account_id(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [[
                    'code' => 'SUCCESS',
                    'details' => ['id' => '333000'],
                    'status' => 'success',
                ]],
            ]),
            '*/crm/v7/Deals' => Http::response([
                'data' => [[
                    'code' => 'SUCCESS',
                    'details' => ['id' => '444000'],
                    'status' => 'success',
                ]],
            ]),
        ]);

        $result = $this->makeProvider()->createDealWithAccount(
            new DealData(name: 'Deal', stage: 'Qualification'),
            new AccountData(name: 'Account')
        );

        $this->assertTrue($result['account']->success);
        $this->assertSame('333000', $result['account']->id);
        $this->assertTrue($result['deal']->success);
        $this->assertSame('444000', $result['deal']->id);

        Http::assertSent(function ($request) {
            if (str_contains($request->url(), '/crm/v7/Deals')) {
                return $request['data'][0]['Account_Name']['id'] === '333000';
            }

            return true;
        });
    }

    public function test_deal_not_created_when_account_fails(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response('Server Error', 500),
        ]);

        $result = $this->makeProvider()->createDealWithAccount(
            new DealData(name: 'Deal', stage: 'Qualification'),
            new AccountData(name: 'Bad Account')
        );

        $this->assertFalse($result['account']->success);
        $this->assertFalse($result['deal']->success);
        $this->assertStringContainsString('Account creation failed', $result['deal']->error);

        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), '/crm/v7/Deals');
        });
    }

    public function test_create_account_returns_failure_on_error(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [[
                    'code' => 'MANDATORY_NOT_FOUND',
                    'message' => 'required field missing',
                    'status' => 'error',
                ]],
            ]),
        ]);

        $result = $this->makeProvider()->createAccount(
            new AccountData(name: 'Test')
        );

        $this->assertFalse($result->success);
        $this->assertNotNull($result->error);
    }
}
