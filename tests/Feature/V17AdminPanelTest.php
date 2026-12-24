<?php

namespace Tests\Feature;

use App\Filament\Pages\Accounting;
use App\Filament\Pages\ClientSiteWizard;
use App\Filament\Pages\CustomCodes;
use App\Filament\Pages\Customizer;
use App\Filament\Pages\DeliveryChecklist;
use App\Filament\Pages\LowStock;
use App\Filament\Pages\ProjectHome;
use App\Filament\Pages\SeoAnalyzer;
use App\Filament\Pages\SeoCenter;
use App\Filament\Resources\Doctors\DoctorResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\PortfolioItems\PortfolioItemResource;
use App\Filament\Resources\Products\ProductResource;
use Tests\TestCase;

/** v17: clean builder menu, professional theme, scrollbar on the right. */
class V17AdminPanelTest extends TestCase
{
    public function test_core_site_building_items_stay_in_the_menu(): void
    {
        foreach ([ProjectHome::class, ClientSiteWizard::class, Customizer::class, CustomCodes::class, DeliveryChecklist::class, SeoCenter::class, PageResource::class, ProductResource::class] as $class) {
            $this->assertTrue($class::shouldRegisterNavigation(), $class.' must stay visible');
        }
        $this->assertSame('محتوا و سئو', SeoCenter::getNavigationGroup());
    }

    public function test_niche_items_are_hidden_but_not_deleted(): void
    {
        foreach ([Accounting::class, SeoAnalyzer::class, DoctorResource::class] as $class) {
            $this->assertFalse($class::shouldRegisterNavigation(), $class.' must be hidden from the menu');
            $this->assertTrue(class_exists($class), $class.' route/class must still exist');
        }
    }

    public function test_secondary_items_move_under_collapsed_advanced(): void
    {
        $this->assertSame('پیشرفته', LowStock::getNavigationGroup());
        $this->assertSame('پیشرفته', PortfolioItemResource::getNavigationGroup());
        $this->assertSame('پیشرفته', LeadResource::getNavigationGroup());
        $this->assertTrue(LeadResource::shouldRegisterNavigation());
    }

    public function test_panel_theme_fixes_scrollbar_side_and_stays_rtl(): void
    {
        $theme = file_get_contents(resource_path('views/filament/partials/panel-theme.blade.php'));
        $this->assertStringContainsString('html { direction: ltr; }', $theme);
        $this->assertStringContainsString('body { direction: rtl;', $theme);
        $this->assertStringContainsString('.fi-sidebar-nav { direction: ltr; }', $theme);
        $this->assertStringContainsString('Vazirmatn', $theme);
    }
}
