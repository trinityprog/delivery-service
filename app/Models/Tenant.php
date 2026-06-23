<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'api_key'];

    /**
     * Generates a new plaintext API key. Caller must persist it to the
     * tenant immediately and show it to the user once — it cannot be
     * recovered from the stored hash afterwards.
     */
    public static function generateApiKey(): string
    {
        return Str::random(64);
    }

    public static function hashApiKey(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    /**
     * Write-only virtual attribute: assigning a plaintext key
     * (e.g. `api_key` => $plain) stores only its hash.
     */
    public function setApiKeyAttribute(string $value): void
    {
        $this->attributes['api_key_hash'] = self::hashApiKey($value);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function couriers(): HasMany
    {
        return $this->hasMany(Courier::class);
    }
}
