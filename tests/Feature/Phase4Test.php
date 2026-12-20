<?php
namespace Tests\Feature;
use App\Http\Controllers\InstallController;
use App\Models\ApiToken;
use App\Models\Article;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Site;
use App\Models\User;
use App\Services\BackupService;
use App\Services\UpdateChecker;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class Phase4Test extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        @unlink(InstallController::lockPath());
    }
    protected function tearDown(): void
    {
        @unlink(InstallController::lockPath());
        parent::tearDown();
    }
    public function test_redirect_middleware_counts_hits(): void
    {
        Redirect::create(['source'=>'/old-page','destination'=>'/articles','status_code'=>301,'is_active'=>true]);
        $this->get('/old-page')->assertRedirect('/articles')->assertStatus(301);
        $this->assertSame(1, Redirect::first()->hits);
    }
    public function test_public_api_and_token_write_api(): void
    {
        Article::create(['title'=>'مقاله API','body'=>'متن','is_published'=>true]);
        $this->getJson('/api/articles')->assertOk()->assertJsonFragment(['title'=>'مقاله API']);
        $this->postJson('/api/articles', ['title'=>'بدون توکن','body'=>'x'])->assertUnauthorized();
        $admin = User::create(['name'=>'مدیر','email'=>'admin@example.com',
            'password'=>Hash::make('secret-password'),'role'=>'admin','is_admin'=>true]);
        [, $plain] = ApiToken::issue($admin, 'test');
        $this->withToken($plain)->postJson('/api/articles', [
            'title'=>'مقاله ساخته‌شده با API','body'=>'متن تازه',
        ])->assertCreated()->assertJsonFragment(['title'=>'مقاله ساخته‌شده با API']);
        $this->assertDatabaseHas('articles', ['title'=>'مقاله ساخته‌شده با API','is_published'=>false]);
    }
    public function test_multisite_resolves_domain_and_scopes_pages(): void
    {
        $primary = Site::where('is_primary', true)->firstOrFail();
        $second = Site::create(['name'=>'فروشگاه دوم','domain'=>'shop.test','is_active'=>true]);
        Page::create(['title'=>'برگه اصلی','slug'=>'main-page','body'=>'اصلی','is_published'=>true,'site_id'=>$primary->id]);
        Page::create(['title'=>'برگه دوم','slug'=>'second-page','body'=>'دوم','is_published'=>true,'site_id'=>$second->id]);
        $this->get('http://localhost/page/main-page')->assertOk()->assertSee('برگه اصلی');
        $this->get('http://shop.test/page/second-page')->assertOk()->assertSee('برگه دوم');
        $this->get('http://shop.test/page/main-page')->assertNotFound();
        $this->get('http://localhost/page/second-page')->assertNotFound();
    }
    public function test_web_installer_creates_admin_then_locks(): void
    {
        $this->get('/install')->assertOk()->assertSee('نصب آرمان');
        $this->post('/install', [
            'site_name'=>'سایت تست','admin_name'=>'مدیر تست',
            'admin_email'=>'owner@example.com',
            'admin_password'=>'very-secret-password',
            'admin_password_confirmation'=>'very-secret-password',
            'demo_kit'=>'none',
        ])->assertRedirect('/admin');
        $admin = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertFileExists(InstallController::lockPath());
        $this->get('/install')->assertForbidden();
    }
    public function test_backup_create_and_update_check(): void
    {
        config(['arman.backup_path' => storage_path('framework/testing/backups')]);
        $path = BackupService::create();
        $this->assertFileExists($path);
        $this->assertNotNull(BackupService::pathFor(basename($path)));
        $this->assertNull(BackupService::pathFor('../secret.zip'));
        Http::fake(['api.github.com/*' => Http::response(['tag_name'=>'v9.9.9'])]);
        $this->assertSame('9.9.9', UpdateChecker::latestVersion(fresh: true));
        $this->assertTrue(UpdateChecker::updateAvailable());
    }
    public function test_demo_kits_are_idempotent(): void
    {
        $this->artisan('arman:demo', ['kit'=>'shop'])->assertSuccessful();
        $count = \App\Models\Product::count();
        $this->assertGreaterThanOrEqual(3, $count);
        $this->artisan('arman:demo', ['kit'=>'shop'])->assertSuccessful();
        $this->assertSame($count, \App\Models\Product::count());
        $this->artisan('arman:demo', ['kit'=>'corporate'])->assertSuccessful();
        $this->assertDatabaseHas('pages', ['slug'=>'services']);
    }
}
