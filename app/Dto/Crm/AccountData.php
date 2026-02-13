<?php

namespace App\Dto\Crm;

readonly class AccountData
{
    public function __construct(
        public string $name,
        public ?string $website = null,
        public ?string $phone = null,
    ) {}

    /**
     * @param  array{account_name: string, account_website?: ?string, account_phone?: ?string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['account_name'],
            website: $data['account_website'] ?? null,
            phone: $data['account_phone'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toZohoPayload(): array
    {
        return array_filter([
            'Account_Name' => $this->name,
            'Website' => $this->website,
            'Phone' => $this->phone,
        ], fn ($value) => $value !== null);
    }
}
