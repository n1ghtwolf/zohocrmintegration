<?php

namespace App\Services\Crm\Zoho;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZohoApiClient
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly ZohoTokenService $tokenService,
        private readonly array $config,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createRecord(string $module, array $data): array
    {
        return $this->sendRequest($module, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sendRequest(string $module, array $data, bool $isRetry = false): array
    {
        $token = $this->tokenService->getAccessToken();
        $apiDomain = $this->config['api_domain'];

        try {
            $response = Http::withToken($token)
                ->asJson()
                ->acceptJson()
                ->timeout(30)
                ->retry(2, 200, function (\Exception $exception) {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }

                    if ($exception instanceof RequestException) {
                        $status = $exception->response->status();

                        return $status === 429 || $status >= 500;
                    }

                    return false;
                }, throw: false)
                ->post("{$apiDomain}/crm/v7/{$module}", [
                    'data' => [$data],
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('crm.errors.connection_failed'));
        }

        if ($response->status() === 401 && ! $isRetry) {
            $this->tokenService->refreshAccessToken();

            return $this->sendRequest($module, $data, isRetry: true);
        }

        if ($response->failed()) {
            throw new RuntimeException(
                __('crm.errors.api_error', ['message' => $response->body()])
            );
        }

        $result = $response->json('data.0');

        if (($result['code'] ?? null) !== 'SUCCESS') {
            throw new RuntimeException(
                __('crm.errors.api_error', ['message' => $result['message'] ?? 'Unknown error'])
            );
        }

        return $result['details'];
    }
}
