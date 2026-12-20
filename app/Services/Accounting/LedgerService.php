<?php
namespace App\Services\Accounting;

use App\Models\AccountingAccount;
use App\Models\AccountingEntry;
use App\Models\Order;
use App\Models\User;
use App\Models\VendorCommission;
use App\Models\VendorPayout;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Simple double-entry ledger (v8).
 *
 * Every entry must balance (sum debit == sum credit > 0) and carries a
 * unique reference = idempotency key, so auto-postings (sale / wallet /
 * commission / payout / refund) can be retried safely. Amounts are integer
 * تومان. Disabled by default (config arman.v8.accounting.enabled); when
 * off, every method is a no-op returning null so commerce flows never
 * depend on accounting being configured.
 *
 * Default chart: 1010 نقد/درگاه، 2010 بدهی کیف پول مشتری، 2020 بدهی
 * فروشنده، 4010 درآمد فروش، 4020 درآمد کمیسیون، 5010 برگشت فروش،
 * 5020 سهم فروشنده.
 */
class LedgerService
{
    public const DEFAULT_ACCOUNTS = [
        '1010' => ['نقد و درگاه پرداخت', 'asset'],
        '2010' => ['بدهی کیف پول مشتریان', 'liability'],
        '2020' => ['بدهی به فروشندگان', 'liability'],
        '4010' => ['درآمد فروش', 'revenue'],
        '4020' => ['درآمد کمیسیون مارکت‌پلیس', 'revenue'],
        '5010' => ['برگشت از فروش', 'expense'],
        '5020' => ['سهم فروشنده از فروش', 'expense'],
    ];

    public static function enabled(): bool
    {
        return (bool) config('arman.v8.accounting.enabled', false)
            && Schema::hasTable('accounting_entries');
    }

    private static function autoPost(): bool
    {
        return self::enabled() && (bool) config('arman.v8.accounting.auto_post', true);
    }

    /** Create the default chart for a site (idempotent). */
    public static function ensureDefaultAccounts(?int $siteId = null): int
    {
        if (!Schema::hasTable('accounting_accounts')) return 0;
        $created = 0;
        foreach (self::DEFAULT_ACCOUNTS as $code => [$name, $type]) {
            $account = AccountingAccount::withoutGlobalScopes()->firstOrCreate(
                ['site_id' => $siteId, 'code' => (string) $code],
                ['name' => $name, 'type' => $type, 'is_active' => true]);
            if ($account->wasRecentlyCreated) $created++;
        }
        return $created;
    }

    public static function account(string $code, ?int $siteId = null): ?AccountingAccount
    {
        self::ensureDefaultAccounts($siteId);
        return AccountingAccount::withoutGlobalScopes()
            ->where('code', $code)
            ->where(fn ($q) => $siteId ? $q->where('site_id', $siteId)->orWhereNull('site_id') : $q->whereNull('site_id'))
            ->orderByRaw('site_id is null')->first();
    }

    /**
     * Post a balanced journal entry. $lines: [['account'=>'1010','debit'=>100],
     * ['account'=>'4010','credit'=>100]] (account = code or id).
     * Same $reference again => the existing entry, nothing re-posted.
     */
    public static function post(
        string $reference, array $lines, ?string $description = null,
        ?int $siteId = null, ?string $sourceType = null, ?int $sourceId = null,
        ?User $actor = null,
    ): ?AccountingEntry {
        if (!self::enabled()) return null;
        $reference = mb_substr(trim($reference), 0, 160);
        if ($reference === '') throw new RuntimeException('مرجع سند حسابداری لازم است.');

        $normalized = [];
        $debit = 0;
        $credit = 0;
        foreach ($lines as $line) {
            $d = max(0, (int) ($line['debit'] ?? 0));
            $c = max(0, (int) ($line['credit'] ?? 0));
            if (($d > 0) === ($c > 0)) {
                throw new RuntimeException('هر ردیف سند باید دقیقاً یک طرف بدهکار یا بستانکار داشته باشد.');
            }
            $accountRef = $line['account'] ?? null;
            $account = is_int($accountRef)
                ? AccountingAccount::withoutGlobalScopes()->find($accountRef)
                : self::account((string) $accountRef, $siteId);
            if (!$account) throw new RuntimeException('حساب حسابداری یافت نشد: '.$accountRef);
            $normalized[] = ['accounting_account_id' => $account->id,
                'debit' => $d, 'credit' => $c, 'memo' => $line['memo'] ?? null];
            $debit += $d;
            $credit += $c;
        }
        if ($debit <= 0 || $debit !== $credit) {
            throw new RuntimeException('سند حسابداری متوازن نیست (بدهکار باید برابر بستانکار باشد).');
        }

        return DB::transaction(function () use ($reference, $normalized, $description, $siteId, $sourceType, $sourceId, $actor): AccountingEntry {
            $existing = AccountingEntry::withoutGlobalScopes()
                ->where('reference', $reference)->lockForUpdate()->first();
            if ($existing) return $existing;
            $entry = AccountingEntry::create([
                'site_id' => $siteId, 'reference' => $reference,
                'source_type' => $sourceType, 'source_id' => $sourceId,
                'description' => $description ? mb_substr($description, 0, 500) : null,
                'status' => 'posted', 'entry_date' => now()->toDateString(),
                'created_by' => $actor?->id,
            ]);
            foreach ($normalized as $line) $entry->lines()->create($line);
            return $entry->load('lines.account');
        });
    }

    /** Reverse an entry with a mirrored entry (original stays for audit). */
    public static function reverse(AccountingEntry $entry, ?User $actor = null): ?AccountingEntry
    {
        if (!self::enabled()) return null;
        $entry->loadMissing('lines');
        $lines = $entry->lines->map(fn ($line) => [
            'account' => (int) $line->accounting_account_id,
            'debit' => (int) $line->credit, 'credit' => (int) $line->debit,
            'memo' => 'برگشت سند '.$entry->reference,
        ])->all();
        $reversal = self::post($entry->reference.':reversal', $lines,
            'برگشت: '.($entry->description ?? $entry->reference),
            $entry->site_id, 'reversal', $entry->id, $actor);
        if ($reversal && $entry->status !== 'reversed') {
            $entry->forceFill(['status' => 'reversed'])->saveQuietly();
        }
        return $reversal;
    }

    // ---- Auto-postings (idempotent, no-op when disabled) -----------------

    public static function recordSale(Order $order): ?AccountingEntry
    {
        if (!self::autoPost() || (int) $order->total <= 0) return null;
        return self::post('order:'.$order->id.':sale', [
            ['account' => '1010', 'debit' => (int) $order->total],
            ['account' => '4010', 'credit' => (int) $order->total],
        ], 'فروش سفارش '.$order->number, $order->site_id, 'order', $order->id);
    }

    public static function recordRefund(Order $order): ?AccountingEntry
    {
        $amount = (int) ($order->refund_amount ?? 0);
        if (!self::autoPost() || $amount <= 0) return null;
        return self::post('order:'.$order->id.':refund', [
            ['account' => '5010', 'debit' => $amount],
            ['account' => '1010', 'credit' => $amount],
        ], 'برگشت سفارش '.$order->number, $order->site_id, 'order', $order->id);
    }

    public static function recordWallet(WalletTransaction $transaction): ?AccountingEntry
    {
        if (!self::autoPost() || (int) $transaction->amount <= 0) return null;
        $amount = (int) $transaction->amount;
        // Credit (top-up): cash in, wallet liability up. Debit: reverse.
        $lines = $transaction->type === 'credit'
            ? [['account' => '1010', 'debit' => $amount], ['account' => '2010', 'credit' => $amount]]
            : [['account' => '2010', 'debit' => $amount], ['account' => '1010', 'credit' => $amount]];
        return self::post('wallet:'.$transaction->id, $lines,
            'کیف پول کاربر '.$transaction->user_id, $transaction->site_id,
            'wallet_transaction', $transaction->id);
    }

    public static function recordCommission(?VendorCommission $commission): ?AccountingEntry
    {
        if (!self::autoPost() || !$commission || (int) $commission->vendor_amount <= 0) return null;
        return self::post('commission:'.$commission->id, [
            ['account' => '5020', 'debit' => (int) $commission->vendor_amount,
                'memo' => 'کمیسیون سایت: '.(int) $commission->commission_amount],
            ['account' => '2020', 'credit' => (int) $commission->vendor_amount],
        ], 'سهم فروشنده از سفارش '.$commission->order_id, $commission->site_id,
            'vendor_commission', $commission->id);
    }

    public static function recordPayout(VendorPayout $payout): ?AccountingEntry
    {
        if (!self::autoPost() || $payout->status !== 'paid' || (int) $payout->amount <= 0) return null;
        return self::post('payout:'.$payout->id, [
            ['account' => '2020', 'debit' => (int) $payout->amount],
            ['account' => '1010', 'credit' => (int) $payout->amount],
        ], 'تسویه فروشنده '.$payout->vendor_id, $payout->site_id,
            'vendor_payout', $payout->id);
    }

    // ---- Reports ----------------------------------------------------------

    /**
     * Trial balance per account for a site (null = primary/global rows).
     * @return array<int,array{code:string,name:string,type:string,debit:int,credit:int,balance:int}>
     */
    public static function trialBalance(?int $siteId = null): array
    {
        if (!Schema::hasTable('accounting_accounts')) return [];
        self::ensureDefaultAccounts($siteId);
        $accounts = AccountingAccount::withoutGlobalScopes()
            ->where(fn ($q) => $siteId ? $q->where('site_id', $siteId)->orWhereNull('site_id') : $q->whereNull('site_id'))
            ->orderBy('code')->get();
        $sums = DB::table('accounting_lines')
            ->join('accounting_entries', 'accounting_entries.id', '=', 'accounting_lines.accounting_entry_id')
            ->when($siteId !== null, fn ($q) => $q->where(fn ($w) => $w
                ->where('accounting_entries.site_id', $siteId)->orWhereNull('accounting_entries.site_id')))
            ->when($siteId === null, fn ($q) => $q->whereNull('accounting_entries.site_id'))
            ->groupBy('accounting_lines.accounting_account_id')
            ->select('accounting_lines.accounting_account_id')
            ->selectRaw('SUM(accounting_lines.debit) as debit')
            ->selectRaw('SUM(accounting_lines.credit) as credit')
            ->get()->keyBy('accounting_account_id');
        return $accounts->map(function (AccountingAccount $account) use ($sums): array {
            $row = $sums->get($account->id);
            $debit = (int) ($row->debit ?? 0);
            $credit = (int) ($row->credit ?? 0);
            // Normal balance side by account type.
            $balance = in_array($account->type, ['asset', 'expense'], true)
                ? $debit - $credit : $credit - $debit;
            return ['code' => (string) $account->code, 'name' => $account->name,
                'type' => $account->type, 'debit' => $debit, 'credit' => $credit,
                'balance' => $balance];
        })->all();
    }

    public static function trialBalanceCsv(?int $siteId = null): string
    {
        $out = "\xEF\xBB\xBF".'"code","name","type","debit","credit","balance"'."\r\n";
        foreach (self::trialBalance($siteId) as $row) {
            $cells = array_map(
                fn ($cell) => '"'.str_replace('"', '""', (string) $cell).'"',
                [$row['code'], $row['name'], $row['type'], $row['debit'], $row['credit'], $row['balance']]);
            $out .= implode(',', $cells)."\r\n";
        }
        return $out;
    }
}
