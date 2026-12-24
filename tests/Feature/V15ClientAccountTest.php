<?php
namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use App\Support\ClientAccount;
use App\Support\SiteExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** v15: per-site client username/password + professional customer panel. */
class V15ClientAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_builder_sets_separate_client_login_per_site(): void
    {
        $a = Site::create(['name' => 'سایت الف', 'domain' => 'a.example.com', 'is_primary' => true, 'is_active' => true]);
        $b = Site::create(['name' => 'سایت ب', 'domain' => 'b.example.com', 'is_primary' => false, 'is_active' => true]);

        $ua = ClientAccount::setCredentials($a, 'صاحب الف', 'owner-a', 'secret-a-123');
        $ub = ClientAccount::setCredentials($b, 'صاحب ب', 'owner-b', 'secret-b-123');

        $this->assertSame('owner-a', ClientAccount::forSite($a)?->username);
        $this->assertSame('owner-b', ClientAccount::forSite($b)?->username);
        $this->assertNotSame($ua->password, 'secret-a-123'); // hashed only
        $this->assertTrue(Hash::check('secret-a-123', $ua->password));
        $this->assertFalse($ua->is_admin);
        $this->assertTrue($ua->canAccessSite($a, 'client'));
        $this->assertFalse($ua->canAccessSite($b, 'client'));

        // Username change without password keeps the old password.
        ClientAccount::setCredentials($a, 'صاحب الف', 'owner-a2', null);
        $this->assertTrue(Hash::check('secret-a-123', ClientAccount::forSite($a)->password));

        // Duplicate username across sites is rejected.
        $this->expectException(\InvalidArgumentException::class);
        ClientAccount::setCredentials($b, 'صاحب ب', 'owner-a2', 'secret-b-456');
    }

    public function test_export_contains_only_hash_and_import_restores_login(): void
    {
        $site = Site::create(['name' => 'میهن', 'domain' => 'mihan.example.com', 'is_primary' => true, 'is_active' => true]);
        ClientAccount::setCredentials($site, 'مدیر میهن', 'mihan-owner', 'mihan-pass-1');

        $data = SiteExporter::siteData($site, 'mihan.example.com');
        $this->assertSame('mihan-owner', $data['client_account']['username']);
        $this->assertStringNotContainsString('mihan-pass-1', json_encode($data));
        $this->assertTrue(Hash::check('mihan-pass-1', $data['client_account']['password_hash']));

        User::where('username', 'mihan-owner')->delete();
        SiteExporter::importData($data);
        $restored = User::where('username', 'mihan-owner')->first();
        $this->assertNotNull($restored);
        $this->assertTrue(Hash::check('mihan-pass-1', $restored->password));
        $this->assertFalse($restored->is_admin);
    }

    public function test_customer_panel_files_ship_in_customer_zip(): void
    {
        foreach ([
            'app/Filament/Customer/Pages/CustomerLogin.php',
            'app/Support/ClientAccount.php',
            'app/Auth/UsernameUserProvider.php',
            'resources/views/filament/customer/theme.blade.php',
            'resources/views/filament/customer/dashboard.blade.php',
        ] as $file) {
            $this->assertFalse(SiteExporter::isExcludedFromCustomerPackage($file), $file);
        }
    }
}
