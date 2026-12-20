<?php
namespace App\Http\Controllers;
use App\Models\Lead;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
/**
 * Admin CSV exports. Coordinator route (auth + throttle):
 *   GET /admin/exports/leads  name: admin.exports.leads
 * Filters: status, type, source, assigned_to, q, from, to.
 */
class AdminExportController extends Controller
{
    public function leads(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('admin', 'editor', 'shop_manager'), 403);

        $query = Lead::query()->with('assignee')->latest();
        foreach (['status', 'type', 'source'] as $filter) {
            if ($request->filled($filter)) $query->where($filter, $request->string($filter));
        }
        if ($request->filled('assigned_to')) $query->where('assigned_to', $request->integer('assigned_to'));
        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(fn ($w) => $w->where('name', 'like', $q)->orWhere('email', 'like', $q)
                ->orWhere('phone', 'like', $q)->orWhere('company', 'like', $q));
        }
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $request->string('from'));
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $request->string('to'));

        $filename = 'leads-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Persian correctly
            fputcsv($out, ['id', 'نام', 'ایمیل', 'تلفن', 'شرکت', 'منبع', 'نوع', 'وضعیت', 'برچسب‌ها', 'مسئول', 'موضوع', 'پیام', 'تاریخ']);
            $query->chunk(500, function ($leads) use ($out): void {
                foreach ($leads as $lead) {
                    fputcsv($out, array_map(self::csvSafe(...), [
                        $lead->id, $lead->name, $lead->email, $lead->phone, $lead->company,
                        $lead->sourceLabel(), Lead::TYPES[$lead->type] ?? $lead->type,
                        $lead->statusLabel(), implode('، ', (array) $lead->tags),
                        $lead->assignee?->name, $lead->subject, $lead->message,
                        optional($lead->created_at)->format('Y-m-d H:i'),
                    ]));
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @, tab, CR). */
    private static function csvSafe(mixed $value): string
    {
        $value = (string) ($value ?? '');
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
