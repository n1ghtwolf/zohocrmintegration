<?php

namespace Tests\Feature\Models;

use App\Models\CrmToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrmTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_can_be_created(): void
    {
        $token = CrmToken::factory()->create([
            'provider' => 'zoho',
        ]);

        $this->assertDatabaseHas('crm_tokens', [
            'id' => $token->id,
            'provider' => 'zoho',
        ]);
    }

    public function test_is_expired_returns_true_for_past_date(): void
    {
        $token = CrmToken::factory()->expired()->create();

        $this->assertTrue($token->isExpired());
    }

    public function test_is_expired_returns_false_for_future_date(): void
    {
        $token = CrmToken::factory()->create([
            'expires_at' => now()->addHour(),
        ]);

        $this->assertFalse($token->isExpired());
    }

    public function test_access_token_is_encrypted(): void
    {
        $token = CrmToken::factory()->create([
            'access_token' => 'my-secret-token',
        ]);

        $raw = DB::table('crm_tokens')->where('id', $token->id)->value('access_token');

        $this->assertNotSame('my-secret-token', $raw);
        $this->assertSame('my-secret-token', $token->fresh()->access_token);
    }

    public function test_refresh_token_is_encrypted(): void
    {
        $token = CrmToken::factory()->create([
            'refresh_token' => 'my-refresh-token',
        ]);

        $raw = DB::table('crm_tokens')->where('id', $token->id)->value('refresh_token');

        $this->assertNotSame('my-refresh-token', $raw);
        $this->assertSame('my-refresh-token', $token->fresh()->refresh_token);
    }

    public function test_expires_at_is_cast_to_datetime(): void
    {
        $token = CrmToken::factory()->create();

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $token->expires_at);
    }
}
