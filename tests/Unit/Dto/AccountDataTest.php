<?php

namespace Tests\Unit\Dto;

use App\Dto\Crm\AccountData;
use PHPUnit\Framework\TestCase;

class AccountDataTest extends TestCase
{
    public function test_it_creates_from_constructor(): void
    {
        $data = new AccountData(name: 'Acme Corp', website: 'https://acme.com', phone: '+1234567890');

        $this->assertSame('Acme Corp', $data->name);
        $this->assertSame('https://acme.com', $data->website);
        $this->assertSame('+1234567890', $data->phone);
    }

    public function test_it_creates_with_nullable_fields(): void
    {
        $data = new AccountData(name: 'Acme Corp');

        $this->assertSame('Acme Corp', $data->name);
        $this->assertNull($data->website);
        $this->assertNull($data->phone);
    }

    public function test_it_creates_from_array(): void
    {
        $data = AccountData::fromArray([
            'account_name' => 'Test Corp',
            'account_website' => 'https://test.com',
            'account_phone' => '+9876543210',
        ]);

        $this->assertSame('Test Corp', $data->name);
        $this->assertSame('https://test.com', $data->website);
        $this->assertSame('+9876543210', $data->phone);
    }

    public function test_to_zoho_payload_includes_all_fields(): void
    {
        $data = new AccountData(name: 'Acme Corp', website: 'https://acme.com', phone: '+1234567890');

        $this->assertSame([
            'Account_Name' => 'Acme Corp',
            'Website' => 'https://acme.com',
            'Phone' => '+1234567890',
        ], $data->toZohoPayload());
    }

    public function test_to_zoho_payload_excludes_null_fields(): void
    {
        $data = new AccountData(name: 'Acme Corp');

        $this->assertSame([
            'Account_Name' => 'Acme Corp',
        ], $data->toZohoPayload());
    }
}
