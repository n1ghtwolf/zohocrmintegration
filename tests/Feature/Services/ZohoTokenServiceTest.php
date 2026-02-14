<?php

namespace Tests\Feature\Services;

use App\Models\CrmToken;
use App\Services\Crm\Zoho\ZohoTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZohoTokenServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeService(): ZohoTokenService
    {
        return new ZohoTokenService(config('crm.providers.zoho'));
    }

    public function test_store_tokens_creates_new_record(): void
    {
        $service = $this->makeService();

        $service->storeTokens([
            'access_token' => 'test-access',
            'refresh_token' => 'test-refresh',
            'expires_in' => 3600,
        ]);

        $this->assertDatabaseCount('crm_tokens', 1);
        $token = CrmToken::query()->first();
        $this->assertSame('zoho', $token->provider);
        $this->assertSame('test-access', $token->access_token);
        $this->assertSame('test-refresh', $token->refresh_token);
    }

    public function test_store_tokens_updates_existing_record(): void
    {
        CrmToken::factory()->create(['provider' => 'zoho']);

        $service = $this->makeService();
        $service->storeTokens([
            'access_token' => 'new-access',
            'refresh_token' => 'new-refresh',
            'expires_in' => 3600,
        ]);

        $this->assertDatabaseCount('crm_tokens', 1);
        $this->assertSame('new-access', CrmToken::query()->first()->access_token);
    }

    public function test_get_access_token_returns_valid_token(): void
    {
        CrmToken::factory()->create([
            'access_token' => 'valid-token',
            'expires_at' => now()->addHour(),
        ]);

        $service = $this->makeService();

        $this->assertSame('valid-token', $service->getAccessToken());
    }

    public function test_get_access_token_throws_when_no_token(): void
    {
        $service = $this->makeService();

        $this->expectException(\RuntimeException::class);
        $service->getAccessToken();
    }

    public function test_get_access_token_refreshes_when_expired(): void
    {
        CrmToken::factory()->expired()->create([
            'refresh_token' => 'test-refresh',
        ]);

        Http::fake([
            '*/oauth/v2/token' => Http::response([
                'access_token' => 'refreshed-token',
                'expires_in' => 3600,
            ]),
        ]);

        $service = $this->makeService();
        $result = $service->getAccessToken();

        $this->assertSame('refreshed-token', $result);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'oauth/v2/token')
                && $request['grant_type'] === 'refresh_token';
        });
    }

    public function test_refresh_throws_on_api_error(): void
    {
        CrmToken::factory()->expired()->create();

        Http::fake([
            '*/oauth/v2/token' => Http::response(['error' => 'invalid_grant'], 400),
        ]);

        $service = $this->makeService();

        $this->expectException(\RuntimeException::class);
        $service->refreshAccessToken();
    }

    public function test_is_expired_returns_true_when_no_token(): void
    {
        $service = $this->makeService();

        $this->assertTrue($service->isExpired());
    }

    public function test_is_expired_returns_false_for_valid_token(): void
    {
        CrmToken::factory()->create(['expires_at' => now()->addHour()]);

        $service = $this->makeService();

        $this->assertFalse($service->isExpired());
    }

    public function test_refresh_throws_on_connection_exception(): void
    {
        CrmToken::factory()->expired()->create();

        Http::fake([
            '*/oauth/v2/token' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection timed out'),
        ]);

        $service = $this->makeService();

        $this->expectException(\RuntimeException::class);
        $service->refreshAccessToken();
    }

    public function test_refresh_retries_on_500_then_succeeds(): void
    {
        CrmToken::factory()->expired()->create([
            'refresh_token' => 'test-refresh',
        ]);

        Http::fake([
            '*/oauth/v2/token' => Http::sequence()
                ->push('Server Error', 500)
                ->push([
                    'access_token' => 'retried-token',
                    'expires_in' => 3600,
                ]),
        ]);

        $service = $this->makeService();
        $result = $service->refreshAccessToken();

        $this->assertSame('retried-token', $result);
    }
}
