<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\CrmToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmControllerTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        return [
            'deal_name' => 'Test Deal',
            'deal_stage' => 'Qualification',
            'account_name' => 'Test Account',
            'account_website' => 'https://example.com',
            'account_phone' => '+1234567890',
        ];
    }

    public function test_store_creates_deal_and_account(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [[
                    'code' => 'SUCCESS',
                    'details' => ['id' => '111'],
                    'status' => 'success',
                ]],
            ]),
            '*/crm/v7/Deals' => Http::response([
                'data' => [[
                    'code' => 'SUCCESS',
                    'details' => ['id' => '222'],
                    'status' => 'success',
                ]],
            ]),
        ]);

        $response = $this->postJson('/crm/deals', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonPath('results.account.success', true)
            ->assertJsonPath('results.account.id', '111')
            ->assertJsonPath('results.deal.success', true)
            ->assertJsonPath('results.deal.id', '222');
    }

    public function test_store_validates_required_deal_name(): void
    {
        $payload = $this->validPayload();
        unset($payload['deal_name']);

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('deal_name');
    }

    public function test_store_validates_required_deal_stage(): void
    {
        $payload = $this->validPayload();
        unset($payload['deal_stage']);

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('deal_stage');
    }

    public function test_store_validates_deal_stage_must_be_valid(): void
    {
        $payload = $this->validPayload();
        $payload['deal_stage'] = 'Invalid Stage';

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('deal_stage');
    }

    public function test_store_validates_required_account_name(): void
    {
        $payload = $this->validPayload();
        unset($payload['account_name']);

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('account_name');
    }

    public function test_store_validates_account_website_is_url(): void
    {
        $payload = $this->validPayload();
        $payload['account_website'] = 'not-a-url';

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('account_website');
    }

    public function test_store_validates_account_phone_max_length(): void
    {
        $payload = $this->validPayload();
        $payload['account_phone'] = str_repeat('1', 31);

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('account_phone');
    }

    public function test_store_returns_503_when_no_token(): void
    {
        $response = $this->postJson('/crm/deals', $this->validPayload());

        $response->assertStatus(503);
    }

    public function test_store_returns_422_when_zoho_api_fails(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response('Server Error', 500),
        ]);

        $response = $this->postJson('/crm/deals', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonPath('results.account.success', false);
    }

    public function test_deal_stages_returns_list(): void
    {
        $response = $this->getJson('/crm/deal-stages');

        $response->assertOk()
            ->assertJsonStructure(['stages']);

        $stages = $response->json('stages');
        $this->assertArrayHasKey('Qualification', $stages);
        $this->assertArrayHasKey('Closed Won', $stages);
    }

    public function test_auth_status_returns_false_when_no_token(): void
    {
        $response = $this->getJson('/crm/auth-status');

        $response->assertOk()
            ->assertJsonPath('authenticated', false);
    }

    public function test_auth_status_returns_true_when_token_exists(): void
    {
        CrmToken::factory()->create();

        $response = $this->getJson('/crm/auth-status');

        $response->assertOk()
            ->assertJsonPath('authenticated', true);
    }

    public function test_store_validates_deal_name_max_length(): void
    {
        $payload = $this->validPayload();
        $payload['deal_name'] = str_repeat('a', 256);

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('deal_name');
    }

    public function test_store_validates_account_name_max_length(): void
    {
        $payload = $this->validPayload();
        $payload['account_name'] = str_repeat('a', 256);

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('account_name');
    }

    public function test_store_validates_empty_strings_as_missing(): void
    {
        $payload = $this->validPayload();
        $payload['deal_name'] = '';
        $payload['account_name'] = '';

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['deal_name', 'account_name']);
    }

    public function test_store_accepts_nullable_optional_fields(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [['code' => 'SUCCESS', 'details' => ['id' => '1'], 'status' => 'success']],
            ]),
            '*/crm/v7/Deals' => Http::response([
                'data' => [['code' => 'SUCCESS', 'details' => ['id' => '2'], 'status' => 'success']],
            ]),
        ]);

        $payload = [
            'deal_name' => 'Deal',
            'deal_stage' => 'Qualification',
            'account_name' => 'Account',
        ];

        $response = $this->postJson('/crm/deals', $payload);

        $response->assertStatus(201);
    }

    public function test_store_returns_422_when_account_ok_but_deal_fails(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => Http::response([
                'data' => [['code' => 'SUCCESS', 'details' => ['id' => '100'], 'status' => 'success']],
            ]),
            '*/crm/v7/Deals' => Http::response('Server Error', 500),
        ]);

        $response = $this->postJson('/crm/deals', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonPath('results.account.success', true)
            ->assertJsonPath('results.deal.success', false);
    }

    public function test_store_rejects_non_post_methods(): void
    {
        $this->getJson('/crm/deals')->assertStatus(405);
        $this->putJson('/crm/deals', $this->validPayload())->assertStatus(405);
        $this->deleteJson('/crm/deals')->assertStatus(405);
    }

    public function test_store_returns_json_error_on_connection_failure(): void
    {
        CrmToken::factory()->create();

        Http::fake([
            '*/crm/v7/Accounts' => fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'),
        ]);

        $response = $this->postJson('/crm/deals', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonPath('results.account.success', false);
    }
}
