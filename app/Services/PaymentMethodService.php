<?php
namespace App\Services;
use App\Support\Commerce;
use Carbon\CarbonInterface;
/**
 * Customer-facing payment methods (commerce_payment_methods setting).
 *
 *  zibal        full amount through the Zibal gateway now
 *  offline      card-to-card / bank transfer; customer uploads a receipt,
 *               an admin confirms it (Payment status pending_review -> paid)
 *  cod          cash on delivery; nothing payable online, stock is reserved
 *               when the order is accepted (see OrderService policy)
 *  deposit      a percentage now (gateway, or receipt upload), rest later
 *  installments first installment now, the rest on a monthly schedule
 *
 * Deposit/installment first payments go through Zibal when configured, or a
 * receipt upload when the customer provides one; otherwise the order waits
 * as pending for manual follow-up.
 */
class PaymentMethodService
{
    public const LABELS = [
        'zibal' => 'پرداخت آنلاین (زیبال)',
        'offline' => 'کارت‌به‌کارت / واریز آفلاین',
        'cod' => 'پرداخت در محل',
        'deposit' => 'پرداخت بیعانه',
        'installments' => 'پرداخت اقساطی',
    ];

    /** @return string[] enabled method keys in display order */
    public static function available(): array
    {
        return Commerce::paymentMethods();
    }

    public static function isAvailable(string $method): bool
    {
        return in_array($method, self::available(), true);
    }

    public static function label(string $method): string
    {
        return self::LABELS[$method] ?? $method;
    }

    public static function instructions(string $method): ?string
    {
        if ($method === 'installments') {
            $parts = array_filter([
                trim((string) (Commerce::raw('commerce_installment_instructions') ?? '')),
                Commerce::offlineInstructions(),
            ]);
            return $parts !== [] ? implode("\n", $parts) : null;
        }
        return match ($method) {
            'offline', 'deposit' => Commerce::offlineInstructions(),
            'cod' => Commerce::codInstructions(),
            default => null,
        };
    }

    public static function depositAmount(int $total): int
    {
        if ($total <= 0) return 0;
        return min($total, (int) ceil($total * Commerce::depositPercent() / 100));
    }

    /**
     * Installment schedule: equal monthly amounts, remainder on the first
     * installment (which is payable at checkout).
     *
     * @return array<int,array{sequence:int,amount:int,due_date:string}>
     */
    public static function installmentSchedule(
        int $total,
        ?int $count = null,
        ?CarbonInterface $start = null,
    ): array {
        $count = max(1, min(36, $count ?? Commerce::installmentCount()));
        $start = $start ? $start->copy() : now();
        $base = $total > 0 ? intdiv($total, $count) : 0;
        $remainder = $total - ($base * $count);
        $schedule = [];
        for ($i = 1; $i <= $count; $i++) {
            $schedule[] = [
                'sequence' => $i,
                'amount' => $base + ($i === 1 ? $remainder : 0),
                'due_date' => $start->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
            ];
        }
        return $schedule;
    }

    /** Amount the customer must pay right now for a method. */
    public static function payableNow(int $total, string $method): int
    {
        if ($total <= 0) return 0;
        return match ($method) {
            'cod' => 0,
            'deposit' => self::depositAmount($total),
            'installments' => self::installmentSchedule($total)[0]['amount'] ?? $total,
            default => $total,
        };
    }

    /** Does this method collect money through the online gateway now? */
    public static function usesGateway(string $method): bool
    {
        return in_array($method, ['zibal','deposit','installments'], true);
    }

    /** Can the customer attach a payment receipt for this method? */
    public static function acceptsReceipt(string $method): bool
    {
        return in_array($method, ['offline','deposit','installments'], true);
    }

    /**
     * View-ready options for a cart total.
     *
     * @return array<int,array{key:string,label:string,payable_now:int,instructions:?string,accepts_receipt:bool,is_default:bool}>
     */
    public static function options(int $total): array
    {
        $default = Commerce::defaultPaymentMethod();
        return array_map(fn (string $method) => [
            'key' => $method,
            'label' => self::label($method),
            'payable_now' => self::payableNow($total, $method),
            'instructions' => self::instructions($method),
            'accepts_receipt' => self::acceptsReceipt($method),
            'is_default' => $method === $default,
        ], self::available());
    }
}
