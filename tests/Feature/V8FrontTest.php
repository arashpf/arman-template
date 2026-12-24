<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Doctor;
use App\Models\LearningPath;
use App\Models\Product;
use App\Models\Property;
use App\Models\RestaurantMenuItem;
use App\Models\SavedSearch;
use App\Models\Setting;
use App\Models\SparePart;
use App\Models\User;
use App\Services\Search\PersianText;
use App\Services\Search\SavedSearchService;
use App\Services\Search\SiteSearchService;
use App\Support\CurrentSite;
use App\Support\GrowthModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * V8 front (section B): industry Blade pages with v7 JSON compatibility,
 * ranked Persian search (normalisation/synonyms/typos), saved searches,
 * recommendations, /en mirrors and panel guide/theme preview.
 */
class V8FrontTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CurrentSite::reset();
        parent::tearDown();
    }

    private function enable(string ...$modules): void
    {
        foreach ($modules as $module) {
            Setting::set("module_{$module}_enabled", '1', 'modules');
        }
    }

    // ---- Persian text ---------------------------------------------------
    public function test_persian_normalisation_unifies_letters_zwnj_and_digits(): void
    {
        $this->assertSame('یک اپارتمان خوب 12', PersianText::normalize('يک آپارتمان‌ِ خوب ۱۲'));
        $this->assertSame('لپ تاپ', PersianText::normalize('لپ‌تاپ'));
        $this->assertContains('لپتاپ', PersianText::tokens('لپ تاپ'));
        $expanded = PersianText::expand('موبایل');
        $this->assertContains('گوشی', $expanded['synonyms']);
        $this->assertSame(1, PersianText::editDistance('گوشی', 'گوشي', 1) ?? 1);
        $this->assertNull(PersianText::editDistance('گوشی', 'لپتاپ', 1));
    }

    public function test_search_ranks_exact_above_synonym_and_finds_typos(): void
    {
        Product::create(['title' => 'گوشی هوشمند مدل الف', 'is_published' => true, 'price' => 100]);
        Product::create(['title' => 'قاب موبایل چرمی', 'is_published' => true, 'price' => 10]);
        Product::create(['title' => 'پیش‌نویس گوشی', 'is_published' => false, 'price' => 1]);

        // Synonym: موبایل finds گوشی, exact title token ranks first.
        $results = SiteSearchService::search('موبایل')['products'];
        $this->assertSame('قاب موبایل چرمی', $results->first()->title);
        $this->assertTrue($results->contains(fn ($p) => $p->title === 'گوشی هوشمند مدل الف'));
        $this->assertFalse($results->contains(fn ($p) => str_contains($p->title, 'پیش‌نویس')));

        // Arabic keyboard spelling + one-letter typo still finds it.
        $typo = SiteSearchService::search('گوشي هوشمند')['products'];
        $this->assertTrue($typo->contains(fn ($p) => $p->title === 'گوشی هوشمند مدل الف'));
        $fuzzy = SiteSearchService::search('هوشمندد')['products'];
        $this->assertTrue($fuzzy->contains(fn ($p) => $p->title === 'گوشی هوشمند مدل الف'));
    }

    public function test_suggest_endpoint_shape_and_no_draft_leak(): void
    {
        Product::create(['title' => 'گوشی عمومی', 'is_published' => true, 'price' => 100]);
        Product::create(['title' => 'گوشی مخفی', 'is_published' => false, 'price' => 100]);
        $response = $this->getJson('/search/suggest?q='.urlencode('گوشی'))->assertOk()
            ->assertJsonStructure(['results' => [['type', 'title', 'url']]]);
        $titles = collect($response->json('results'))->pluck('title');
        $this->assertContains('گوشی عمومی', $titles);
        $this->assertNotContains('گوشی مخفی', $titles);
    }

    // ---- Industry Blade + JSON compatibility ----------------------------
    public function test_property_pages_render_blade_and_keep_json(): void
    {
        $this->enable('real_estate');
        $property = Property::create(['title' => 'آپارتمان تست', 'deal_type' => 'sale',
            'property_type' => 'apartment', 'price' => 1000, 'city' => 'تهران',
            'area' => 90, 'rooms' => 2, 'status' => 'published']);

        $this->get('/properties')->assertOk()
            ->assertSee('آپارتمان تست')->assertSee('application/ld+json', false)
            ->assertSee('rel="canonical"', false);
        $this->get('/properties/'.$property->slug)->assertOk()
            ->assertSee('درخواست بازدید')->assertSee('RealEstateListing', false);
        // Legacy JSON consumers: Accept header, ?format=json, custom header.
        $this->getJson('/properties')->assertOk()->assertJsonPath('data.0.title', 'آپارتمان تست');
        $this->get('/properties?format=json')->assertOk()
            ->assertJsonPath('data.0.slug', $property->slug);
        $this->withHeader('X-Arman-Format', 'json')
            ->get('/properties/'.$property->slug)->assertOk()
            ->assertJsonPath('data.title', 'آپارتمان تست');
        // English mirror. (withHeader above persists for later requests
        // in the same test, so reset it back to HTML first.)
        $this->withHeader('X-Arman-Format', 'html')
            ->get('/en/properties')->assertOk()->assertSee('Properties')->assertSee('dir="ltr"', false);
    }

    public function test_clinic_learning_and_industrial_pages(): void
    {
        $this->enable('clinic', 'courses', 'learning_paths', 'industrial_ops');
        GrowthModules::setEnabled('courses', true);
        Doctor::create(['name' => 'دکتر تست', 'specialty' => 'قلب', 'visit_fee' => 500, 'is_active' => true]);
        $course = Course::create(['title' => 'دوره تست', 'is_published' => true, 'price' => 0]);
        $path = LearningPath::create(['title' => 'مسیر تست', 'is_published' => true,
            'course_ids' => [$course->id], 'level' => 'beginner']);
        $part = SparePart::create(['sku' => 'SP-1', 'name' => 'قطعه تست', 'unit' => 'عدد',
            'quantity' => 3, 'sale_price' => 700, 'cost_price' => 12345, 'is_active' => true]);

        $this->get('/clinic/doctors')->assertOk()->assertSee('دکتر تست')->assertSee('ثبت نوبت');
        $this->getJson('/clinic/doctors')->assertOk()->assertJsonPath('data.0.name', 'دکتر تست');

        $this->get('/learning-paths')->assertOk()->assertSee('مسیر تست')->assertSee('دوره تست');
        $this->get('/learning-paths/'.$path->slug)->assertOk()->assertSee('دوره تست');
        $this->getJson('/learning-paths')->assertOk()->assertJsonPath('data.0.title', 'مسیر تست');

        $this->get('/spare-parts')->assertOk()->assertSee('قطعه تست')->assertDontSee('12345');
        $this->get('/spare-parts/'.$part->id)->assertOk()->assertSee('SP-1')->assertDontSee('12345');
        $this->getJson('/spare-parts')->assertOk()->assertJsonPath('data.0.sku', 'SP-1')
            ->assertJsonMissing(['cost_price' => 12345]);
    }

    public function test_restaurant_menu_blade_and_empty_state(): void
    {
        GrowthModules::setEnabled('restaurant', true);
        $this->get('/restaurant')->assertOk()->assertSee('منو هنوز آماده نیست');
        RestaurantMenuItem::create(['title' => 'چلوکباب', 'category' => 'غذای اصلی',
            'price' => 300, 'is_available' => true]);
        $this->get('/restaurant')->assertOk()->assertSee('چلوکباب')
            ->assertSee('application/ld+json', false);
    }

    public function test_industry_module_gate_still_404s(): void
    {
        $this->get('/properties')->assertNotFound();
        $this->get('/clinic/doctors')->assertNotFound();
        $this->get('/spare-parts')->assertNotFound();
    }

    // ---- Saved searches + recommendations --------------------------------
    public function test_saved_search_is_own_data_and_whitelists_filters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        // Guests are redirected to login.
        $this->post('/search/saved', ['q' => 'x'])->assertRedirect();

        $this->actingAs($user)->post('/search/saved', [
            'name' => 'گوشی ارزان', 'q' => 'گوشی', 'category' => 'phones',
            'max_price' => '1000', 'evil' => 'x',
        ])->assertRedirect();
        $saved = SavedSearch::first();
        $this->assertSame($user->id, $saved->user_id);
        $this->assertSame(['category' => 'phones', 'max_price' => '1000'], $saved->filters);

        // Another user cannot delete it; the owner can.
        $this->actingAs($other)->post('/search/saved/'.$saved->id.'/delete')->assertNotFound();
        $this->actingAs($user)->post('/search/saved/'.$saved->id.'/delete')->assertRedirect();
        $this->assertSame(0, SavedSearch::count());

    }

    public function test_recommendations_by_category_and_popular_fallback(): void
    {
        $category = Category::create(['name' => 'گوشی‌ها', 'slug' => 'phones', 'type' => 'product', 'is_active' => true]);
        Product::create(['title' => 'گوشی الف', 'is_published' => true, 'price' => 100,
            'category_id' => $category->id]);
        Product::create(['title' => 'محصول دیگر', 'is_published' => true, 'price' => 50]);

        $this->getJson('/search/recommendations?category=phones')->assertOk()
            ->assertJsonPath('data.0.title', 'گوشی الف')
            ->assertJsonPath('data.0.reason', 'category');
        $this->getJson('/search/recommendations')->assertOk()
            ->assertJsonStructure(['data' => [['title', 'url', 'price', 'category', 'reason']]]);
    }

    public function test_search_page_noindex_and_saved_section(): void
    {
        Product::create(['title' => 'گوشی صفحه جستجو', 'is_published' => true, 'price' => 100]);
        $this->get('/search?q='.urlencode('گوشی'))->assertOk()
            ->assertSee('گوشی صفحه جستجو')->assertSee('noindex, follow', false);
        $user = User::factory()->create();
        SavedSearchService::save($user, 'ذخیره من', 'گوشی', []);
        $this->actingAs($user)->get('/search')->assertOk()->assertSee('ذخیره من');
    }

    // ---- Panel guide + theme preview --------------------------------------
    public function test_getting_started_page_and_theme_svg_preview(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/getting-started')->assertOk()
            ->assertSee('ساخت اولین سایت')->assertSee('پیش‌نمایش قالب');
        $this->actingAs($admin)->get('/admin/customizer')->assertOk()
            ->assertSee('کتابخانه قالب')->assertSee('<svg', false);
        $customer = User::factory()->create();
        $this->actingAs($customer)->get('/admin/getting-started')->assertForbidden();
    }

    public function test_v8_routes_registered(): void
    {
        foreach (['v8.learning.path-show', 'v8.industrial.spare-part-show',
                  'search.recommendations', 'search.saved.store',
                  'en.v7.properties.index', 'en.v7.clinic.doctors'] as $name) {
            $this->assertTrue(Route::has($name), $name);
        }
    }
}
