<?php

namespace Database\Factories;

use App\Models\CrmToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmToken>
 */
class CrmTokenFactory extends Factory
{
    protected $model = CrmToken::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider' => 'zoho',
            'access_token' => fake()->sha256(),
            'refresh_token' => fake()->sha256(),
            'expires_at' => now()->addHour(),
            'api_domain' => 'https://www.zohoapis.com',
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
