<?php
namespace App\Filament\Pages;

use App\Models\Experiment;
use App\Models\FeatureFlag;
use App\Services\Experiments\ExperimentService;
use App\Services\Experiments\FeatureFlagService;
use App\Support\CurrentSite;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Feature flags + A/B experiments page (v8), aggregate reports only. */
class Experiments extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-beaker';
    protected static ?string $navigationLabel = 'آزمایش و Feature Flag';
    protected static ?string $title = 'آزمایش A/B و فعال‌سازی تدریجی';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?int $navigationSort = 54;
    protected string $view = 'filament.pages.v8-experiments';

    public string $flagKey = '';
    public int $flagRollout = 0;
    public string $experimentKey = '';
    public string $experimentName = '';
    public string $variantA = '';
    public string $variantB = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', Experiment::class) === true;
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        $experiments = Schema::hasTable('experiments')
            ? Experiment::withoutGlobalScopes()->latest('id')->limit(30)->get() : collect();
        return [
            'enabled' => FeatureFlagService::enabled(),
            'migrated' => Schema::hasTable('experiments'),
            'flags' => Schema::hasTable('feature_flags')
                ? FeatureFlag::withoutGlobalScopes()->latest('id')->limit(30)->get() : collect(),
            'experiments' => $experiments,
            'reports' => $experiments->mapWithKeys(
                fn (Experiment $e) => [$e->id => ExperimentService::report($e)])->all(),
        ];
    }

    public function saveFlag(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'flagKey' => ['required', 'string', 'max:80'],
            'flagRollout' => ['required', 'integer', 'min:0', 'max:100'],
        ]);
        try {
            FeatureFlagService::set($this->flagKey, true, $this->flagRollout, CurrentSite::id());
            Notification::make()->title('Feature Flag ذخیره شد')->success()->send();
            $this->flagKey = '';
        } catch (Throwable $e) {
            Notification::make()->title('ذخیره انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }

    public function toggleFlag(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $flag = FeatureFlag::withoutGlobalScopes()->findOrFail($id);
        $flag->forceFill(['is_enabled' => !$flag->is_enabled])->save();
    }

    public function createExperiment(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'experimentKey' => ['required', 'string', 'max:80'],
            'experimentName' => ['required', 'string', 'max:190'],
            'variantA' => ['required', 'string', 'max:500'],
            'variantB' => ['required', 'string', 'max:500'],
        ]);
        try {
            Experiment::withoutGlobalScopes()->updateOrCreate(
                ['site_id' => CurrentSite::id(), 'key' => $this->experimentKey],
                ['name' => $this->experimentName, 'kind' => 'headline',
                    'variants' => [
                        ['key' => 'a', 'label' => $this->variantA, 'weight' => 50,
                            'payload' => ['text' => $this->variantA]],
                        ['key' => 'b', 'label' => $this->variantB, 'weight' => 50,
                            'payload' => ['text' => $this->variantB]],
                    ],
                    'is_active' => true]);
            Notification::make()->title('آزمایش ساخته و فعال شد')->success()->send();
            $this->experimentKey = $this->experimentName = $this->variantA = $this->variantB = '';
        } catch (Throwable $e) {
            Notification::make()->title('ساخت آزمایش انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }

    public function toggleExperiment(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $experiment = Experiment::withoutGlobalScopes()->findOrFail($id);
        $experiment->forceFill(['is_active' => !$experiment->is_active])->save();
    }
}
