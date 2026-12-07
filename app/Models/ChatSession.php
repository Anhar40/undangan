<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ChatSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'ip_hash',
        'user_agent',
        'message_count',
        'tokens_used',
    ];

    protected function casts(): array
    {
        return [
            'message_count' => 'integer',
            'tokens_used' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ChatSession $session): void {
            $session->uuid ??= (string) Str::uuid();
        });
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public static function forVisitor(string $uuid, string $ipHash, ?string $userAgent = null): self
    {
        $session = static::firstOrNew(['uuid' => $uuid]);

        if (! $session->exists) {
            $session->ip_hash = $ipHash;
            $session->user_agent = $userAgent !== null ? mb_substr($userAgent, 0, 255) : null;
            $session->save();

            return $session;
        }

        // The widget keeps its uuid in localStorage, so a returning visitor
        // would otherwise stay blocked once a budget is used up. Counters are
        // per day, which also keeps the abuse window small.
        if ($session->updated_at === null || $session->updated_at->lt(now()->startOfDay())) {
            $session->message_count = 0;
            $session->tokens_used = 0;
            $session->ip_hash = $ipHash;
            $session->save();
        }

        return $session;
    }
}
