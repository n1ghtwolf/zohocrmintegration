<?php

namespace App\Services\Crm\Zoho;

use App\Contracts\Crm\TokenStorageContract;
use App\Models\CrmToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZohoTokenService implements TokenStorageContract
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly array $config,
    ) {}

    public function getAccessToken(): string
    {
        $token = CrmToken::query()
            ->where('provider', 'zoho')
            ->latest()
            ->first();

        if (! $token) {
            throw new RuntimeException(__('crm.messages.no_token'));
        }

        if ($token->isExpired()) {
            return $this->refreshAccessToken();
        }

        return $token->access_token;
    }

    public function refreshAccessToken(): string
    {
        $token = CrmToken::query()
            ->where('provider', 'zoho')
            ->latest()
            ->firstOrFail();

        try {
            $response = Http::asForm()
                ->timeout(30)
                ->retry(2, 200, function (\Exception $exception) {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }

                    if ($exception instanceof RequestException) {
                        return $exception->response->status() >= 500;
                    }

                    return false;
                }, throw: false)
                ->post(
                    $this->config['accounts_url'].'/oauth/v2/token',
                    [
                        'grant_type' => 'refresh_token',
                        'client_id' => $this->config['client_id'],
                        'client_secret' => $this->config['client_secret'],
                        'refresh_token' => $token->refresh_token,
                    ]
                );
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('crm.messages.token_refresh_failed'));
        }

        if ($response->failed() || isset($response->json()['error'])) {
            throw new RuntimeException(__('crm.messages.token_refresh_failed'));
        }

        $data = $response->json();

        $token->update([
            'access_token' => $data['access_token'],
            'expires_at' => now()->addSeconds($data['expires_in']),
        ]);

        return $data['access_token'];
    }

    /**
     * @param  array{access_token: string, refresh_token?: string, expires_in: int, api_domain?: string}  $tokens
     */
    public function storeTokens(array $tokens): void
    {
        CrmToken::query()->updateOrCreate(
            ['provider' => 'zoho'],
            [
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'] ?? CrmToken::query()
                    ->where('provider', 'zoho')
                    ->value('refresh_token'),
                'expires_at' => now()->addSeconds($tokens['expires_in']),
                'api_domain' => $tokens['api_domain'] ?? $this->config['api_domain'],
            ]
        );
    }

    public function isExpired(): bool
    {
        $token = CrmToken::query()
            ->where('provider', 'zoho')
            ->latest()
            ->first();

        if (! $token) {
            return true;
        }

        return $token->isExpired();
    }

    public function getAuthRedirectUrl(): string
    {
        $query = http_build_query([
            'scope' => $this->config['scopes'],
            'client_id' => $this->config['client_id'],
            'response_type' => 'code',
            'access_type' => 'offline',
            'redirect_uri' => $this->config['redirect_uri'],
            'prompt' => 'consent',
        ]);

        return "{$this->config['accounts_url']}/oauth/v2/auth?{$query}";
    }

    public function exchangeCode(string $code): void
    {
        $response = Http::asForm()
            ->timeout(30)
            ->post(
                $this->config['accounts_url'].'/oauth/v2/token',
                [
                    'grant_type' => 'authorization_code',
                    'client_id' => $this->config['client_id'],
                    'client_secret' => $this->config['client_secret'],
                    'redirect_uri' => $this->config['redirect_uri'],
                    'code' => $code,
                ]
            );

        if ($response->failed() || isset($response->json()['error'])) {
            throw new RuntimeException(__('crm.errors.invalid_grant'));
        }

        $data = $response->json();

        $this->storeTokens([
            'access_token' => $data['access_token'],
            'refresh_token' => $data['refresh_token'],
            'expires_in' => $data['expires_in'],
            'api_domain' => $data['api_domain'] ?? $this->config['api_domain'],
        ]);
    }
}
