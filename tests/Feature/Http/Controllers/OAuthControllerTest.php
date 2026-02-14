<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\CrmToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirect_sends_to_zoho_oauth(): void
    {
        config([
            'crm.providers.zoho.client_id' => 'test-client-id',
            'crm.providers.zoho.redirect_uri' => 'http://localhost/crm/auth/callback',
            'crm.providers.zoho.accounts_url' => 'https://accounts.zoho.com',
        ]);

        $response = $this->get(route('crm.auth.redirect'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('accounts.zoho.com/oauth/v2/auth', $location);
        $this->assertStringContainsString('client_id=test-client-id', $location);
        $this->assertStringContainsString('response_type=code', $location);
    }

    public function test_callback_exchanges_code_for_tokens(): void
    {
        Http::fake([
            '*/oauth/v2/token' => Http::response([
                'access_token' => 'new-access-token',
                'refresh_token' => 'new-refresh-token',
                'expires_in' => 3600,
                'api_domain' => 'https://www.zohoapis.com',
            ]),
        ]);

        $response = $this->get(route('crm.auth.callback', ['code' => 'auth-code-123']));

        $response->assertRedirect('/');
        $this->assertDatabaseCount('crm_tokens', 1);

        $token = CrmToken::query()->first();
        $this->assertSame('new-access-token', $token->access_token);
        $this->assertSame('new-refresh-token', $token->refresh_token);

        Http::assertSent(function ($request) {
            return $request['code'] === 'auth-code-123'
                && $request['grant_type'] === 'authorization_code';
        });
    }

    public function test_callback_handles_error_parameter(): void
    {
        $response = $this->get(route('crm.auth.callback', ['error' => 'access_denied']));

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('crm_tokens', 0);
    }

    public function test_callback_handles_failed_token_exchange(): void
    {
        Http::fake([
            '*/oauth/v2/token' => Http::response(['error' => 'invalid_code'], 400),
        ]);

        $response = $this->get(route('crm.auth.callback', ['code' => 'bad-code']));

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('crm_tokens', 0);
    }

    public function test_callback_without_code_sends_null_to_zoho(): void
    {
        Http::fake([
            '*/oauth/v2/token' => Http::response(['error' => 'invalid_code'], 400),
        ]);

        $response = $this->get(route('crm.auth.callback'));

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('crm_tokens', 0);
    }

    public function test_redirect_includes_offline_access_and_consent(): void
    {
        config([
            'crm.providers.zoho.client_id' => 'test-id',
            'crm.providers.zoho.accounts_url' => 'https://accounts.zoho.com',
        ]);

        $response = $this->get(route('crm.auth.redirect'));

        $location = $response->headers->get('Location');
        $this->assertStringContainsString('access_type=offline', $location);
        $this->assertStringContainsString('prompt=consent', $location);
    }

    public function test_callback_handles_connection_exception(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/oauth/v2/token' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'),
        ]);

        $response = $this->get(route('crm.auth.callback', ['code' => 'auth-code']));

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('crm_tokens', 0);
    }
}
