<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

return new class extends Migration
{
    /**
     * Seed the live chat defaults once, so the widget has a working WhatsApp
     * button before an admin opens the panel. Chat itself stays off until a
     * provider is configured.
     */
    public function up(): void
    {
        $defaults = [
            'chat_enabled' => '0',
            'chat_welcome' => 'Halo! Silakan tanya soal template, harga, atau cara membuat undangan digital.',
            'chat_whatsapp_number' => '6287841947229',
            'chat_whatsapp_message' => 'Halo admin, saya ingin bertanya soal undangan digital.',
            'chat_max_messages' => '20',
            'chat_daily_token_budget' => '50000',
            'chat_operational_hours' => 'Senin–Sabtu, 09.00–20.00 WITA',
            'chat_fallback' => 'Maaf, saya belum punya data yang pasti untuk pertanyaan itu. Silakan hubungi admin lewat WhatsApp agar dibantu langsung.',
        ];

        foreach ($defaults as $key => $value) {
            if (Setting::get($key) === null) {
                Setting::set($key, $value);
            }
        }

        foreach (array_keys($defaults) as $key) {
            Cache::forget('setting:'.$key);
        }
    }

    public function down(): void
    {
        foreach ([
            'chat_enabled', 'chat_welcome', 'chat_whatsapp_number', 'chat_whatsapp_message',
            'chat_max_messages', 'chat_daily_token_budget', 'chat_operational_hours', 'chat_fallback',
        ] as $key) {
            Setting::query()->where('key', $key)->delete();
            Cache::forget('setting:'.$key);
        }
    }
};
