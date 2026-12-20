<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Industrial product datasheet download (v5). Streams the product's
 * datasheet media (falling back to the catalog media) through the app —
 * the storage path is never exposed, unpublished products 404, the file
 * must resolve inside its disk root, and only document/image types are
 * served as attachments with nosniff.
 */
class ProductDatasheetController extends Controller
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'png', 'jpg', 'jpeg', 'webp'];

    public function __invoke(string $slug): BinaryFileResponse
    {
        $product = Product::published()->with(['datasheet', 'catalog'])
            ->where('slug', $slug)->firstOrFail();
        $media = $product->datasheet ?: $product->catalog;
        abort_unless($media instanceof Media && $media->path, 404);

        $path = trim(str_replace('\\', '/', (string) $media->path), '/');
        foreach (explode('/', $path) as $segment) {
            abort_if($segment === '..' || $segment === '', 404);
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(in_array($extension, self::ALLOWED_EXTENSIONS, true), 404);

        $disk = $media->disk ?: 'public';
        abort_unless(Storage::disk($disk)->exists($path), 404);
        $absolute = Storage::disk($disk)->path($path);
        $root = realpath(Storage::disk($disk)->path(''));
        $real = realpath($absolute);
        abort_unless($root !== false && $real !== false
            && str_starts_with($real, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR), 404);

        $filename = $product->slug.'-datasheet.'.$extension;
        return response()->download($real, $filename, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
