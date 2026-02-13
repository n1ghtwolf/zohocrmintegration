<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmToken extends Model
{
    use HasFactory;
    protected $fillable = [
        'provider',
        'access_token',
        'refresh_token',
        'expires_at',
        'api_domain',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
