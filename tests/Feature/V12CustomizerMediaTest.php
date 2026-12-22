<?php
namespace Tests\Feature;
use App\Models\Setting;
use App\Models\Site;
use App\Support\CurrentSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class V12CustomizerMediaTest extends TestCase
{
    use RefreshDatabase;
    public function test_site_toggle_off_override_wins_over_global(): void
    {
        Setting::set('header_show_search', '1');
        $site = Site::create(['name'=>'میهن سنگ‌شکن','domain'=>'mihansangshekan.com','is_primary'=>false,'is_active'=>true]);
        Setting::set("site:{$site->id}:header_show_search", '0');
        CurrentSite::set($site);
        $this->assertSame('0', (string) Setting::get('header_show_search'));
    }
    public function test_customizer_sections_defined(): void
    {
        $this->assertArrayHasKey('header', \App\Filament\Pages\Customizer::SECTIONS);
        $this->assertArrayHasKey('library', \App\Filament\Pages\Customizer::SECTIONS);
    }
}
