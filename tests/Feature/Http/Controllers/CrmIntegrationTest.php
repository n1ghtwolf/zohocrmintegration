<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\CrmToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_flow_creates_account_then_deal_with_account_id(): void
    {
        CrmToken::factory()->create();

        $accountCreatedFirst = false;
        $accountIdPassedToDeal = false;

        Http::fake(function ($request) use (&$accountCreatedFirst, &$accountIdPassedToDeal) {
            if (str_contains($request->url(), '/crm/v7/Accounts')) {
                $accountCreatedFirst = true;

                return Http::response([
                    'data' => [[
                        'code' => 'SUCCESS',
                        'details' => ['id' => '900100'],
                        'status' => 'success',
                    ]],
                ]);
            }

            if (str_contains($request->url(), '/crm/v7/Deals')) {
                $data = $request['data'][0] ?? [];
                $accountIdPassedToDeal = ($data['Account_Name']['id'] ?? null) === '900100';

                return Http::response([
                    'data' => [[
                        'code' => 'SUCCESS',
                        'details' => ['id' => '900200'],
                        'status' => 'success',
                    ]],
                ]);
            }

            return Http::response('Not Found', 404);
        });

        $response = $this->postJson('/crm/deals', [
            'deal_name' => 'Integration Deal',
            'deal_stage' => 'Qualification',
            'account_name' => 'Integration Account',
            'account_website' => 'https://integration.test',
            'account_phone' => '+1000000000',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('results.account.success', true)
            ->assertJsonPath('results.account.id', '900100')
            ->assertJsonPath('results.deal.success', true)
            ->assertJsonPath('results.deal.id', '900200');

        $this->assertTrue($accountCreatedFirst, 'Account should be created before deal');
        $this->assertTrue($accountIdPassedToDeal, 'Account ID should be passed to deal creation');
    }

    public function test_no_token_returns_503_with_message(): void
    {
        $response = $this->postJson('/crm/deals', [
            'deal_name' => 'Test Deal',
            'deal_stage' => 'Qualification',
            'account_name' => 'Test Account',
        ]);

        $response->assertStatus(503)
            ->assertJsonStructure(['message']);
    }

    public function test_homepage_renders_crm_form(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('id="app"', false);
    }

    public function test_deal_stages_endpoint_returns_expected_stages(): void
    {
        $response = $this->getJson('/crm/deal-stages');

        $response->assertOk();

        $stages = array_keys($response->json('stages'));
        $this->assertContains('Qualification', $stages);
        $this->assertContains('Closed Won', $stages);
        $this->assertContains('Closed Lost', $stages);
        $this->assertContains('Negotiation/Review', $stages);
    }

    public function test_oauth_routes_exist(): void
    {
        config([
            'crm.providers.zoho.client_id' => 'test',
            'crm.providers.zoho.accounts_url' => 'https://accounts.zoho.com',
        ]);

        $response = $this->get('/crm/auth/redirect');

        $response->assertRedirect();
    }
}
