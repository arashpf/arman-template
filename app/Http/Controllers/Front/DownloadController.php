<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Modules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
/**
 * Digital product download. Every request re-checks:
 *  1. access — signed URL, order owner, checkout session, or invoice token
 *  2. the order is fully paid (deposit/installments unlock only at the end)
 *  3. the item belongs to the order and its product has a downloadable file
 *  4. the resolved file really lives inside its storage disk root
 */
class DownloadController extends Controller
{
    public function download(Request $request, string $number, int $item): BinaryFileResponse
    {
        $order = Order::where('number', $number)->firstOrFail();

        $allowed = $request->hasValidSignature()
            || ($order->user_id !== null && auth()->id() === $order->user_id)
            || session('last_order_number') === $number
            || $order->hasValidInvoiceToken($request->query('token') ?? $request->input('token'));
        abort_unless($allowed, 403);
        abort_unless($order->isPaid(), 403, 'دانلود پس از پرداخت کامل سفارش فعال می‌شود.');

        $orderItem = $order->items()->with('product.downloadableMedia')
            ->whereKey($item)->firstOrFail();
        $product = $orderItem->product;
        abort_unless($product && $product->isDownloadable(), 404);

        [$disk, $path] = $this->resolveFile($product);
        abort_unless($path !== null && Storage::disk($disk)->exists($path), 404);

        $absolute = Storage::disk($disk)->path($path);
        $root = realpath(Storage::disk($disk)->path(''));
        $real = realpath($absolute);
        abort_unless($root !== false && $real !== false
            && str_starts_with($real, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR), 404);

        Modules::hook('order.downloaded', $orderItem);

        $extension = pathinfo($real, PATHINFO_EXTENSION);
        $filename = $product->slug.($extension !== '' ? '.'.$extension : '');
        return response()->download($real, $filename);
    }

    /**
     * Prefer the explicit private path; fall back to the downloadable media
     * row (its own disk/path, still streamed through this controller).
     *
     * @return array{0:string,1:?string} [disk, relative path]
     */
    private function resolveFile($product): array
    {
        $path = $product->downloadablePath();
        if ($path !== null) return ['local', $path];

        $media = $product->downloadableMedia;
        if ($media && $media->path) {
            $mediaPath = trim(str_replace('\\', '/', (string) $media->path), '/');
            foreach (explode('/', $mediaPath) as $segment) {
                if ($segment === '..' || $segment === '') return ['local', null];
            }
            return [$media->disk ?: 'local', $mediaPath];
        }
        return ['local', null];
    }
}
