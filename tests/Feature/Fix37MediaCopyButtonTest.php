<?php
namespace Tests\Feature;
use Tests\TestCase;
class Fix37MediaCopyButtonTest extends TestCase
{
    public function test_copy_button_is_a_view_column_not_sanitized_html(): void
    {
        $resource = file_get_contents(app_path('Filament/Resources/MediaResource.php'));
        $this->assertStringContainsString("ViewColumn::make('copy_link')", $resource);
        $this->assertStringContainsString("filament.tables.media-copy", $resource);
        $view = file_get_contents(resource_path('views/filament/tables/media-copy.blade.php'));
        $this->assertStringContainsString('کپی لینک مستقیم', $view);
        $this->assertStringContainsString('armanCopy', $view);
    }
}
