<?php

namespace App\Contracts\Crm;

interface TokenStorageContract
{
    public function getAccessToken(): string;

    public function refreshAccessToken(): string;

    /**
     * @param  array{access_token: string, refresh_token?: string, expires_in: int, api_domain?: string}  $tokens
     */
    public function storeTokens(array $tokens): void;

    public function isExpired(): bool;

    public function getAuthRedirectUrl(): string;

    public function exchangeCode(string $code): void;
}
