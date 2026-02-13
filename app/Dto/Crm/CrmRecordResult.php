<?php

namespace App\Dto\Crm;

readonly class CrmRecordResult
{
    public function __construct(
        public bool $success,
        public ?string $id = null,
        public ?string $provider = null,
        public ?string $entity = null,
        public ?string $error = null,
    ) {}

    public static function successful(string $id, string $provider, string $entity): self
    {
        return new self(
            success: true,
            id: $id,
            provider: $provider,
            entity: $entity,
        );
    }

    public static function failed(string $error, string $provider, string $entity): self
    {
        return new self(
            success: false,
            provider: $provider,
            entity: $entity,
            error: $error,
        );
    }

    /**
     * @return array{success: bool, id: ?string, provider: ?string, entity: ?string, error: ?string}
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'id' => $this->id,
            'provider' => $this->provider,
            'entity' => $this->entity,
            'error' => $this->error,
        ];
    }
}
