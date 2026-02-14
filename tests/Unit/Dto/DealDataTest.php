<?php

namespace Tests\Unit\Dto;

use App\Dto\Crm\DealData;
use PHPUnit\Framework\TestCase;

class DealDataTest extends TestCase
{
    public function test_it_creates_from_constructor(): void
    {
        $data = new DealData(name: 'Big Deal', stage: 'Qualification');

        $this->assertSame('Big Deal', $data->name);
        $this->assertSame('Qualification', $data->stage);
        $this->assertNull($data->accountId);
    }

    public function test_it_creates_from_array(): void
    {
        $data = DealData::fromArray([
            'deal_name' => 'New Deal',
            'deal_stage' => 'Negotiation/Review',
        ]);

        $this->assertSame('New Deal', $data->name);
        $this->assertSame('Negotiation/Review', $data->stage);
    }

    public function test_with_account_id_returns_new_instance(): void
    {
        $original = new DealData(name: 'Deal', stage: 'Qualification');
        $withAccount = $original->withAccountId('12345');

        $this->assertNull($original->accountId);
        $this->assertSame('12345', $withAccount->accountId);
        $this->assertSame('Deal', $withAccount->name);
        $this->assertSame('Qualification', $withAccount->stage);
    }

    public function test_to_zoho_payload_without_account(): void
    {
        $data = new DealData(name: 'Deal', stage: 'Qualification');

        $this->assertSame([
            'Deal_Name' => 'Deal',
            'Stage' => 'Qualification',
        ], $data->toZohoPayload());
    }

    public function test_to_zoho_payload_with_account_id(): void
    {
        $data = new DealData(name: 'Deal', stage: 'Qualification', accountId: '99999');

        $this->assertSame([
            'Deal_Name' => 'Deal',
            'Stage' => 'Qualification',
            'Account_Name' => ['id' => '99999'],
        ], $data->toZohoPayload());
    }
}
