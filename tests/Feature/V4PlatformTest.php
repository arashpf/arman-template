<?php
namespace Tests\Feature;
use App\Http\Controllers\AdminExportController;
use App\Http\Controllers\Front\LocaleController;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\GuestPageCache;
use App\Http\Middleware\SetLocale;
use App\Jobs\SendWebhookDelivery;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\Media;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Services\EmailTemplateRenderer;
use App\Services\ImageVariantService;
use App\Services\LeadService;
use App\Services\LoginAttemptService;
use App\Services\SeoAnalyzer;
use App\Services\TotpService;
use App\Services\WebhookDispatcher;
use App\Support\I18n;
use App\Support\SchemaBuilder;
use App\Support\UploadGuard;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class V4PlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_capture_is_idempotent_and_fires_webhook(): void
    {
        Queue::fake();
        Webhook::create(['name' => 'CRM', 'url' => 'https://example.com/hook',
            'secret' => Webhook::generateSecret(), 'events' => ['lead.created'], 'is_active' => true]);
        $data = ['source' => 'contact', 'type' => 'contact', 'name' => 'علی',
            'email' => 'ALI@Example.com', 'phone' => '09120000000', 'message' => 'سلام',
            'source_type' => 'contact_messages', 'source_id' => 42, 'tags' => ['vip', 'vip']];
        $first = LeadService::capture($data);
        $second = LeadService::capture($data);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Lead::count());
        $this->assertSame('ali@example.com', $first->email);
        $this->assertSame(['vip'], $first->tags);
        $this->assertSame(1, WebhookDelivery::where('event', 'lead.created')->count());
        Queue::assertPushed(SendWebhookDelivery::class, 1);
    }

    public function test_leads_backfill_from_legacy_inboxes_is_idempotent(): void
    {
        Queue::fake();
        ContactMessage::create(['name' => 'مریم', 'email' => 'm@example.com', 'message' => 'پرسش']);
        NewsletterSubscriber::create(['email' => 'n@example.com', 'token' => str_repeat('a', 32),
            'confirmed_at' => now()]);
        Order::create(['number' => 'A-100', 'status' => 'paid', 'customer_name' => 'رضا',
            'customer_email' => 'r@example.com', 'total' => 500000, 'paid_at' => now()]);
        $this->artisan('arman:leads:backfill')->assertSuccessful();
        $this->assertSame(3, Lead::count());
        $this->assertDatabaseHas('leads', ['source' => 'order', 'status' => 'won', 'source_type' => 'orders']);
        $this->assertDatabaseHas('leads', ['source' => 'newsletter', 'status' => 'qualified']);
        // Second run creates nothing and fires no webhooks.
        $this->artisan('arman:leads:backfill')->assertSuccessful();
        $this->assertSame(3, Lead::count());
        Queue::assertNothingPushed();
        $this->artisan('arman:leads:backfill', ['--dry-run' => true])->assertSuccessful();
    }

    public function test_webhook_signature_and_delivery_job(): void
    {
        $secret = Webhook::generateSecret();
        $webhook = Webhook::create(['name' => 'Shop', 'url' => 'https://example.com/hook',
            'secret' => $secret, 'events' => ['order.paid'], 'is_active' => true]);
        // Secret is encrypted at rest, not stored in plain text.
        $this->assertStringNotContainsString($secret, (string) \DB::table('webhooks')->value('secret'));
        $this->assertSame($secret, $webhook->fresh()->secret);

        $body = '{"event":"order.paid"}';
        $signature = WebhookDispatcher::sign($body, $secret);
        $this->assertTrue(WebhookDispatcher::verify($body, $secret, $signature));
        $this->assertFalse(WebhookDispatcher::verify($body.'x', $secret, $signature));
        $this->assertFalse(WebhookDispatcher::urlAllowed('http://127.0.0.1/hook'));
        $this->assertFalse(WebhookDispatcher::urlAllowed('file:///etc/passwd'));
        $this->assertTrue(WebhookDispatcher::urlAllowed('https://example.com/hook'));

        Http::fake(['example.com/*' => Http::response('ok', 200)]);
        Queue::fake();
        $this->assertSame(1, WebhookDispatcher::dispatch('order.paid', ['order_number' => 'A-1']));
        $this->assertSame(0, WebhookDispatcher::dispatch('order.created', []));
        $delivery = WebhookDelivery::firstOrFail();
        (new SendWebhookDelivery($delivery->id))->handle();
        $this->assertSame('delivered', $delivery->fresh()->status);
        Http::assertSent(fn ($request) => $request->hasHeader('X-Arman-Event', 'order.paid')
            && WebhookDispatcher::verify($request->body(), $secret, $request->header('X-Arman-Signature')[0] ?? null));
    }

    public function test_webhook_delivery_retries_then_fails(): void
    {
        Http::fake(['example.com/*' => Http::response('boom', 500)]);
        $webhook = Webhook::create(['name' => 'x', 'url' => 'https://example.com/hook',
            'secret' => Webhook::generateSecret(), 'events' => ['lead.created'], 'is_active' => true]);
        $delivery = WebhookDelivery::create(['webhook_id' => $webhook->id, 'event' => 'lead.created',
            'payload' => ['event' => 'lead.created', 'data' => []], 'status' => 'pending', 'attempts' => 4]);
        (new SendWebhookDelivery($delivery->id))->handle(); // 5th attempt: exhausted, no throw
        $this->assertSame('failed', $delivery->fresh()->status);
        $this->assertSame(500, $delivery->fresh()->response_code);
        $this->assertSame(1, $webhook->fresh()->failure_count);
    }

    public function test_email_template_fallback_override_and_escaping(): void
    {
        $rendered = EmailTemplateRenderer::render('order_paid', [
            'customer_name' => '<script>x</script>', 'order_number' => "A-1\r\nBcc: evil@example.com",
            'total' => '۵۰۰ هزار تومان', 'site_name' => 'آرمان',
        ]);
        $this->assertSame('default', $rendered['source']);
        $this->assertStringNotContainsString('<script>', $rendered['body']);
        $this->assertStringNotContainsString("\r", $rendered['subject']);
        $this->assertStringContainsString('A-1', $rendered['subject']);

        EmailTemplate::create(['key' => 'order_paid', 'locale' => 'fa', 'is_active' => true,
            'subject' => 'رسید {{ order_number }}', 'body' => 'مبلغ {{ total }} — {{ unknown }}',
            'variables' => ['order_number', 'total']]);
        $rendered = EmailTemplateRenderer::render('order_paid', ['order_number' => 'A-2', 'total' => '۱۰۰']);
        $this->assertSame('database', $rendered['source']);
        $this->assertSame('رسید A-2', $rendered['subject']);
        $this->assertSame('مبلغ ۱۰۰ — ', $rendered['body']);
        foreach (['quote_received', 'booking_received', 'lead_created'] as $key) {
            $this->assertNotSame('', EmailTemplateRenderer::render($key, [])['subject']);
        }
    }

    public function test_translations_helper_and_hreflang(): void
    {
        $page = Page::create(['title' => 'درباره ما', 'slug' => 'about', 'is_published' => true,
            'translations' => ['en' => ['title' => 'About us']]]);
        $this->assertSame('درباره ما', $page->translated('title', 'fa'));
        $this->assertSame('About us', $page->translated('title', 'en'));
        $this->assertSame(['fa', 'en'], $page->availableLocales());
        $urls = $page->hreflangUrls('https://example.com/page/about');
        $this->assertSame('https://example.com/page/about', $urls['fa']);
        $this->assertSame('https://example.com/page/about?lang=en', $urls['en']);
        $this->assertStringContainsString('hreflang="en"', I18n::hreflangTags('https://example.com/page/about'));

        // Product is not edited by this change; the shared helper still works.
        $product = Product::create(['title' => 'محصول', 'is_published' => true]);
        $product->forceFill(['translations' => ['en' => ['title' => 'Product']]])->save();
        $this->assertSame('Product', I18n::translated($product->fresh(), 'title', 'en'));
        $this->assertSame('محصول', I18n::translated($product->fresh(), 'title', 'fa'));
    }

    public function test_set_locale_middleware_and_switcher(): void
    {
        $this->seed(SettingsSeeder::class);
        $middleware = new SetLocale();
        $request = Request::create('/?lang=en');
        $request->setLaravelSession(app('session.store'));
        $middleware->handle($request, fn () => response('ok'));
        $this->assertSame('en', app()->getLocale());
        $this->assertSame('en', $request->session()->get('locale'));
        app()->setLocale('fa');

        $request = Request::create('/locale/en', 'GET', [], [], [], ['HTTP_REFERER' => 'http://localhost/page/about']);
        $request->setLaravelSession(app('session.store'));
        $response = (new LocaleController())->switch($request, 'en');
        $this->assertStringContainsString('lang=en', $response->getTargetUrl());
    }

    public function test_image_variants_and_srcset(): void
    {
        if (!ImageVariantService::supported()) $this->markTestSkipped('GD not available');
        Storage::fake('public');
        $image = imagecreatetruecolor(1200, 600);
        imagefilledrectangle($image, 0, 0, 1200, 600, imagecolorallocate($image, 200, 30, 30));
        $path = Storage::disk('public')->path('media/test.jpg');
        @mkdir(dirname($path), 0775, true);
        imagejpeg($image, $path, 90);
        imagedestroy($image);
        $media = Media::create(['disk' => 'public', 'path' => 'media/test.jpg', 'filename' => 'test.jpg',
            'mime_type' => 'image/jpeg', 'size' => filesize($path), 'alt' => 'تست']);
        $variants = ImageVariantService::generate($media);
        $this->assertArrayHasKey('thumb', $variants);
        $this->assertArrayHasKey('medium', $variants);
        $this->assertSame(300, $variants['thumb']['width']);
        $this->assertSame(1200, $media->fresh()->width);
        $this->assertStringContainsString('300w', $media->fresh()->srcset());
        $this->assertStringContainsString('test-thumb', $media->fresh()->variantUrl('thumb'));
        if (ImageVariantService::webpSupported()) {
            $this->assertArrayHasKey('thumb_webp', $variants);
        }
        // Non-image fallback.
        $video = Media::create(['disk' => 'public', 'path' => 'media/v.mp4', 'filename' => 'v.mp4',
            'mime_type' => 'video/mp4', 'size' => 10]);
        $this->assertSame([], ImageVariantService::generate($video));
        $this->assertSame($video->url, $video->variantUrl('thumb'));
    }

    public function test_seo_analyzer_and_schema_builder(): void
    {
        $cover = Media::create(['disk' => 'public', 'path' => 'media/c.jpg', 'filename' => 'c.jpg',
            'mime_type' => 'image/jpeg', 'size' => 10, 'alt' => 'تصویر مقاله']);
        $body = '<h2>بخش</h2><p>'.str_repeat('واژه ', 320).'</p>'
            .'<a href="/page/about">درباره</a> <a href="/products">محصولات</a>';
        $article = Article::create(['title' => str_repeat('عنوان مقاله سئو ', 3), 'slug' => 'seo-article',
            'excerpt' => str_repeat('توضیحات متای مناسب برای مقاله است. ', 5), 'body' => $body,
            'cover_media_id' => $cover->id, 'is_published' => true]);
        $result = SeoAnalyzer::analyze($article);
        $this->assertGreaterThanOrEqual(80, $result['score']);
        $weak = SeoAnalyzer::analyze(Page::create(['title' => 'x', 'slug' => 'x']));
        $this->assertLessThan(55, $weak['score']);
        $this->assertNotEmpty(SeoAnalyzer::analyzeMany('article'));

        $product = Product::create(['title' => 'محصول نمونه', 'price' => 100000, 'is_published' => true]);
        $schema = SchemaBuilder::product($product, 'https://example.com/products/x');
        $this->assertSame('Product', $schema['@type']);
        $this->assertSame(1000000, $schema['offers']['price']); // Toman -> Rial
        $faq = SchemaBuilder::faq([['question' => 'چرا؟', 'answer' => 'چون.']]);
        $this->assertSame('FAQPage', $faq['@type']);
        $this->assertStringContainsString('application/ld+json', SchemaBuilder::script($faq));
        $business = SchemaBuilder::localBusiness(['site_name' => 'آرمان', 'phone' => '021', 'address' => 'تهران']);
        $this->assertSame('LocalBusiness', $business['@type']);
    }

    public function test_guest_page_cache_only_for_safe_guest_gets(): void
    {
        $middleware = new GuestPageCache();
        $calls = 0;
        $next = function () use (&$calls) { $calls++; return response('<html>سلام</html>', 200, ['Content-Type' => 'text/html']); };
        $request = Request::create('/page/about');
        $request->setLaravelSession(app('session.store'));
        $first = $middleware->handle($request, $next);
        $second = $middleware->handle(Request::create('/page/about'), $next);
        $this->assertSame('MISS', $first->headers->get('X-Arman-Cache'));
        $this->assertSame('HIT', $second->headers->get('X-Arman-Cache'));
        $this->assertSame(1, $calls);

        // Sensitive query / admin path / authenticated user are never cached.
        $middleware->handle(Request::create('/page/about?token=secret'), $next);
        $middleware->handle(Request::create('/admin'), $next);
        $authRequest = Request::create('/page/about');
        $authRequest->setUserResolver(fn () => User::factory()->make());
        $middleware->handle($authRequest, $next);
        $this->assertSame(4, $calls);

        GuestPageCache::invalidate();
        $middleware->handle(Request::create('/page/about'), $next);
        $this->assertSame(5, $calls);
    }

    public function test_login_attempt_lockout_and_clear(): void
    {
        for ($i = 0; $i < LoginAttemptService::MAX_FAILURES; $i++) {
            LoginAttemptService::record('Admin@Example.com', '1.2.3.4', false);
        }
        $this->assertTrue(LoginAttemptService::isLocked('admin@example.com', '1.2.3.4'));
        $this->assertFalse(LoginAttemptService::isLocked('admin@example.com', '5.6.7.8'));
        $this->assertSame(0, LoginAttemptService::remainingAttempts('admin@example.com', '1.2.3.4'));
        LoginAttemptService::record('admin@example.com', '1.2.3.4', true);
        $this->assertFalse(LoginAttemptService::isLocked('admin@example.com', '1.2.3.4'));
    }

    public function test_totp_rfc_vector_and_user_lifecycle(): void
    {
        // RFC 4226/6238 test secret "12345678901234567890".
        $secret = TotpService::base32Encode('12345678901234567890');
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $secret);
        $this->assertSame('287082', TotpService::codeAt($secret, 59));
        $this->assertTrue(TotpService::verify($secret, '287082', 59));
        $this->assertFalse(TotpService::verify($secret, '000000', 59));

        $user = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $this->assertFalse(TotpService::isEnabled($user));
        ['secret' => $pending] = TotpService::beginEnrolment($user);
        // Pending enrolment must not lock the admin out.
        $this->assertFalse(TotpService::isEnabled($user->fresh()));
        $this->assertFalse(TotpService::confirm($user, '000000'));
        $this->assertTrue(TotpService::confirm($user, TotpService::codeAt($pending)));
        $this->assertTrue(TotpService::isEnabled($user->fresh()));
        $codes = TotpService::generateRecoveryCodes($user);
        $this->assertCount(8, $codes);
        $this->assertTrue(TotpService::verifyRecoveryCode($user, $codes[0]));
        $this->assertFalse(TotpService::verifyRecoveryCode($user->fresh(), $codes[0])); // single use
        TotpService::disable($user);
        $this->assertFalse(TotpService::isEnabled($user->fresh()));
    }

    public function test_ensure_two_factor_challenges_only_enabled_users(): void
    {
        Route::get('/two-factor', fn () => 'challenge')->name('two-factor.challenge');
        $middleware = new EnsureTwoFactor();
        $next = fn () => response('ok');

        $plain = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $request = Request::create('/admin');
        $request->setUserResolver(fn () => $plain);
        $request->setLaravelSession(app('session.store'));
        $this->assertSame('ok', $middleware->handle($request, $next)->getContent());

        ['secret' => $secret] = TotpService::beginEnrolment($plain);
        TotpService::confirm($plain, TotpService::codeAt($secret));
        $request = Request::create('/admin');
        $request->setUserResolver(fn () => $plain->fresh());
        $request->setLaravelSession(app('session.store'));
        $response = $middleware->handle($request, $next);
        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('/two-factor', $response->getTargetUrl());
    }

    public function test_upload_guard_rejects_dangerous_files(): void
    {
        $this->assertFalse(UploadGuard::isAllowed('/tmp/x.php', 'shell.php'));
        $this->assertFalse(UploadGuard::isAllowed('/tmp/x.jpg', 'photo.php.jpg'));
        $this->assertFalse(UploadGuard::isAllowed('/tmp/x.svg', 'logo.svg'));
        $tmp = tempnam(sys_get_temp_dir(), 'arman');
        file_put_contents($tmp, "<?php echo 'x';");
        $check = UploadGuard::inspect($tmp, 'photo.jpg');
        $this->assertFalse($check['ok']); // real MIME does not match .jpg
        @unlink($tmp);
    }

    public function test_custom_content_search_filter_and_seo_meta(): void
    {
        $this->seed(SettingsSeeder::class);
        $type = ContentType::create(['name' => 'شعبه‌ها', 'slug' => 'branches', 'is_active' => true,
            'fields' => [
                ['key' => 'city', 'label' => 'شهر', 'type' => 'select', 'options' => 'تهران، مشهد',
                 'required' => true, 'show_in_list' => true, 'filterable' => true],
                ['key' => 'phone', 'label' => 'تلفن', 'type' => 'text'],
            ]]);
        ContentEntry::create(['content_type_id' => $type->id, 'title' => 'شعبه مرکزی', 'slug' => 'central',
            'excerpt' => 'شعبه تهران', 'is_published' => true, 'data' => ['city' => 'تهران', 'phone' => '021']]);
        ContentEntry::create(['content_type_id' => $type->id, 'title' => 'شعبه شرق', 'slug' => 'east',
            'is_published' => true, 'data' => ['city' => 'مشهد', 'phone' => '051']]);

        $this->get('/content/branches')->assertOk()->assertSee('شعبه مرکزی')->assertSee('شعبه شرق');
        $this->get('/content/branches?f[city]='.urlencode('تهران'))
            ->assertOk()->assertSee('شعبه مرکزی')->assertDontSee('شعبه شرق');
        $this->get('/content/branches?q='.urlencode('مرکزی'))
            ->assertOk()->assertSee('شعبه مرکزی')->assertDontSee('شعبه شرق');
        // Invalid select filter value is ignored, not an error.
        $this->get('/content/branches?f[city]='.urlencode('ناموجود'))->assertOk()->assertSee('شعبه مرکزی');
        $this->get('/content/branches/central')->assertOk()
            ->assertSee('شعبه مرکزی')->assertSee('application/ld+json', false);
    }

    public function test_hidden_block_is_not_rendered(): void
    {
        $this->seed(SettingsSeeder::class);
        Page::create(['title' => 'صفحه بلوکی', 'slug' => 'blocks-page', 'is_published' => true,
            'blocks' => [
                ['type' => 'cta', 'data' => ['title' => 'بلوک آشکار', 'button_text' => 'تماس', 'button_url' => '/contact']],
                ['type' => 'cta', 'data' => ['title' => 'بلوک پنهان', '_hidden' => true]],
            ]]);
        $this->get('/page/blocks-page')->assertOk()
            ->assertSee('بلوک آشکار')->assertDontSee('بلوک پنهان');
    }

    public function test_admin_leads_csv_export_requires_staff_and_escapes_formulas(): void
    {
        Lead::create(['source' => 'manual', 'type' => 'contact', 'name' => '=HYPERLINK("x")',
            'email' => 'a@example.com', 'status' => 'new']);
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $request = Request::create('/admin/exports/leads');
        $request->setUserResolver(fn () => $admin);
        $response = (new AdminExportController())->leads($request);
        $csv = $response->getContent() ?: '';
        if ($csv === '') { // streamed response: capture output
            ob_start(); $response->sendContent(); $csv = ob_get_clean();
        }
        $this->assertStringContainsString('a@example.com', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $customer = User::factory()->create(['role' => 'customer']);
        $request = Request::create('/admin/exports/leads');
        $request->setUserResolver(fn () => $customer);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new AdminExportController())->leads($request);
    }

    public function test_cleanup_command_prunes_old_sessions_and_logs(): void
    {
        \DB::table('sessions')->insert([
            'id' => 'old-session', 'payload' => base64_encode(serialize(['cart.main.items' => [1 => 2]])),
            'last_activity' => now()->subDays(60)->timestamp,
        ]);
        \DB::table('sessions')->insert([
            'id' => 'new-session', 'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);
        LoginAttemptService::record('a@example.com', '1.1.1.1', false);
        $this->artisan('arman:cleanup', ['--days' => 30, '--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseHas('sessions', ['id' => 'old-session']);
        $this->artisan('arman:cleanup', ['--days' => 30])->assertSuccessful();
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'new-session']);
    }
}
