<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiProvider extends Model
{
    use HasFactory;

    public const DRIVERS = [
        'openai_compatible' => 'OpenAI-compatible',
    ];

    protected $fillable = [
        'name',
        'driver',
        'base_url',
        'model',
        'api_key',
        'temperature',
        'max_tokens',
        'timeout',
        'priority',
        'is_active',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'temperature' => 'float',
            'max_tokens' => 'integer',
            'timeout' => 'integer',
            'priority' => 'integer',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    protected $hidden = ['api_key'];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Providers are tried in ascending priority order. */
    public function scopeInFallbackOrder($query)
    {
        return $query->orderBy('priority')->orderBy('id');
    }

    /** The chat-completions endpoint for this provider. */
    public function endpoint(): string
    {
        $base = trim((string) $this->base_url);

        if ($base === '') {
            $base = 'https://api.openai.com/v1';
        }

        $base = rtrim($base, '/');

        // Accept both "https://host/v1" and a full endpoint pasted by mistake.
        if (str_ends_with($base, '/chat/completions')) {
            return $base;
        }

        return $base.'/chat/completions';
    }

    /** The key is never sent to the browser. */
    public function maskedKey(): string
    {
        $key = (string) $this->api_key;

        if ($key === '') {
            return '';
        }

        return mb_strlen($key) <= 8
            ? str_repeat('•', 8)
            : mb_substr($key, 0, 4).str_repeat('•', 8).mb_substr($key, -4);
    }
}
