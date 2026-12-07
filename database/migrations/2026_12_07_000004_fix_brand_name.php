<?php

use App\Models\Setting;
use App\Support\Seo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

return new class extends Migration
{
    /**
     * The settings table was seeded from the skeleton default, so the navbar
     * showed "Undangan Digital" while APP_NAME already said the real brand.
     * Replace only the generic placeholder; a name an admin chose is kept.
     */
    public function up(): void
    {
        $stored = trim((string) Setting::get('app_name', ''));
        $brand = trim((string) config('app.name', ''));

        if ($brand === '' || $brand === 'Laravel') {
            return;
        }

        if ($stored !== '' && ! Seo::isPlaceholderBrand($stored)) {
            return;
        }

        Setting::set('app_name', $brand);
        Cache::forget('setting:app_name');
    }

    public function down(): void
    {
        // A brand name is content, not schema: leave it in place.
    }
};
