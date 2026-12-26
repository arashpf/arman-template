<?php
namespace Tests\Feature;

use App\Models\Site;
use App\Support\ClientAccount;
use App\Support\SiteExporter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** fix111: no exported route/bootstrap file references a missing class. */
class Fix111ExportedRoutesAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_bootstrap_cache_is_excluded(): void
    {
        foreach (['bootstrap/cache/services.php', 'bootstrap/cache/packages.php',
            'bootstrap/cache/config.php', 'bootstrap/cache/routes-v7.php'] as $file) {
            $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage($file), $file);
        }
        $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage('bootstrap/cache/.gitignore'));
    }

    public function test_route_to_missing_controller_is_rewritten(): void
    {
        $routes = <<<'PHP'
<?php
use App\Http\Controllers\CommerceController;
use App\Http\Controllers\Admin\DesignZoomLockController;
use App\Http\Controllers\V8\V8CommerceController;
use Illuminate\Support\Facades\Route;
Route::get('/x', [CommerceController::class, 'index']);
Route::post('/y', [DesignZoomLockController::class, 'store']);
Route::get('/z', [V8CommerceController::class, 'orderTracking']);
PHP;
        $out = SiteExporter::customerRoutesFile($routes);
        $this->assertStringNotContainsString('CommerceController::class', str_replace('V8CommerceController::class', '', $out));
        $this->assertStringNotContainsString('DesignZoomLockController', $out);
        // Controllers that ship in the zip keep their real routes.
        $this->assertStringContainsString('V8CommerceController::class', $out);
        $tmp = tempnam(sys_get_temp_dir(), 'routes').'.php';
        file_put_contents($tmp, $out);
        exec('php -l '.escapeshellarg($tmp).' 2>&1', $lint, $code);
        unlink($tmp);
        $this->assertSame(0, $code, implode("\n", $lint));
    }

    public function test_real_exported_zip_route_references_all_exist(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => null,
            'is_primary' => false, 'is_active' => true]);
        $zipPath = SiteExporter::exportZip($site, 'mihansangshekan.com');
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $inZip = array_flip($names);

        // No stale framework cache ships (it referenced AdminPanelProvider).
        foreach ($names as $name) {
            if (str_starts_with($name, 'bootstrap/cache/') && !str_ends_with($name, '/')) {
                $this->assertSame('bootstrap/cache/.gitignore', $name);
            }
        }
        $this->assertArrayNotHasKey('app/Providers/Filament/AdminPanelProvider.php', $inZip);
        // The v8 commerce controller ships, so its routes stay real.
        $this->assertArrayHasKey('app/Http/Controllers/V8/V8CommerceController.php', $inZip);
        $this->assertStringContainsString('V8CommerceController::class',
            (string) $zip->getFromName('routes/v8-commerce.php'));

        // Every App\ class imported or ::class-referenced by an exported
        // route/bootstrap file must exist inside the zip.
        foreach ($names as $name) {
            if (!preg_match('#^(routes/[^/]+\.php|bootstrap/(app|providers)\.php)$#', $name)) {
                continue;
            }
            $body = (string) $zip->getFromName($name);
            $refs = [];
            if (preg_match_all('/^use\s+(App\\\\[A-Za-z0-9_\\\\]+)(?:\s+as\s+\w+)?;/m', $body, $m)) {
                $refs = array_merge($refs, $m[1]);
            }
            if (preg_match_all('/\\\\?(App(?:\\\\[A-Za-z0-9_]+)+)::class/', $body, $m)) {
                $refs = array_merge($refs, $m[1]);
            }
            foreach (array_unique($refs) as $class) {
                $rel = 'app/'.str_replace('\\', '/', substr($class, 4)).'.php';
                $this->assertArrayHasKey($rel, $inZip, "{$name} references missing {$class}");
            }
            $this->assertStringNotContainsString('AdminPanelProvider', $body, $name);
        }
        $zip->close();
        unlink($zipPath);
    }

    public function test_saved_customer_password_persists_and_modal_shows_masked_status(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com',
            'is_primary' => true, 'is_active' => true]);
        ClientAccount::setCredentials($site, 'صاحب سایت', 'mihan-owner', 'saved-pass-123');
        $hash = ClientAccount::forSite($site)->password;
        $this->assertNotSame('saved-pass-123', $hash); // hashed, never plaintext

        // Re-saving the modal with the password field empty keeps it.
        ClientAccount::setCredentials($site, 'صاحب سایت', 'mihan-owner', null);
        $this->assertSame($hash, ClientAccount::forSite($site)->password);
        $this->assertTrue(Hash::check('saved-pass-123', ClientAccount::forSite($site)->password));

        // Typing a new password replaces it.
        ClientAccount::setCredentials($site, 'صاحب سایت', 'mihan-owner', 'new-pass-456');
        $this->assertTrue(Hash::check('new-pass-456', ClientAccount::forSite($site)->password));
        $this->assertFalse(Hash::check('saved-pass-123', ClientAccount::forSite($site)->password));

        // The modal clearly shows the saved state with masked dots and
        // never renders the real password.
        $page = (string) file_get_contents(base_path('app/Filament/Pages/DeliveryChecklist.php'));
        $this->assertStringContainsString('●●●●●●●●', $page);
        $this->assertStringContainsString('رمز قبلاً ذخیره شده است', $page);
        $this->assertStringNotContainsString('saved-pass-123', $page);
    }
}
