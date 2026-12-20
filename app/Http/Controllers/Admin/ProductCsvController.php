<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\Commerce\ProductCsvService;
use App\Services\Performance\PublicPageCache;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin product/inventory CSV import-export (v5). Admin/shop-manager only
 * (checked here as well as by the auth route group). Imports validate the
 * upload (CSV/text, max 5 MB), then delegate row validation to
 * ProductCsvService and report created/updated/skipped + per-row errors.
 */
class ProductCsvController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user?->isAdmin() === true, 403);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAdmin($request);
        $filename = 'products-'.now()->format('Ymd-His').'.csv';
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            ProductCsvService::exportTo($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importProducts(Request $request): JsonResponse|RedirectResponse
    {
        return $this->import($request, 'products');
    }

    public function importInventory(Request $request): JsonResponse|RedirectResponse
    {
        return $this->import($request, 'inventory');
    }

    private function import(Request $request, string $kind): JsonResponse|RedirectResponse
    {
        $this->authorizeAdmin($request);
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt'],
            'dry_run' => ['sometimes', 'boolean'],
        ], [
            'file.required' => 'فایل CSV را انتخاب کنید.',
            'file.max' => 'حجم فایل نباید از ۵ مگابایت بیشتر باشد.',
            'file.mimes' => 'فقط فایل CSV پذیرفته می‌شود.',
        ]);

        $path = $request->file('file')->getRealPath();
        $dryRun = $request->boolean('dry_run');
        $result = $kind === 'products'
            ? ProductCsvService::importProducts($path, null, $dryRun)
            : ProductCsvService::importInventory($path, null, $dryRun);

        if (!$dryRun && ($result['created'] + $result['updated']) > 0) {
            PublicPageCache::invalidateGroups(['products', 'sitemap']);
            ActivityLogger::log('products.csv_imported', null,
                "{$kind}: created={$result['created']} updated={$result['updated']} skipped={$result['skipped']}");
        }

        $message = ($dryRun ? 'پیش‌نمایش ورود: ' : 'ورود انجام شد: ')
            ."{$result['created']} ساخته، {$result['updated']} به‌روز، {$result['skipped']} ردشده.";
        if ($request->expectsJson()) {
            return response()->json(['message' => $message] + $result);
        }
        return back()->with($result['errors'] === [] ? 'success' : 'error', $message)
            ->with('csv_errors', array_slice($result['errors'], 0, 50));
    }
}
