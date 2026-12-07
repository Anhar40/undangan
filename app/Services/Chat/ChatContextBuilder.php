<?php

namespace App\Services\Chat;

use App\Models\ChatFaq;
use App\Models\Setting;
use App\Models\Template;
use App\Support\ChatSettings;
use App\Support\Seo;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the compact, database-backed brief the model is allowed to answer
 * from. It is cached because the catalog changes rarely and every token here is
 * paid for on every request.
 */
class ChatContextBuilder
{
    private const CACHE_KEY = 'chat:context:v1';

    private const CACHE_TTL_MINUTES = 10;

    private const FEATURE_LABELS = [
        'story' => 'cerita',
        'gallery' => 'galeri',
        'music' => 'musik',
        'theme' => 'pilihan tema',
        'rsvp' => 'RSVP',
        'families' => 'turut mengundang',
        'gift' => 'amplop digital',
        'live_stream' => 'live streaming',
        'countdown' => 'hitung mundur',
        'quote' => 'kutipan',
        'multiple_events' => 'banyak acara',
    ];

    /**
     * @return array{text: string, prices: array<int, int>}
     */
    public function build(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(self::CACHE_TTL_MINUTES), function (): array {
            return $this->compose();
        });
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array{text: string, prices: array<int, int>} */
    private function compose(): array
    {
        $templates = Template::query()->where('status', 'active')->orderBy('price')->orderBy('name')->get();
        $prices = $templates->map(fn (Template $template): int => (int) $template->price)->filter()->values()->all();

        $lines = [];
        $lines[] = 'SITUS: '.Seo::siteName();
        $lines[] = 'TAGLINE: '.(string) Setting::get('site_tagline', 'Undangan digital pernikahan.');
        $lines[] = 'KONTAK: WhatsApp '.ChatSettings::whatsappNumber();
        $lines[] = 'JAM LAYANAN: '.ChatSettings::operationalHours();

        if ($prices !== []) {
            $lines[] = 'HARGA AKTIVASI: Rp'.number_format(min($prices), 0, ',', '.')
                .' sampai Rp'.number_format(max($prices), 0, ',', '.')
                .' sekali bayar, tanpa langganan.';
        } else {
            $lines[] = 'HARGA AKTIVASI: belum tersedia di sistem.';
        }

        $lines[] = 'TEMPLATE ('.$templates->count().'):';
        foreach ($templates as $template) {
            $features = collect($template->features())
                ->filter(fn ($enabled): bool => (bool) $enabled)
                ->keys()
                ->map(fn (string $key): string => self::FEATURE_LABELS[$key] ?? $key)
                ->implode(', ');

            $lines[] = '- '.$template->name
                .' | kategori '.($template->category ?: '-')
                .' | Rp'.number_format((int) $template->price, 0, ',', '.')
                .' | fitur: '.($features !== '' ? $features : 'standar');
        }

        $previewHours = max(1, (int) config('invitation.preview_hours', 10));

        $lines[] = 'PRATINJAU: '.$previewHours.' jam sejak draft dibuat. Mengedit isi tidak mengulang waktu tersebut.';
        $lines[] = 'ALUR: pilih template -> DRAFT -> PRATINJAU -> PENDING_PAYMENT -> ACTIVE setelah notifikasi pembayaran terverifikasi. Status lain: EXPIRED, SUSPENDED.';
        $lines[] = 'PEMBAYARAN: QRIS atau Virtual Account. Halaman status pembayaran bukan bukti pembayaran; undangan aktif hanya setelah verifikasi.';
        $lines[] = 'TAMU: tidak perlu login. Tamu dapat membuka tautan, mengisi buku tamu dan RSVP. Sapaan dapat dipersonalisasi dengan ?to=Nama+Tamu.';
        $lines[] = 'BATASAN: data undangan bersifat pribadi. Asisten tidak membahas data undangan, status pembayaran pribadi, atau akun tertentu; arahkan ke dashboard atau WhatsApp.';

        $faqs = ChatFaq::query()->active()->get();

        if ($faqs->isNotEmpty()) {
            $lines[] = 'FAQ RESMI:';
            foreach ($faqs as $faq) {
                $lines[] = 'Q: '.$this->oneLine($faq->question);
                $lines[] = 'A: '.$this->oneLine($faq->answer);
            }
        }

        return [
            'text' => implode("\n", $lines),
            'prices' => array_values(array_unique($prices)),
        ];
    }

    private function oneLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));
    }
}
