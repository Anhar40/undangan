<?php

namespace App\Support;

use App\Models\AiProvider;
use App\Models\Setting;

/**
 * Settings for the public live chat widget.
 *
 * Every value lives in the settings table so a Super Admin can change it
 * without a deploy. Defaults keep the widget off until a provider exists.
 */
class ChatSettings
{
    public const ENABLED = 'chat_enabled';

    public const WELCOME = 'chat_welcome';

    public const WHATSAPP_NUMBER = 'chat_whatsapp_number';

    public const WHATSAPP_MESSAGE = 'chat_whatsapp_message';

    public const MAX_MESSAGES = 'chat_max_messages';

    public const DAILY_TOKEN_BUDGET = 'chat_daily_token_budget';

    public const OPERATIONAL_HOURS = 'chat_operational_hours';

    public const FALLBACK = 'chat_fallback';

    public static function enabled(): bool
    {
        return Setting::get(self::ENABLED, '0') === '1';
    }

    public static function welcome(): string
    {
        return (string) Setting::get(
            self::WELCOME,
            'Halo! Saya asisten '.Seo::siteName().'. Silakan tanya soal template, harga, atau cara membuat undangan digital.',
        );
    }

    public static function whatsappNumber(): string
    {
        return trim((string) Setting::get(self::WHATSAPP_NUMBER, ''));
    }

    public static function whatsappMessage(): string
    {
        return (string) Setting::get(
            self::WHATSAPP_MESSAGE,
            'Halo admin '.Seo::siteName().', saya ingin bertanya soal undangan digital.',
        );
    }

    public static function maxMessages(): int
    {
        return max(1, (int) Setting::get(self::MAX_MESSAGES, '20'));
    }

    public static function dailyTokenBudget(): int
    {
        return max(0, (int) Setting::get(self::DAILY_TOKEN_BUDGET, '50000'));
    }

    public static function operationalHours(): string
    {
        return (string) Setting::get(self::OPERATIONAL_HOURS, 'Senin–Sabtu, 09.00–20.00 WITA');
    }

    public static function fallback(): string
    {
        return (string) Setting::get(
            self::FALLBACK,
            'Maaf, saya belum punya data yang pasti untuk pertanyaan itu. Silakan hubungi admin lewat WhatsApp agar dibantu langsung.',
        );
    }

    /** The WhatsApp deep link, or null when no number is configured. */
    public static function whatsappUrl(): ?string
    {
        $number = preg_replace('/\D+/', '', self::whatsappNumber()) ?? '';

        if ($number === '') {
            return null;
        }

        $url = 'https://wa.me/'.$number;
        $message = trim(self::whatsappMessage());

        return $message !== '' ? $url.'?text='.rawurlencode($message) : $url;
    }

    /** Whether the widget should render at all. */
    public static function widgetAvailable(): bool
    {
        return self::enabled() && self::whatsappUrl() !== null;
    }

    /** Whether the chat button may appear: enabled and at least one live provider. */
    public static function chatAvailable(): bool
    {
        if (! self::enabled()) {
            return false;
        }

        return AiProvider::query()->active()->exists();
    }
}
