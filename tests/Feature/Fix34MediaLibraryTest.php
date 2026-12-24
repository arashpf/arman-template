<?php
namespace Tests\Feature;
use App\Models\Media;
use Tests\TestCase;
class Fix34MediaLibraryTest extends TestCase
{
    public function test_media_url_is_relative_and_copyable(): void
    {
        $m = new Media(['disk' => 'public', 'path' => 'media/2026/12/logo.png']);
        $this->assertSame('/storage/media/2026/12/logo.png', $m->url);
        $src = file_get_contents(app_path('Filament/Resources/MediaResource.php'));
        $this->assertStringContainsString('contentGrid', $src);
        $this->assertStringContainsString('armanCopy(', $src);
    }
}
