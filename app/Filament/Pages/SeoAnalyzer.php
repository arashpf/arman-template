<?php
namespace App\Filament\Pages;
use App\Services\SeoAnalyzer as Analyzer;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
class SeoAnalyzer extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass-circle';
    protected static ?string $navigationLabel = 'تحلیل سئو';
    protected static ?string $title = 'تحلیل سئو و دسترس‌پذیری محتوا';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?int $navigationSort = 40;
    protected string $view = 'filament.pages.seo-analyzer';
    public string $typeFilter = 'all';
    public string $search = '';
    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole('admin', 'editor') === true;
    }
    public function mount(): void { abort_unless(static::canAccess(), 403); }
    public function getViewData(): array
    {
        $rows = Analyzer::analyzeMany($this->typeFilter, 50, trim($this->search));
        return ['rows' => $rows, 'summary' => Analyzer::summary($rows)];
    }
}
