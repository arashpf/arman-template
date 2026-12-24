<?php
namespace Tests\Feature;
use Tests\TestCase;
class Fix36MediaCopyTest extends TestCase
{
    public function test_copy_is_client_side_and_verified(): void
    {
        $src = file_get_contents(app_path('Filament/Resources/MediaResource.php'));
        // No server action claiming success, no unverified copyable column.
        $this->assertStringNotContainsString('copyable()', $src);
        $this->assertStringNotContainsString("Notification::make()->title('لینک مستقیم کپی شد", $src);
        $this->assertStringContainsString('armanCopy(', $src);
        $helper = file_get_contents(resource_path('views/filament/partials/copy-helper.blade.php'));
        $this->assertStringContainsString("document.execCommand('copy')", $helper);
        $this->assertStringContainsString('if (ok) return done(true);', $helper);
        $this->assertStringContainsString('Ctrl+C', $helper);
        $admin = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
        $this->assertStringContainsString('copy-helper', $admin);
    }
}
