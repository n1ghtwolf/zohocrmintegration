<?php

namespace App\Dto\Crm;

readonly class DealData
{
    public function __construct(
        public string $name,
        public string $stage,
        public ?string $accountId = null,
    ) {}

    /**
     * @param  array{deal_name: string, deal_stage: string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['deal_name'],
            stage: $data['deal_stage'],
        );
    }

    public function withAccountId(string $accountId): self
    {
        return new self(
            name: $this->name,
            stage: $this->stage,
            accountId: $accountId,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toZohoPayload(): array
    {
        $payload = [
            'Deal_Name' => $this->name,
            'Stage' => $this->stage,
        ];

        if ($this->accountId !== null) {
            $payload['Account_Name'] = ['id' => $this->accountId];
        }

        return $payload;
    }
}
