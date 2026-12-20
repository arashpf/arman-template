<?php
namespace App\Jobs;
use App\Models\Media;
use App\Services\ImageVariantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
/** Async variant generation; dispatch after a media upload is created. */
class GenerateImageVariants implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 2;
    public function __construct(public int $mediaId) {}
    public function handle(): void
    {
        $media = Media::withoutGlobalScopes()->find($this->mediaId);
        if ($media) ImageVariantService::generate($media);
    }
}
