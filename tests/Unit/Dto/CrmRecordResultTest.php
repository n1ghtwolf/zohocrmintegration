<?php

namespace Tests\Unit\Dto;

use App\Dto\Crm\CrmRecordResult;
use PHPUnit\Framework\TestCase;

class CrmRecordResultTest extends TestCase
{
    public function test_successful_factory(): void
    {
        $result = CrmRecordResult::successful('123', 'zoho', 'Accounts');

        $this->assertTrue($result->success);
        $this->assertSame('123', $result->id);
        $this->assertSame('zoho', $result->provider);
        $this->assertSame('Accounts', $result->entity);
        $this->assertNull($result->error);
    }

    public function test_failed_factory(): void
    {
        $result = CrmRecordResult::failed('API error', 'zoho', 'Deals');

        $this->assertFalse($result->success);
        $this->assertNull($result->id);
        $this->assertSame('zoho', $result->provider);
        $this->assertSame('Deals', $result->entity);
        $this->assertSame('API error', $result->error);
    }

    public function test_to_array(): void
    {
        $result = CrmRecordResult::successful('456', 'zoho', 'Accounts');

        $this->assertSame([
            'success' => true,
            'id' => '456',
            'provider' => 'zoho',
            'entity' => 'Accounts',
            'error' => null,
        ], $result->toArray());
    }

    public function test_to_array_failed(): void
    {
        $result = CrmRecordResult::failed('Something went wrong', 'zoho', 'Deals');

        $this->assertSame([
            'success' => false,
            'id' => null,
            'provider' => 'zoho',
            'entity' => 'Deals',
            'error' => 'Something went wrong',
        ], $result->toArray());
    }
}
