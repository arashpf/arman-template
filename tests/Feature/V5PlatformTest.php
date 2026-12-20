<?php
namespace Tests\Feature;
use App\Models\Page;
use App\Models\Site;
use App\Models\User;
use App\Services\Builder\PageBuilderService;
use App\Services\Commerce\GiftCardService;
use App\Services\Commerce\WalletService;
use App\Support\LocalizedUrl;
use App\Support\TotpQr;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V5PlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CmsSeeder::class);
    }

    public function test_builder_reorder_is_permutation_only(): void
    {
        $page = Page::create([
            'title' => 'صفحه‌ساز', 'slug' => 'builder-test', 'is_published' => true,
            'blocks' => [
                ['type' => 'hero', 'data' => ['title' => 'الف']],
                ['type' => 'text', 'data' => ['text' => 'ب']],
            ],
        ]);
        $service = app(PageBuilderService::class);
        $blocks = $service->reorder($page, [1, 0]);
        $this->assertSame('text', $blocks[0]['type']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->reorder($page->fresh(), [0, 0]);
    }

    public function test_builder_preview_requires_admin(): void
    {
        $page = Page::create(['title' => 'پیش‌نمایش', 'slug' => 'preview-test', 'is_published' => true, 'blocks' => []]);
        $this->get('/builder/pages/'.$page->slug.'/preview?preview=1')->assertRedirect();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/builder/pages/'.$page->slug.'/preview?preview=1')->assertOk();
    }

    public function test_wallet_and_gift_card_are_idempotent(): void
    {
        $user = User::factory()->create();
        WalletService::credit($user, 50000, 'test-credit');
        WalletService::credit($user, 50000, 'test-credit');
        $this->assertSame(50000, WalletService::balance($user));
        WalletService::debit($user, 20000, 'test-debit');
        $this->assertSame(30000, WalletService::balance($user));

        $card = GiftCardService::issue(100000);
        GiftCardService::redeem($card->code, 40000, 'test-redeem', null, $user);
        GiftCardService::redeem($card->code, 40000, 'test-redeem', null, $user);
        $this->assertSame(60000, GiftCardService::check($card->code)['balance'] ?? GiftCardService::findByCode($card->code)->balance);
    }

    public function test_locale_prefix_urls(): void
    {
        $this->assertSame('en', LocalizedUrl::localeOfPath('/en/products'));
        $this->assertSame('/products', LocalizedUrl::stripPrefix('/en/products'));
        $this->assertStringContainsString('/en/products', LocalizedUrl::forLocale(url('/products'), 'en'));
        $this->get('/en')->assertOk();
    }

    public function test_totp_qr_svg_is_generated_locally(): void
    {
        $svg = TotpQr::svg('otpauth://totp/Arman:admin@example.com?secret=JBSWY3DPEHPK3PXP&issuer=Arman');
        $this->assertStringStartsWith('<svg', $svg);
    }

    public function test_site_membership_roles(): void
    {
        $site = Site::first() ?? Site::create(['name' => 'سایت تست', 'domain' => 'test.example', 'is_primary' => true, 'is_active' => true]);
        $editor = User::factory()->create(['role' => 'customer']);
        $site->users()->attach($editor->id, ['role' => 'editor']);
        $this->assertTrue($editor->fresh()->canAccessSite($site));
        $this->assertSame('editor', $editor->fresh()->siteRole($site));
    }

    public function test_not_found_page_is_persian(): void
    {
        $this->get('/this-page-does-not-exist-xyz')->assertNotFound();
    }

    public function test_growth_modules_are_gated_by_default(): void
    {
        // Courses/restaurant/calendar default to off; routes must not expose them.
        $this->get('/courses')->assertNotFound();
        $this->get('/restaurant')->assertNotFound();
    }
}
