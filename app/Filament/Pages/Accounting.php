<?php
namespace App\Filament\Pages;

use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Services\Accounting\LedgerService;
use App\Support\CurrentSite;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Double-entry accounting page (v8): trial balance, entries, manual post. */
class Accounting extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calculator';
    protected static ?string $navigationLabel = 'حسابداری';
    protected static ?string $title = 'حسابداری دوطرفه';
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?int $navigationSort = 63;
    protected string $view = 'filament.pages.v8-accounting';

    public string $debitAccount = '1010';
    public string $creditAccount = '4010';
    public ?int $amount = null;
    public string $description = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', AccountingEntry::class) === true;
    }

    public function mount(): void { abort_unless(static::canAccess(), 403); }

    public function getViewData(): array
    {
        $siteId = CurrentSite::id();
        return [
            'enabled' => LedgerService::enabled(),
            'migrated' => Schema::hasTable('accounting_entries'),
            'trialBalance' => Schema::hasTable('accounting_accounts')
                ? LedgerService::trialBalance($siteId) : [],
            'entries' => Schema::hasTable('accounting_entries')
                ? AccountingEntry::withoutGlobalScopes()->with('lines.account')
                    ->when($siteId, fn ($q) => $q->where(fn ($w) => $w
                        ->where('site_id', $siteId)->orWhereNull('site_id')))
                    ->latest('id')->limit(30)->get()
                : collect(),
            'accounts' => Schema::hasTable('accounting_accounts')
                ? AccountingAccount::withoutGlobalScopes()->orderBy('code')->get() : collect(),
        ];
    }

    public function seedAccounts(): void
    {
        abort_unless(static::canAccess(), 403);
        $created = LedgerService::ensureDefaultAccounts(CurrentSite::id());
        Notification::make()->title("حساب‌های پیش‌فرض آماده شد ({$created} حساب جدید)")->success()->send();
    }

    public function postManual(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'debitAccount' => ['required', 'string', 'max:20'],
            'creditAccount' => ['required', 'string', 'max:20', 'different:debitAccount'],
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        try {
            LedgerService::post('manual:'.now()->format('YmdHis').':'.Auth::id(), [
                ['account' => $this->debitAccount, 'debit' => (int) $this->amount],
                ['account' => $this->creditAccount, 'credit' => (int) $this->amount],
            ], $this->description ?: 'سند دستی', CurrentSite::id(), 'manual', null, Auth::user());
            Notification::make()->title('سند متوازن ثبت شد')->success()->send();
            $this->amount = null;
            $this->description = '';
        } catch (Throwable $e) {
            Notification::make()->title('ثبت سند انجام نشد')->body($e->getMessage())->danger()->send();
        }
    }
}
