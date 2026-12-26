<?php
namespace Tests\Feature;

use App\Models\Site;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** fix109: exported customer zip is complete and standalone-runnable. */
class Fix109CustomerZipCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_panel_resources_and_copy_helper_are_kept(): void
    {
        foreach ([
            'app/Filament/Resources/AbandonedCarts/AbandonedCartResource.php',
            'app/Filament/Resources/Comments/CommentResource.php',
            'app/Filament/Resources/ContactMessages/ContactMessageResource.php',
            'app/Filament/Resources/UserSubscriptions/UserSubscriptionResource.php',
            'app/Filament/Resources/WalletTransactions/WalletTransactionResource.php',
            'resources/views/filament/partials/copy-helper.blade.php',
        ] as $file) {
            $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage($file), $file);
            $this->assertFileExists(base_path($file), $file);
        }
        // Other builder partials stay out.
        $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage(
            'resources/views/filament/partials/builder-zoom-lock-panel.blade.php'));
    }

    public function test_customer_routes_do_not_point_at_missing_controllers(): void
    {
        foreach (glob(base_path('routes/*.php')) as $routeFile) {
            $out = SiteExporter::customerRoutesFile((string) file_get_contents($routeFile));
            foreach (['PageBuilderController', 'ProductCsvController', 'WordPressImportController',
                'DesignZoomLockController', 'AdminExportController', 'AnalyticsExportController'] as $missing) {
                $this->assertStringNotContainsString($missing, $out, basename($routeFile));
            }
            // Transformed routes must still be valid PHP.
            $tmp = tempnam(sys_get_temp_dir(), 'routes').'.php';
            file_put_contents($tmp, $out);
            exec('php -l '.escapeshellarg($tmp).' 2>&1', $lint, $code);
            unlink($tmp);
            $this->assertSame(0, $code, basename($routeFile).': '.implode("\n", $lint));
        }
    }

    public function test_exported_zip_listing_is_complete(): void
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
        foreach ([
            'app/Filament/Resources/AbandonedCarts/AbandonedCartResource.php',
            'app/Filament/Resources/Comments/CommentResource.php',
            'app/Filament/Resources/ContactMessages/ContactMessageResource.php',
            'app/Filament/Resources/UserSubscriptions/UserSubscriptionResource.php',
            'app/Filament/Resources/WalletTransactions/WalletTransactionResource.php',
            'resources/views/filament/partials/copy-helper.blade.php',
            'composer.json', 'composer.lock',
            'storage/framework/views/.gitignore',
            'storage/framework/cache/data/.gitignore',
            'storage/framework/sessions/.gitignore',
            'storage/logs/.gitignore',
        ] as $file) {
            $this->assertContains($file, $names, $file);
        }
        $this->assertNotContains('.env', $names);
        $this->assertNotContains('app/Providers/Filament/AdminPanelProvider.php', $names);
        $env = (string) $zip->getFromName('.env.example');
        $this->assertStringContainsString('DB_CONNECTION=mysql', $env);
        $this->assertStringContainsString('DB_HOST=', $env);
        $this->assertStringContainsString('DB_DATABASE=', $env);
        $this->assertStringContainsString('DB_USERNAME=', $env);
        $this->assertStringContainsString('DB_PASSWORD=', $env);
        $this->assertStringNotContainsString('sqlite', $env);
        $this->assertStringContainsString("env('DB_CONNECTION', 'mysql')",
            (string) file_get_contents(base_path('config/database.php')));
        $routes = $zip->getFromName('routes/web.php');
        $this->assertStringNotContainsString('DesignZoomLockController', (string) $routes);
        $zip->close();
        unlink($zipPath);
    }
}
