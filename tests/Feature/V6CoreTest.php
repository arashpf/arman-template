<?php
namespace Tests\Feature;

use App\Http\Middleware\EnsureSiteAccess;
use App\Http\Middleware\GuestPageCache;
use App\Models\Article;
use App\Models\GiftCard;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Policies\ArticlePolicy;
use App\Policies\GiftCardPolicy;
use App\Services\Modules\ModuleLoader;
use App\Services\Modules\ModulePackageInstaller;
use App\Services\Security\OutboundUrlGuard;
use App\Support\AdminNotifier;
use App\Support\ClientSiteWizard;
use App\Support\CurrentSite;
use App\Support\HtmlSanitizer;
use App\Support\Operations\BackupManager;
use App\Support\Operations\HealthChecker;
use App\Support\Operations\SafeLogReader;
use App\Support\Pwa;
use App\Support\SafeUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * V6 section A: negative authorisation / multisite, SSRF, module ZIP
 * loader, PWA, client-site wizard, backup integrity, panel notifications.
 */
class V6CoreTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CurrentSite::reset();
        parent::tearDown();
    }

    // ---------- authorisation / multisite ----------

    public function test_per_site_editor_can_edit_own_site_but_not_another_client(): void
    {
        $siteA = Site::factory()->create(['domain' => 'a.example.com']);
        $siteB = Site::factory()->create(['domain' => 'b.example.com']);
        $editor = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $siteA->users()->attach($editor->id, ['role' => 'editor']);
        $articleA = Article::create(['title' => 'الف', 'slug' => 'a-post', 'site_id' => $siteA->id]);
        $articleB = Article::create(['title' => 'ب', 'slug' => 'b-post', 'site_id' => $siteB->id]);

        $policy = new ArticlePolicy();
        CurrentSite::set($siteA);
        $this->assertTrue($policy->update($editor, $articleA));
        $this->assertTrue($policy->viewAny($editor));
        $this->assertFalse($policy->update($editor, $articleB));
        $this->assertFalse($policy->delete($editor, $articleB));
    }

    public function test_global_editor_with_membership_cannot_cross_sites(): void
    {
        $siteA = Site::factory()->create();
        $siteB = Site::factory()->create();
        $editor = User::factory()->create(['role' => 'editor', 'is_admin' => false]);
        $siteA->users()->attach($editor->id, ['role' => 'editor']);
        $articleB = Article::create(['title' => 'ب', 'slug' => 'b2', 'site_id' => $siteB->id]);
        CurrentSite::set($siteB);
        $this->assertFalse((new ArticlePolicy())->update($editor, $articleB));
        $this->assertFalse((new ArticlePolicy())->viewAny($editor));
    }

    public function test_resources_without_policy_in_v5_are_now_restricted(): void
    {
        $author = User::factory()->create(['role' => 'author', 'is_admin' => false]);
        $shop = User::factory()->create(['role' => 'shop_manager', 'is_admin' => false]);
        $card = new GiftCard(['code' => 'X', 'site_id' => null]);
        $policy = new GiftCardPolicy();
        $this->assertFalse($policy->viewAny($author));
        $this->assertFalse($policy->update($author, $card));
        $this->assertTrue($policy->viewAny($shop));
        $this->assertFalse($policy->delete($shop, $card));
    }

    public function test_site_owner_cannot_manage_users_or_sites(): void
    {
        $site = Site::factory()->create();
        $owner = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $site->users()->attach($owner->id, ['role' => 'owner']);
        CurrentSite::set($site);
        $this->assertFalse($owner->can('viewAny', User::class));
        $this->assertFalse($owner->can('update', $site));
        $this->assertFalse($owner->can('viewAny', \App\Models\Webhook::class));
    }

    public function test_export_site_access_middleware_blocks_other_site(): void
    {
        $siteA = Site::factory()->create();
        $siteB = Site::factory()->create();
        $editor = User::factory()->create(['role' => 'editor', 'is_admin' => false]);
        $siteA->users()->attach($editor->id, ['role' => 'editor']);
        CurrentSite::set($siteA);
        $middleware = new EnsureSiteAccess();
        $request = Request::create('/admin/exports/analytics?site_id='.$siteB->id);
        $request->setUserResolver(fn () => $editor);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $middleware->handle($request, fn () => response('ok'), 'admin', 'editor', 'shop_manager');
    }

    // ---------- SSRF / safe urls / sanitiser ----------

    public function test_outbound_guard_blocks_private_and_rebinding_hosts(): void
    {
        $this->assertFalse(OutboundUrlGuard::allowed('http://127.0.0.1/hook'));
        $this->assertFalse(OutboundUrlGuard::allowed('http://169.254.169.254/latest/meta-data'));
        $this->assertFalse(OutboundUrlGuard::allowed('https://10.0.0.5/hook'));
        $this->assertFalse(OutboundUrlGuard::allowed('file:///etc/passwd'));
        $this->assertFalse(OutboundUrlGuard::allowed('https://user:pass@example.com/hook'));
        $this->assertFalse(OutboundUrlGuard::allowed('https://example.com:8443/hook'));
        // DNS rebinding: public name resolving to a private address.
        $rebinding = OutboundUrlGuard::validate('https://hooks.example.com/x', [
            'resolver' => fn () => ['93.184.216.34', '192.168.1.10'],
        ]);
        $this->assertFalse($rebinding['ok']);
        $public = OutboundUrlGuard::validate('https://hooks.example.com/x', [
            'resolver' => fn () => ['93.184.216.34'],
        ]);
        $this->assertTrue($public['ok']);
        $this->assertSame(['hooks.example.com:443:93.184.216.34'], $public['curl_resolve']);
        // AI allowlist + https only.
        $this->assertFalse(OutboundUrlGuard::aiEndpoint('http://api.openai.com/v1')['ok']);
        $this->assertFalse(OutboundUrlGuard::aiEndpoint('https://evil.example.com/v1')['ok']);
        // Redirect downgrade / cross-host.
        $this->assertFalse(OutboundUrlGuard::redirectAllowed('https://example.com/a', 'http://example.com/b'));
        $this->assertFalse(OutboundUrlGuard::redirectAllowed('https://example.com/a', 'https://other.example.net/b'));
        $this->assertTrue(OutboundUrlGuard::redirectAllowed('https://example.com/a', '/b'));
        $this->assertFalse(OutboundUrlGuard::updateRepository('../../etc/passwd'));
        $this->assertTrue(OutboundUrlGuard::updateRepository('arashpf/arman-template'));
    }

    public function test_safe_url_and_html_sanitiser(): void
    {
        $this->assertSame('#', SafeUrl::href('//evil.example.com'));
        $this->assertSame('#', SafeUrl::href('javascript:alert(1)'));
        $this->assertSame('/products', SafeUrl::href('/products'));
        $this->assertNull(SafeUrl::redirectDestination('javascript:alert(1)'));
        $this->assertNull(SafeUrl::redirectDestination('//evil.example.com'));
        $this->assertSame('/new', SafeUrl::redirectDestination('/new'));

        $out = HtmlSanitizer::clean(
            '<p onclick="x()">سلام</p><template><script>bad()</script></template>'
            .'<a href="java&#9;script:alert(1)">x</a>'
            .'<a href="https://example.com" target="_blank">ok</a>'
        );
        $this->assertStringNotContainsString('onclick', $out);
        $this->assertStringNotContainsString('bad()', $out);
        $this->assertStringNotContainsString('javascript', $out);
        $this->assertStringContainsString('rel="noopener noreferrer"', $out);
    }

    public function test_guest_cache_never_caches_invoice_or_csrf_pages(): void
    {
        $middleware = new GuestPageCache();
        $invoice = Request::create('/invoice/1001/secret-token');
        $response = $middleware->handle($invoice, fn () => response('<html>invoice</html>'));
        $this->assertNull($response->headers->get('X-Arman-Cache'));

        $page = Request::create('/articles/hello');
        $response = $middleware->handle($page, fn () => response(
            '<html><form><input type="hidden" name="_token" value="abc"></form></html>'
        ));
        $this->assertNull($response->headers->get('X-Arman-Cache'));
    }

    // ---------- module ZIP loader ----------

    private function makeModuleZip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'arman-module-').'.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) $zip->addFromString($name, $content);
        $zip->close();
        return $path;
    }

    public function test_module_zip_traversal_and_critical_scan_are_blocked(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $installer = new ModulePackageInstaller();

        $traversal = $this->makeModuleZip([
            'manifest.json' => json_encode(['name' => 'X', 'slug' => 'evil-mod',
                'version' => '1.0.0', 'core_version' => '^6.0']),
            '../evil.php' => '<?php echo 1;',
        ]);
        try {
            $installer->installToQuarantine(
                new UploadedFile($traversal, 'evil.zip', 'application/zip', null, true), $admin);
            $this->fail('path traversal must be rejected');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('ناامن', $e->getMessage());
        } finally {
            @unlink($traversal);
        }

        $critical = $this->makeModuleZip([
            'manifest.json' => json_encode(['name' => 'بد', 'slug' => 'critical-mod',
                'version' => '1.0.0', 'core_version' => '^6.0']),
            'src/Bad.php' => "<?php eval(\$_GET['x']);",
        ]);
        try {
            $module = $installer->installToQuarantine(
                new UploadedFile($critical, 'bad.zip', 'application/zip', null, true), $admin);
            $this->assertTrue($module->hasCriticalFindings());
            $this->assertSame('quarantined', $module->status);
            try {
                $installer->activate($module, $admin, true);
                $this->fail('critical package must not activate');
            } catch (\RuntimeException) {
                $this->assertSame('quarantined', $module->fresh()->status);
            }
            $installer->delete($module, $admin);
        } finally {
            @unlink($critical);
        }
    }

    public function test_module_activation_requires_trust_and_loader_verifies_checksum(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $editor = User::factory()->create(['is_admin' => false, 'role' => 'editor']);
        $slug = 'v6-sample';
        $zipPath = $this->makeModuleZip([
            'manifest.json' => json_encode([
                'name' => 'ماژول نمونه', 'slug' => $slug, 'version' => '1.0.0',
                'core_version' => '^6.0',
                'namespace' => 'ArmanModules\\V6Sample\\',
                'provider' => 'ArmanModules\\V6Sample\\V6SampleServiceProvider',
                'autoload' => ['psr-4' => ['ArmanModules\\V6Sample\\' => 'src/']],
                'routes' => 'routes/web.php', 'views' => 'resources/views',
                'permissions' => ['نمایش صفحه نمونه'],
            ]),
            'src/V6SampleServiceProvider.php' => <<<'PHP'
<?php
namespace ArmanModules\V6Sample;
use Illuminate\Support\ServiceProvider;
class V6SampleServiceProvider extends ServiceProvider
{
    public function boot(): void {}
}
PHP,
            'routes/web.php' => <<<'PHP'
<?php
use Illuminate\Support\Facades\Route;
Route::get('/v6-sample/ping', fn () => 'pong')->name('ping');
PHP,
            'resources/views/hello.blade.php' => 'سلام از ماژول',
        ]);
        $installer = new ModulePackageInstaller();
        try {
            $module = $installer->installToQuarantine(
                new UploadedFile($zipPath, 'sample.zip', 'application/zip', null, true), $admin);
            $this->assertNotEmpty($module->checksum);
            // Non-super-admin and missing trust confirmation are refused.
            try {
                $installer->activate($module, $editor, true);
                $this->fail('editor must not activate modules');
            } catch (\RuntimeException) {
            }
            try {
                $installer->activate($module, $admin, false);
                $this->fail('activation without trust confirmation must fail');
            } catch (\RuntimeException) {
            }
            $module = $installer->activate($module, $admin, true);
            $this->assertSame('active', $module->status);
            $this->assertNotNull($module->trust_confirmed_at);

            ModuleLoader::register($this->app);
            $this->assertContains($slug, ModuleLoader::loaded());
            $this->assertTrue(\Illuminate\Support\Facades\Route::has('module.'.$slug.'.ping'));
            $this->assertTrue(view()->exists($slug.'::hello'));

            // Tampering after activation: loader refuses on next register.
            File::append(storage_path('app/modules/'.$slug.'/routes/web.php'), "\n// tampered\n");
            ModuleLoader::register($this->app);
            $this->assertArrayHasKey($slug, ModuleLoader::errors());

            $installer->deactivate($module->fresh(), $admin);
            $installer->delete($module->fresh(), $admin);
        } finally {
            @unlink($zipPath);
            File::deleteDirectory(storage_path('app/modules/'.$slug));
            File::deleteDirectory(storage_path('app/modules-quarantine/'.$slug));
        }
    }

    // ---------- wizard ----------

    public function test_client_site_wizard_preview_apply_and_no_overwrite(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $data = [
            'profile' => 'corporate', 'domain' => 'Client.Example.com',
            'site_name' => 'شرکت مشتری', 'site_tagline' => 'شعار',
            'theme' => 'corporate', 'palette' => 'blue', 'primary_color' => '#123456',
            'phone' => '02100000000', 'email' => 'info@client.example.com',
            'create_pages' => true, 'create_menu' => true, 'demo_content' => false,
            'pwa_enabled' => true, 'maintenance' => false, 'confirm_overwrite' => false,
        ];
        $preview = ClientSiteWizard::preview($data);
        $this->assertSame('client.example.com', $preview['summary']['domain']);
        $this->assertDatabaseMissing('sites', ['domain' => 'client.example.com']);

        $result = ClientSiteWizard::apply($data, $admin);
        $site = $result['site'];
        $this->assertTrue($result['created']);
        $this->assertSame('owner', $admin->siteRole($site));
        $this->assertGreaterThan(0, Page::withoutGlobalScope('site')->where('site_id', $site->id)->count());
        $this->assertSame('شرکت مشتری', Setting::get("site:{$site->id}:site_name"));
        // Primary site brand is untouched by the client setup.
        $this->assertNotSame('شرکت مشتری', Setting::get('site_name'));

        // Edit a client page, re-run: content must not be overwritten.
        $page = Page::withoutGlobalScope('site')->where('site_id', $site->id)->first();
        $page->update(['title' => 'عنوان ویرایش‌شده مشتری']);
        $again = ClientSiteWizard::apply($data, $admin);
        $this->assertFalse($again['created']);
        $this->assertSame('عنوان ویرایش‌شده مشتری', $page->fresh()->title);
        $warnings = ClientSiteWizard::preview($data)['warnings'];
        $this->assertNotEmpty($warnings);

        // Non-super-admin cannot run the wizard.
        $editor = User::factory()->create(['is_admin' => false, 'role' => 'editor']);
        $this->expectException(\InvalidArgumentException::class);
        ClientSiteWizard::apply($data, $editor);
    }

    // ---------- PWA ----------

    public function test_pwa_manifest_service_worker_and_disable_switch(): void
    {
        Setting::set('site_name', 'فروشگاه تست');
        Setting::set('pwa_enabled', '1', 'operations');
        require base_path('routes/v6-core.php');

        $this->get('/manifest.webmanifest')->assertOk()
            ->assertJsonPath('name', 'فروشگاه تست')
            ->assertJsonPath('display', 'standalone');
        $sw = $this->get('/sw.js')->assertOk()->getContent();
        $this->assertStringContainsString("'/admin'", $sw);
        $this->assertStringContainsString("'/checkout'", $sw);
        $this->assertStringContainsString('arman-pwa-', $sw);
        $this->get('/offline')->assertOk()->assertSee('اتصال اینترنت قطع است');
        $this->assertTrue(Pwa::enabled());

        Setting::set('pwa_enabled', '0', 'operations');
        $this->assertFalse(Pwa::enabled());
        $this->get('/manifest.webmanifest')->assertNotFound();
        $this->get('/sw.js')->assertNotFound();
    }

    // ---------- backup / health / log ----------

    public function test_backup_checksum_verify_and_test_restore(): void
    {
        $dir = storage_path('app/backup-test-v6-'.bin2hex(random_bytes(3)));
        config(['arman.backup_path' => $dir]);
        // Point the backup at a real SQLite file (tests run on :memory:).
        $dbFile = $dir.'-source.sqlite';
        $pdo = new \PDO('sqlite:'.$dbFile);
        $pdo->exec('CREATE TABLE demo (id INTEGER PRIMARY KEY)');
        $pdo = null;
        config(['database.connections.sqlite.database' => $dbFile]);
        try {
            $path = BackupManager::create();
            $this->assertFileExists(BackupManager::sidecarPath($path));
            $verify = BackupManager::verify($path);
            $this->assertTrue($verify['ok'], implode(' ', $verify['problems']));
            $this->assertTrue($verify['checksum_ok']);
            $test = BackupManager::testRestore($path);
            $this->assertTrue($test['ok'], implode(' ', $test['problems']));

            file_put_contents($path, 'tamper', FILE_APPEND);
            $this->assertFalse(BackupManager::verify($path)['checksum_ok']);
        } finally {
            File::deleteDirectory($dir);
            @unlink($dbFile);
        }
    }

    public function test_health_and_log_redaction(): void
    {
        $report = HealthChecker::run();
        $this->assertContains($report['status'], ['ok', 'warn', 'fail']);
        $keys = array_column($report['checks'], 'key');
        foreach (['php', 'database', 'disk', 'cache', 'queue', 'backup'] as $key) {
            $this->assertContains($key, $keys);
        }
        $redacted = SafeLogReader::redact(
            'failed password=hunter2 token: abc123 Bearer xyz.123 '
            .'at /var/www/html/app/Foo.php for user@example.com 09123456789'
        );
        $this->assertStringNotContainsString('hunter2', $redacted);
        $this->assertStringNotContainsString('abc123', $redacted);
        $this->assertStringNotContainsString('/var/www', $redacted);
        $this->assertStringNotContainsString('user@example.com', $redacted);
        $this->assertStringNotContainsString('09123456789', $redacted);
    }

    // ---------- notifications ----------

    public function test_panel_notifications_are_site_scoped_and_deduped(): void
    {
        $siteA = Site::factory()->create();
        $siteB = Site::factory()->create();
        $super = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $managerB = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $siteB->users()->attach($managerB->id, ['role' => 'shop_manager']);
        $managerA = User::factory()->create(['role' => 'customer', 'is_admin' => false]);
        $siteA->users()->attach($managerA->id, ['role' => 'shop_manager']);
        $customer = User::factory()->create(['role' => 'customer', 'is_admin' => false]);

        $order = Order::create([
            'number' => 'V6-1001', 'status' => 'pending', 'site_id' => $siteB->id,
            'customer_name' => 'مشتری', 'total' => 100000,
        ]);
        $lead = Lead::create([
            'source' => 'contact', 'type' => 'contact', 'status' => 'new',
            'name' => 'سرنخ', 'site_id' => $siteB->id,
        ]);

        $created = AdminNotifier::scanRecent(24);
        $this->assertGreaterThanOrEqual(4, $created); // order+lead to super+managerB
        $this->assertSame(2, $super->notifications()->count());
        $this->assertSame(2, $managerB->notifications()->count());
        $this->assertSame(0, $managerA->notifications()->count());
        $this->assertSame(0, $customer->notifications()->count());
        // Idempotent: a second scan creates nothing new.
        $this->assertSame(0, AdminNotifier::scanRecent(24));
        $types = $managerB->notifications()->get()->map(fn ($n) => $n->data['type'])->all();
        $this->assertContains('order.created', $types);
        $this->assertContains('lead.created', $types);
    }
}
