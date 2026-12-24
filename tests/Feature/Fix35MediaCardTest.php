<?php
namespace Tests\Feature;
use Tests\TestCase;
class Fix35MediaCardTest extends TestCase
{
    public function test_media_preview_uses_disk_path_not_relative_url(): void
    {
        $src = file_get_contents(app_path('Filament/Resources/MediaResource.php'));
        // Filament ImageColumn treats "/storage/..." as a disk path and
        // drops the preview; the column must receive the real file path.
        $this->assertStringContainsString('->disk(fn (Media $r) => $r->disk', $src);
        $this->assertStringContainsString('$r->isImage() ? $r->path : null', $src);
        $this->assertStringNotContainsString('$r->isImage() ? $r->url : null', $src);
        // Card text stays inside the card.
        $this->assertStringContainsString('text-overflow:ellipsis', $src);
        $this->assertStringContainsString('min-width:0;max-width:100%;overflow:hidden', $src);
        // Copy link still gives the relative direct URL.
        $this->assertStringContainsString('armanCopy(', $src);
    }
}
