<?php
namespace Tests\Feature;

use App\Support\SiteExporter;
use Tests\TestCase;

/** fix29: customer zip has no builder admin panel, /admin -> /customer. */
class Fix29CustomerZipTest extends TestCase
{
    public function test_builder_admin_code_is_excluded(): void
    {
        foreach ([
            'app/Providers/Filament/AdminPanelProvider.php',
            'app/Filament/Pages/ProjectHome.php',
            'app/Filament/Pages/ClientSiteWizard.php',
            'app/Filament/Pages/Customizer.php',
            'app/Filament/Pages/CustomCodes.php',
            'app/Filament/Pages/Modules.php',
            'app/Filament/Resources/CustomThemes/CustomThemeResource.php',
            'app/Filament/Resources/Sites/SiteResource.php',
            'app/Filament/Widgets/SalesOverviewWidget.php',
            'resources/views/filament/pages/customizer.blade.php',
            'database/database.sqlite',
            '.env',
        ] as $file) {
            $this->assertTrue(SiteExporter::isExcludedFromCustomerPackage($file), $file);
        }
    }

    public function test_customer_panel_and_frontend_are_kept(): void
    {
        foreach ([
            'app/Providers/Filament/CustomerPanelProvider.php',
            'app/Filament/Customer/Pages/CustomerDashboard.php',
            'app/Filament/Resources/Orders/OrderResource.php',
            'app/Filament/Resources/Products/ProductResource.php',
            'app/Filament/Resources/MediaResource.php',
            'resources/views/filament/customer/dashboard.blade.php',
            'app/Http/Controllers/Front/HomeController.php',
            'data/site-data.json',
        ] as $file) {
            $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage($file), $file);
        }
    }

    public function test_customer_bootstrap_has_no_admin_panel(): void
    {
        $providers = SiteExporter::customerProvidersFile(
            (string) file_get_contents(base_path('bootstrap/providers.php')));
        $this->assertStringNotContainsString('AdminPanelProvider', $providers);
        $this->assertStringContainsString('CustomerPanelProvider', $providers);

        $app = SiteExporter::customerBootstrapAppFile(
            (string) file_get_contents(base_path('bootstrap/app.php')));
        $this->assertStringContainsString('CustomerPackageGuard', $app);
        $this->assertStringNotContainsString('/admin/login', $app);
        $this->assertStringContainsString("redirect('/customer')",
            SiteExporter::customerGuardMiddleware());
    }
}
