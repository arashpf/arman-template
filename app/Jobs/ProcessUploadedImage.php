<?php
namespace App\Jobs;
use App\Models\Media;
use App\Services\ImageVariantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued image post-processing for a fresh upload (v5): generate the
 * thumb/medium/large (+WebP) variants off the request cycle.
 * GenerateImageVariants already exists for the same service; this job is
 * the upload-pipeline entry point (dedicated `images` queue, unique per
 * media row so double-dispatch from panel + API cannot race).
 *
 *   ProcessUploadedImage::dispatch($media->id);
 */
class ProcessUploadedImage implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(public int $mediaId)
    {
        $this->onQueue('images');
    }

    /** One in-flight job per media row. */
    public function uniqueId(): string
    {
        return 'arman-image-'.$this->mediaId;
    }

    public function handle(): void
    {
        $media = Media::withoutGlobalScopes()->find($this->mediaId);
        if (!$media || !$media->isImage()) return;
        ImageVariantService::generate($media);
    }
}
