<?php
namespace App\Http\Controllers;

use App\Models\PageView;
use App\Services\AnalyticsReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin CSV export of privacy-first analytics (aggregates + raw page views). */
class AnalyticsExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('admin', 'editor', 'shop_manager'), 403);

        $days = max(1, min(365, $request->integer('days', 30)));
        $from = now()->subDays($days - 1)->startOfDay();
        $to = now()->endOfDay();
        $siteId = $request->filled('site_id') ? $request->integer('site_id') : null;
        $mode = $request->input('mode', 'daily'); // daily|pages|sources|raw

        $filename = 'analytics-'.$mode.'-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function () use ($mode, $from, $to, $siteId): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel/Persian
            match ($mode) {
                'pages' => $this->writePages($out, $from, $to, $siteId),
                'sources' => $this->writeSources($out, $from, $to, $siteId),
                'raw' => $this->writeRaw($out, $from, $to, $siteId),
                default => $this->writeDaily($out, $from, $to, $siteId),
            };
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function writeDaily($out, Carbon $from, Carbon $to, ?int $siteId): void
    {
        fputcsv($out, ['تاریخ', 'بازدید', 'بازدیدکننده یکتای روزانه']);
        foreach (AnalyticsReport::daily($from, $to, $siteId) as $row) {
            fputcsv($out, [$row['day'], $row['views'], $row['uniques']]);
        }
        $summary = AnalyticsReport::summary($from, $to, $siteId);
        fputcsv($out, []);
        fputcsv($out, ['خلاصه', 'مقدار']);
        foreach ([
            'کل بازدید' => $summary['views'],
            'بازدیدکننده یکتا (روزانه)' => $summary['unique_visitors'],
            'ارسال فرم' => $summary['form_submissions'],
            'لید' => $summary['leads'],
            'سفارش' => $summary['orders'],
            'سفارش پرداخت‌شده' => $summary['paid_orders'],
            'نرخ تبدیل فرم ٪' => $summary['form_conversion_rate'],
            'نرخ تبدیل سفارش ٪' => $summary['order_conversion_rate'],
        ] as $label => $value) {
            fputcsv($out, [$label, $value]);
        }
    }

    private function writePages($out, Carbon $from, Carbon $to, ?int $siteId): void
    {
        fputcsv($out, ['مسیر', 'بازدید', 'بازدیدکننده یکتا']);
        foreach (AnalyticsReport::topPages($from, $to, $siteId, 500) as $row) {
            fputcsv($out, [self::csvSafe($row['path']), $row['views'], $row['uniques']]);
        }
    }

    private function writeSources($out, Carbon $from, Carbon $to, ?int $siteId): void
    {
        fputcsv($out, ['منبع (دامنه ارجاع‌دهنده)', 'بازدید', 'بازدیدکننده یکتا']);
        foreach (AnalyticsReport::topSources($from, $to, $siteId, 500) as $row) {
            fputcsv($out, [self::csvSafe($row['source']), $row['views'], $row['uniques']]);
        }
    }

    private function writeRaw($out, Carbon $from, Carbon $to, ?int $siteId): void
    {
        fputcsv($out, ['زمان', 'مسیر', 'منبع', 'زبان', 'دستگاه', 'سایت']);
        PageView::withoutGlobalScopes()
            ->whereBetween('viewed_at', [$from, $to])
            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
            ->orderBy('viewed_at')
            ->chunk(1000, function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    // No visitor_hash in the export: aggregates are enough.
                    fputcsv($out, [
                        optional($row->viewed_at)->format('Y-m-d H:i:s'),
                        self::csvSafe($row->path),
                        self::csvSafe($row->referrer_host ?? 'direct'),
                        $row->locale, $row->device, $row->site_id,
                    ]);
                }
            });
    }

    private static function csvSafe(?string $value): string
    {
        $value = (string) ($value ?? '');
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
