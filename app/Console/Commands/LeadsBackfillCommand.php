<?php
namespace App\Console\Commands;
use App\Models\Lead;
use App\Services\LeadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
/**
 * Backfill unified leads from the legacy inboxes. Idempotent through
 * leads.source_type+source_id, so it can run repeatedly / after imports.
 * Webhooks are NOT fired for backfilled leads.
 */
class LeadsBackfillCommand extends Command
{
    protected $signature = 'arman:leads:backfill
        {--source= : فقط یک منبع: contact|quote|booking|newsletter|order}
        {--dry-run : فقط شمارش، بدون نوشتن}';
    protected $description = 'انتقال پیام‌ها/استعلام‌ها/رزروها/خبرنامه/سفارش‌ها به لیدهای یکپارچه (CRM)';

    public function handle(): int
    {
        if (!Schema::hasTable('leads')) {
            $this->error('جدول leads وجود ندارد؛ ابتدا مایگریشن نسخه ۴ را اجرا کنید.');
            return self::FAILURE;
        }
        $only = $this->option('source');
        $dry = (bool) $this->option('dry-run');
        $totalCreated = 0; $totalSkipped = 0;

        foreach ($this->sources() as $key => $source) {
            if ($only && $only !== $key) continue;
            if (!Schema::hasTable($source['table'])) continue;
            $created = 0; $skipped = 0;
            DB::table($source['table'])->orderBy('id')->chunkById(200, function ($rows) use ($source, $dry, &$created, &$skipped): void {
                foreach ($rows as $row) {
                    $exists = Lead::withoutGlobalScopes()
                        ->where('source_type', $source['table'])->where('source_id', $row->id)->exists();
                    if ($exists) { $skipped++; continue; }
                    if (!$dry) {
                        LeadService::capture(($source['map'])($row) + [
                            'source_type' => $source['table'], 'source_id' => $row->id,
                            'dispatch_webhook' => false,
                        ]);
                    }
                    $created++;
                }
            });
            $this->line("{$source['table']}: ".($dry ? 'قابل انتقال' : 'ساخته شد')." {$created} — رد شد (تکراری) {$skipped}");
            $totalCreated += $created; $totalSkipped += $skipped;
        }
        $this->info("جمع: {$totalCreated} لید ".($dry ? 'قابل انتقال' : 'ساخته شد')."، {$totalSkipped} تکراری.");
        return self::SUCCESS;
    }

    private function sources(): array
    {
        return [
            'contact' => [
                'table' => 'contact_messages',
                'map' => fn ($r) => [
                    'source' => 'contact', 'type' => 'contact',
                    'name' => $r->name ?? null, 'email' => $r->email ?? null,
                    'phone' => $r->phone ?? null, 'subject' => $r->subject ?? null,
                    'message' => $r->message ?? null, 'ip_address' => $r->ip_address ?? null,
                    'status' => !empty($r->is_read) ? 'contacted' : 'new',
                    'payload' => ['is_read' => (bool) ($r->is_read ?? false)],
                ],
            ],
            'quote' => [
                'table' => 'product_quotes',
                'map' => fn ($r) => [
                    'source' => 'quote', 'type' => 'quote', 'site_id' => $r->site_id ?? null,
                    'name' => $r->name ?? null, 'email' => $r->email ?? null,
                    'phone' => $r->phone ?? null, 'company' => $r->company ?? null,
                    'message' => $r->message ?? null, 'ip_address' => $r->ip_address ?? null,
                    'status' => match ($r->status ?? 'new') {
                        'won' => 'won', 'lost' => 'lost', 'quoted', 'reviewing' => 'qualified', default => 'new',
                    },
                    'notes' => $r->admin_note ?? null,
                    'payload' => ['product_id' => $r->product_id ?? null, 'quantity' => $r->quantity ?? null,
                                  'quote_status' => $r->status ?? null],
                ],
            ],
            'booking' => [
                'table' => 'booking_requests',
                'map' => fn ($r) => [
                    'source' => 'booking', 'type' => 'booking', 'site_id' => $r->site_id ?? null,
                    'name' => $r->name ?? null, 'email' => $r->email ?? null,
                    'phone' => $r->phone ?? null, 'subject' => $r->service ?? null,
                    'message' => $r->message ?? null, 'ip_address' => $r->ip_address ?? null,
                    'status' => match ($r->status ?? 'new') {
                        'confirmed', 'done' => 'won', 'cancelled' => 'lost', default => 'new',
                    },
                    'notes' => $r->admin_note ?? null,
                    'payload' => ['service' => $r->service ?? null, 'preferred_date' => $r->preferred_date ?? null,
                                  'preferred_time' => $r->preferred_time ?? null, 'guests' => $r->guests ?? null],
                ],
            ],
            'newsletter' => [
                'table' => 'newsletter_subscribers',
                'map' => fn ($r) => [
                    'source' => 'newsletter', 'type' => 'subscriber',
                    'name' => $r->name ?? null, 'email' => $r->email ?? null,
                    'status' => !empty($r->unsubscribed_at) ? 'lost' : (!empty($r->confirmed_at) ? 'qualified' : 'new'),
                    'tags' => ['خبرنامه'],
                    'payload' => ['confirmed_at' => $r->confirmed_at ?? null,
                                  'unsubscribed_at' => $r->unsubscribed_at ?? null],
                ],
            ],
            'order' => [
                'table' => 'orders',
                'map' => fn ($r) => [
                    'source' => 'order', 'type' => 'customer', 'site_id' => $r->site_id ?? null,
                    'name' => $r->customer_name ?? null, 'email' => $r->customer_email ?? null,
                    'phone' => $r->customer_phone ?? null,
                    'subject' => isset($r->number) ? 'سفارش '.$r->number : null,
                    'message' => $r->note ?? null,
                    'status' => in_array($r->status ?? '', ['cancelled', 'refunded'], true) ? 'lost'
                        : (!empty($r->paid_at) ? 'won' : 'qualified'),
                    'payload' => ['order_number' => $r->number ?? null, 'order_status' => $r->status ?? null,
                                  'total' => $r->total ?? null, 'user_id' => $r->user_id ?? null],
                ],
            ],
        ];
    }
}
