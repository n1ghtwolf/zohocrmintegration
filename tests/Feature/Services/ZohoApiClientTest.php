<?php

namespace Tests\Feature\Services;

use App\Models\CrmToken;
use App\Services\Crm\Zoho\ZohoApiClient;
use App\Services\Crm\Zoho\ZohoTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZohoApiClientTest extends TestCase
{
    use RefreshDatabase;

    private function makeClient(): ZohoApiClient
    {
        $config = config('crm.providers.zoho');
        $tokenService = new ZohoTokenService($config);

        return new ZohoApiClient($tokenService, $config);
    }

    public function test_create_record_sends_correct_payload(): void
    {
        CrmToken::factory()->create(['access_token' => 'test-token']);

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [[
                    'code' => 'SUCCESS',
                    'details' => ['id' => '555000111'],
                    'message' => 'record added',
                    'status' => 'success',
                ]],
            ]),
        ]);

        $client = $this->makeClient();
        $result = $client->createRecord('Accounts', ['Account_Name' => 'Acme']);

        $this->assertSame('555000111', $result['id']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/crm/v7/Accounts')
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request['data'][0]['Account_Name'] === 'Acme';
        });
    }

    public function test_create_record_throws_on_http_failure(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Deals' => Http::response('Server Error', 500),
        ]);

        $client = $this->makeClient();

        $this->expectException(\RuntimeException::class);
        $client->createRecord('Deals', ['Deal_Name' => 'Test']);
    }

    public function test_create_record_throws_on_zoho_error_code(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [[
                    'code' => 'DUPLICATE_DATA',
                    'message' => 'duplicate data',
                    'status' => 'error',
                ]],
            ]),
        ]);

        $client = $this->makeClient();

        $this->expectException(\RuntimeException::class);
        $client->createRecord('Accounts', ['Account_Name' => 'Existing']);
    }

    public function test_retries_once_on_401_invalid_token(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/oauth/v2/token' => Http::response([
                'access_token' => 'new-token',
                'expires_in' => 3600,
            ]),
            '*/crm/v7/Accounts' => Http::sequence()
                ->push(['code' => 'INVALID_TOKEN', 'message' => 'invalid oauth token'], 401)
                ->push([
                    'data' => [[
                        'code' => 'SUCCESS',
                        'details' => ['id' => '789'],
                        'status' => 'success',
                    ]],
                ]),
        ]);

        $client = $this->makeClient();
        $result = $client->createRecord('Accounts', ['Account_Name' => 'Test']);

        $this->assertSame('789', $result['id']);
    }

    public function test_does_not_retry_401_more_than_once(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/oauth/v2/token' => Http::response([
                'access_token' => 'still-bad',
                'expires_in' => 3600,
            ]),
            '*/crm/v7/Accounts' => Http::response('Unauthorized', 401),
        ]);

        $client = $this->makeClient();

        $this->expectException(\RuntimeException::class);
        $client->createRecord('Accounts', ['Account_Name' => 'Test']);
    }

    public function test_throws_on_connection_timeout(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection timed out'),
        ]);

        $client = $this->makeClient();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Could not connect');
        $client->createRecord('Accounts', ['Account_Name' => 'Test']);
    }

    public function test_retries_on_500_server_error(): void
    {
        CrmToken::factory()->create(['access_token' => 'test-token']);

        Http::fake([
            '*/crm/v7/Accounts' => Http::sequence()
                ->push('Server Error', 500)
                ->push([
                    'data' => [[
                        'code' => 'SUCCESS',
                        'details' => ['id' => '999'],
                        'status' => 'success',
                    ]],
                ]),
        ]);

        $client = $this->makeClient();
        $result = $client->createRecord('Accounts', ['Account_Name' => 'Test']);

        $this->assertSame('999', $result['id']);
    }

    public function test_retries_on_429_rate_limit(): void
    {
        CrmToken::factory()->create(['access_token' => 'test-token']);

        Http::fake([
            '*/crm/v7/Accounts' => Http::sequence()
                ->push('Too Many Requests', 429)
                ->push([
                    'data' => [[
                        'code' => 'SUCCESS',
                        'details' => ['id' => '888'],
                        'status' => 'success',
                    ]],
                ]),
        ]);

        $client = $this->makeClient();
        $result = $client->createRecord('Accounts', ['Account_Name' => 'Test']);

        $this->assertSame('888', $result['id']);
    }

    public function test_throws_after_exhausting_retries_on_500(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response('Server Error', 500),
        ]);

        $client = $this->makeClient();

        $this->expectException(\RuntimeException::class);
        $client->createRecord('Accounts', ['Account_Name' => 'Test']);
    }
}
