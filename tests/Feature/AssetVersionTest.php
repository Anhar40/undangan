<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The container serves /assets/* with a seven day Cache-Control, so a CSS or JS
 * URL without a version would keep rendering the previous deploy for a week.
 */
class AssetVersionTest extends TestCase
{
    use RefreshDatabase;

    private const PROBE = 'assets/site/css/__asset-version-probe.css';

    protected function tearDown(): void
    {
        $file = public_path(self::PROBE);

        if (is_file($file)) {
            @unlink($file);
        }

        Asset::flush();

        parent::tearDown();
    }

    public function test_layouts_version_every_stylesheet_and_script(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();

        foreach ([
            'assets/site/css/site.css',
            'assets/site/js/site.js',
            'assets/site/js/chat.js',
        ] as $path) {
            $version = Asset::version($path);

            $this->assertNotNull($version, $path.' should exist in public/.');
            $this->assertStringContainsString(
                $path.'?v='.$version,
                $html,
                $path.' must be requested with a content version.',
            );
        }
    }

    public function test_customer_and_admin_layouts_version_their_assets(): void
    {
        $admin = User::create([
            'name' => 'Admin Asset',
            'email' => 'asset-admin-'.uniqid().'@example.test',
            'google_id' => 'google-asset-admin-'.uniqid(),
            'role' => Role::SuperAdmin,
            'status' => UserStatus::Active,
        ]);

        $adminHtml = (string) $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('assets/site/css/admin.css?v=', $adminHtml);
        $this->assertStringContainsString('assets/site/js/admin.js?v=', $adminHtml);

        $customer = User::create([
            'name' => 'Customer Asset',
            'email' => 'asset-customer-'.uniqid().'@example.test',
            'google_id' => 'google-asset-customer-'.uniqid(),
            'role' => Role::Customer,
            'status' => UserStatus::Active,
        ]);

        $customerHtml = (string) $this->actingAs($customer)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('assets/site/css/customer.css?v=', $customerHtml);
        $this->assertStringContainsString('assets/site/js/customer.js?v=', $customerHtml);
    }

    public function test_the_version_changes_when_the_file_content_changes(): void
    {
        $file = public_path(self::PROBE);
        @mkdir(dirname($file), 0777, true);

        file_put_contents($file, '.a{color:red}');
        Asset::flush();
        $first = Asset::version(self::PROBE);

        file_put_contents($file, '.a{color:blue}');
        Asset::flush();
        $second = Asset::version(self::PROBE);

        $this->assertNotNull($first);
        $this->assertNotNull($second);
        $this->assertNotSame($first, $second, 'A changed file must produce a new URL.');
    }

    public function test_a_missing_file_falls_back_to_the_plain_url(): void
    {
        $this->assertNull(Asset::version('assets/site/css/__does-not-exist.css'));
        $this->assertSame(
            asset('assets/site/css/__does-not-exist.css'),
            Asset::url('assets/site/css/__does-not-exist.css'),
        );
    }

    public function test_the_hash_is_cached_within_a_request(): void
    {
        $file = public_path(self::PROBE);
        @mkdir(dirname($file), 0777, true);
        file_put_contents($file, '.a{color:red}');

        Asset::flush();
        $first = Asset::version(self::PROBE);

        // Without flush the cached hash is reused even if the file changes,
        // which keeps repeated calls during one request cheap.
        file_put_contents($file, '.a{color:blue}');

        $this->assertSame($first, Asset::version(self::PROBE));
    }
}
