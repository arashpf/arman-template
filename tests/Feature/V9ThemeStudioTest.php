<?php
namespace Tests\Feature;

use App\Models\CustomTheme;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\ClientDelivery;
use App\Support\ClientSiteWizard;
use App\Support\Design;
use App\Support\Theme;
use App\Support\ThemeStudio;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/** v9: Theme Studio, ready templates, preview, delivery checklist. */
class V9ThemeStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CmsSeeder::class);
    }

    public function test_new_ready_templates_are_registered(): void
    {
        foreach (['restaurant', 'education', 'real-estate', 'portfolio', 'agency', 'beauty'] as $key) {
            $this->assertTrue(Theme::isReady($key), $key);
            $this->assertArrayHasKey($key, Theme::options());
            $this->assertNotEmpty(config('themes.'.$key.'.defaults'));
            $this->assertNotEmpty(config('themes.'.$key.'.industries'));
        }
        $this->assertCount(12, Theme::ready());
    }

    public function test_custom_theme_crud_apply_and_design_variables(): void
    {
        $theme = ThemeStudio::create([
            'name' => 'قالب رستوران من', 'slug' => 'my-restaurant', 'base_theme' => 'restaurant',
            'industry' => 'رستوران', 'primary_color' => '#123abc', 'secondary_color' => '#0a0a0a',
            'header_layout' => 'centered', 'radius_scale' => 'pill',
            'custom_css' => '.x{color:red} @import url(evil.css);',
        ]);
        $this->assertStringNotContainsString('@import', (string) $theme->custom_css);
        $this->assertTrue(Theme::exists('my-restaurant'));
        $this->assertSame('restaurant', Theme::base('my-restaurant'));
        // Views fall back to the base theme's home.
        Setting::set('active_theme', 'my-restaurant', 'theme');
        $this->assertSame('themes.restaurant.home', Theme::view('home'));
        $this->assertSame('front.layouts.app', Theme::layout());

        ThemeStudio::apply('my-restaurant');
        $this->assertSame('my-restaurant', Setting::get('active_theme'));
        $this->assertSame('custom', Setting::get('color_palette'));
        $this->assertSame('#123abc', Setting::get('primary_color'));
        $this->assertSame('#123abc', Design::variables()['--primary']);
        $this->get('/')->assertOk()->assertSee('--primary:#123abc', false)
            ->assertSee('data-theme="my-restaurant"', false);

        $theme = ThemeStudio::update($theme, [
            'name' => 'قالب رستوران من ۲', 'slug' => 'my-restaurant', 'base_theme' => 'restaurant',
            'primary_color' => '#654321',
        ]);
        $this->assertSame('#654321', Design::variables()['--primary']);

        // Deleting the active theme falls back to its base, never 500s.
        $theme->delete();
        $this->assertSame('restaurant', Setting::get('active_theme'));
        $this->assertSame('restaurant', Theme::active());
    }

    public function test_clone_ready_and_custom(): void
    {
        $clone = ThemeStudio::cloneReady('beauty');
        $this->assertSame('beauty', $clone->base_theme);
        $this->assertSame('#be185d', $clone->primary_color);
        $copy = ThemeStudio::cloneCustom($clone);
        $this->assertNotSame($clone->slug, $copy->slug);
        $this->assertSame(2, CustomTheme::count());
    }

    public function test_validation_rejects_bad_slug_color_layout_and_ready_slug(): void
    {
        foreach ([
            ['name' => 'x', 'slug' => 'Bad Slug!', 'base_theme' => 'corporate'],
            ['name' => 'x', 'slug' => 'corporate', 'base_theme' => 'corporate'],
            ['name' => 'x', 'slug' => 'ok-slug', 'base_theme' => 'nope'],
            ['name' => 'x', 'slug' => 'ok-slug', 'base_theme' => 'corporate', 'primary_color' => 'red'],
            ['name' => 'x', 'slug' => 'ok-slug', 'base_theme' => 'corporate', 'header_layout' => 'evil'],
            ['name' => '', 'slug' => 'ok-slug', 'base_theme' => 'corporate'],
        ] as $data) {
            try {
                ThemeStudio::create($data);
                $this->fail('باید خطا می‌داد: '.json_encode($data));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, CustomTheme::count());
    }

    public function test_export_import_round_trip_and_slug_collision(): void
    {
        $theme = ThemeStudio::create([
            'name' => 'قالب صادراتی', 'slug' => 'export-me', 'base_theme' => 'agency',
            'primary_color' => '#db2777', 'custom_css' => '.y{color:blue}',
        ]);
        $json = json_encode(ThemeStudio::exportArray($theme));
        $imported = ThemeStudio::importJson($json);
        $this->assertSame('export-me-2', $imported->slug); // never overwrites
        $this->assertSame('#db2777', $imported->primary_color);

        // Hostile import: unknown fields and script CSS are stripped.
        $hostile = ThemeStudio::importJson(json_encode(['theme' => [
            'name' => 'بد', 'slug' => 'hostile', 'base_theme' => 'corporate',
            'primary_color' => '#111111', 'is_admin' => true,
            'custom_css' => '</style><script>alert(1)</script>.z{color:green}',
        ]]));
        $this->assertStringNotContainsString('<script', (string) $hostile->custom_css);
        $this->assertArrayNotHasKey('is_admin', $hostile->getAttributes());
    }

    public function test_preview_is_admin_only_and_writes_nothing(): void
    {
        $theme = ThemeStudio::create([
            'name' => 'پیش‌نمایش', 'slug' => 'preview-me', 'base_theme' => 'restaurant',
            'primary_color' => '#abcdef',
        ]);
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)
            ->withSession([
                'arman_preview_theme' => 'preview-me',
                'arman_preview_settings' => ThemeStudio::settingsFor('preview-me'),
            ])
            ->get('/?arman_preview=1')->assertOk()
            ->assertSee('--primary:#abcdef', false)
            ->assertSee('حالت پیش‌نمایش قالب');
        // Stored value, not Setting::get(): during the preview request
        // get() deliberately overlays the draft theme for rendering.
        $this->assertSame('corporate', Setting::where('key', 'active_theme')->value('value'));

        auth()->logout();
        $this->withSession([
            'arman_preview_theme' => 'preview-me',
            'arman_preview_settings' => ThemeStudio::settingsFor('preview-me'),
        ])->get('/?arman_preview=1')->assertOk()
            ->assertDontSee('--primary:#abcdef', false)
            ->assertDontSee('حالت پیش‌نمایش قالب');
    }

    public function test_wizard_applies_custom_theme_and_is_idempotent(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        ThemeStudio::create([
            'name' => 'قالب مشتری', 'slug' => 'client-theme', 'base_theme' => 'restaurant',
            'primary_color' => '#445566',
        ]);
        $data = [
            'profile' => 'restaurant', 'theme' => 'client-theme', 'palette' => 'warm',
            'site_name' => 'رستوران مشتری', 'create_pages' => true, 'create_menu' => true,
            'demo_content' => false, 'pwa_enabled' => true, 'maintenance' => false,
            'confirm_overwrite' => false,
        ];
        $first = ClientSiteWizard::apply($data, $admin);
        $this->assertSame('client-theme', Setting::get('active_theme'));
        $this->assertSame('#445566', Setting::get('primary_color'));
        $this->assertNotEmpty($first['summary']['report']);
        $pagesAfterFirst = Page::count();
        $menuItemsAfterFirst = Menu::withCount('items')->get()->sum('items_count');

        ClientSiteWizard::apply($data, $admin);
        $this->assertSame($pagesAfterFirst, Page::count());
        $this->assertSame($menuItemsAfterFirst, Menu::withCount('items')->get()->sum('items_count'));
    }

    public function test_delivery_checklist_scores_real_data(): void
    {
        $before = ClientDelivery::checklist();
        $this->assertGreaterThanOrEqual(0, $before['score']);
        $this->assertLessThanOrEqual(100, $before['score']);
        foreach ($before['items'] as $item) {
            $this->assertContains($item['status'], ['pass', 'warn', 'fail']);
        }
        Setting::set('site_name', 'سایت مشتری', 'general');
        Setting::set('phone', '02112345678', 'contact');
        Setting::set('meta_title', 'عنوان', 'seo');
        $after = ClientDelivery::checklist();
        $this->assertGreaterThanOrEqual($before['score'], $after['score']);
    }

    public function test_delivery_export_contains_no_secrets(): void
    {
        Setting::set('zibal_merchant', 'merchant-secret-value', 'payment');
        Setting::set('ai_api_key_encrypted', 'ai-secret-value', 'ai');
        Setting::set('head_scripts', '<script>secret()</script>', 'seo');
        Setting::set('site_name', 'سایت مشتری', 'general');
        $package = ClientDelivery::exportPackage();
        $json = json_encode($package);
        $this->assertStringNotContainsString('merchant-secret-value', $json);
        $this->assertStringNotContainsString('ai-secret-value', $json);
        $this->assertStringNotContainsString('secret()', $json);
        foreach (array_keys($package['settings']) as $key) {
            $this->assertFalse(ClientDelivery::isSecretExportKey($key), $key);
        }
        $this->assertSame('سایت مشتری', $package['site_name']);
        $this->assertArrayHasKey('menus', $package);
        $this->assertArrayHasKey('pages', $package);
    }

    public function test_unknown_active_theme_falls_back_to_corporate(): void
    {
        Setting::set('active_theme', 'does-not-exist', 'theme');
        $this->assertSame('corporate', Theme::active());
        $this->get('/')->assertOk();
    }
}
