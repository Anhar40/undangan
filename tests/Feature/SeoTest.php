<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Invitation;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Support\Seo;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Search-facing behaviour: which pages may be indexed, which host is
 * canonical, and what the sitemap advertises.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TemplateSeeder::class);
        Cache::flush();
    }

    public function test_template_demo_pages_are_reachable_by_slug_instead_of_returning_500(): void
    {
        $template = Template::firstWhere('slug', 'tema1');

        // The sitemap and the catalog both advertise the slug form. Binding by
        // id only made PostgreSQL throw "invalid input syntax for type bigint".
        $this->get('/templates/'.$template->slug.'/sample')
            ->assertOk()
            ->assertSee('noindex', false);

        // Published id links keep working.
        $this->get('/templates/'.$template->id.'/sample')->assertOk();
    }

    public function test_demo_pages_stay_out_of_the_index_but_carry_social_metadata(): void
    {
        $html = (string) $this->get('/templates/tema1/sample')->assertOk()->getContent();

        $this->assertStringContainsString('name="robots" content="noindex, nofollow, noarchive"', $html);
        $this->assertStringContainsString('property="og:image"', $html);
    }

    public function test_sitemap_lists_only_indexable_pages_on_the_canonical_host(): void
    {
        config()->set('app.canonical_url', 'https://www.undang-aja.web.id');

        $user = $this->customer();
        $invitation = $this->createInvitation($user);
        // Only published invitations belong in a sitemap.
        $invitation->update([
            'status' => InvitationStatus::Active,
            'payment_status' => PaymentStatus::Settlement,
            'activated_at' => now(),
            'published_at' => now(),
        ]);

        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>https://www.undang-aja.web.id/</loc>', $xml);
        $this->assertStringContainsString('<loc>https://www.undang-aja.web.id/templates</loc>', $xml);
        $this->assertStringContainsString('<loc>https://www.undang-aja.web.id/u/'.$invitation->slug.'</loc>', $xml);

        // Demo pages are noindex, so listing them only creates warnings.
        $this->assertStringNotContainsString('/sample', $xml);
        $this->assertStringNotContainsString('undang-aja.web.id/templates/tema', $xml);
    }

    public function test_sitemap_lastmod_comes_from_real_content_changes(): void
    {
        $changedAt = now()->subDays(5)->startOfSecond();
        Template::query()->update(['updated_at' => $changedAt]);

        $xml = (string) $this->get('/sitemap.xml')->getContent();

        preg_match('~<loc>[^<]+/</loc><lastmod>([^<]+)</lastmod>~', $xml, $matches);

        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertSame(
            $changedAt->toAtomString(),
            $matches[1],
            'The home lastmod must reflect the last template change, not the request time.',
        );
    }

    public function test_home_page_uses_one_brand_and_answers_faq_structured_data(): void
    {
        config()->set('app.name', 'Undang aja');
        Setting::set('app_name', 'Undang aja');

        $html = (string) $this->get('/')->assertOk()->getContent();

        // APP_NAME is the brand; the generic database default must not leak.
        $this->assertStringNotContainsString('INVITE membantu', $html);
        $this->assertStringContainsString('Undang aja membantu Anda membuat undangan digital', $html);

        // The H1 carries the primary keyword.
        $this->assertMatchesRegularExpression('~<h1[^>]*>[^<]*Undangan digital pernikahan~i', $html);

        foreach (['"FAQPage"', '"BreadcrumbList"', '"Offer"', '"Organization"', '"WebSite"'] as $node) {
            $this->assertStringContainsString($node, $html);
        }

        $this->assertStringContainsString('Berapa lama saya bisa mencoba undangan?', $html);
    }

    public function test_catalog_publishes_an_item_list_with_every_template(): void
    {
        $html = (string) $this->get(route('templates.index'))->assertOk()->getContent();

        $this->assertStringContainsString('"ItemList"', $html);
        $this->assertStringContainsString('"numberOfItems":'.Template::active()->count(), $html);
        $this->assertStringContainsString('"@type":"Product"', $html);
    }

    public function test_canonical_host_replaces_preview_and_www_variants(): void
    {
        config()->set('app.canonical_url', 'https://www.undang-aja.web.id');
        config()->set('app.url', 'https://undang-aja.vercel.app');
        config()->set('app.alternate_hosts', ['undang-aja.vercel.app']);

        $html = (string) $this->get(route('templates.index'))->assertOk()->getContent();

        $this->assertStringContainsString(
            '<link rel="canonical" href="https://www.undang-aja.web.id/templates">',
            $html,
        );
        $this->assertStringContainsString(
            'property="og:url" content="https://www.undang-aja.web.id/templates"',
            $html,
        );
    }

    public function test_public_invitation_stays_indexable_with_a_canonical_url(): void
    {
        $user = $this->customer();
        $invitation = $this->createInvitation($user);
        $invitation->update([
            'status' => InvitationStatus::Active,
            'payment_status' => PaymentStatus::Settlement,
            'activated_at' => now(),
            'published_at' => now(),
        ]);

        $html = (string) $this->get(route('invitation.show', $invitation->slug, false))->assertOk()->getContent();

        $this->assertStringContainsString('name="robots" content="index, follow', $html);
        $this->assertStringContainsString('rel="canonical" href="'.$invitation->publicUrl().'"', $html);
    }

    public function test_robots_points_at_the_canonical_sitemap(): void
    {
        config()->set('app.canonical_url', 'https://www.undang-aja.web.id');

        $body = (string) $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->getContent();

        $this->assertStringContainsString('Sitemap: https://www.undang-aja.web.id/sitemap.xml', $body);
        $this->assertStringContainsString('Disallow: /dashboard', $body);
        // Invitations are indexable, so they must not be disallowed.
        $this->assertStringNotContainsString('Disallow: /u/', $body);
    }

    public function test_the_navbar_shows_the_configured_brand_not_the_generic_default(): void
    {
        config()->set('app.name', 'Undang aja');
        Setting::set('app_name', 'Undangan Digital');

        // A stale placeholder in the settings table must never win over the
        // deployed brand, otherwise the navbar and the page title disagree.
        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '~<a class="brand"[^>]*>\s*<img[^>]*>\s*<span>Undang aja~s',
            $html,
            'The navbar brand must match the configured brand.',
        );
        $this->assertSame('Undang aja', Seo::siteName());
    }

    public function test_an_admin_chosen_brand_is_kept(): void
    {
        config()->set('app.name', 'Undang aja');
        Setting::set('app_name', 'Undang Aja Digital');

        $this->assertSame('Undang Aja Digital', Seo::siteName());

        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<span>Undang Aja Digital~', $html);
    }

    private function customer(): User
    {
        return User::create([
            'name' => 'Customer SEO',
            'email' => 'seo-'.uniqid().'@example.test',
            'google_id' => 'google-seo-'.uniqid(),
            'role' => Role::Customer,
            'status' => UserStatus::Active,
        ]);
    }

    private function createInvitation(User $user): Invitation
    {
        $response = $this->actingAs($user)->post(route('templates.select', Template::firstWhere('slug', 'tema1')));

        $this->assertTrue(
            $response->isRedirect(),
            'Template selection failed with status '.$response->status().'.',
        );

        return Invitation::where('user_id', $user->id)->latest('id')->firstOrFail();
    }
}
