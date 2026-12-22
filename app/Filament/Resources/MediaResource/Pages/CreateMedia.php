<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, ...self::metadata($data['path'])];
    }
    public static function metadata(string $path): array
    {
        $disk = 'public';
        $mime = Storage::disk($disk)->mimeType($path) ?: 'application/octet-stream';
        $size = Storage::disk($disk)->size($path);
        if (!in_array($mime, MediaResource::ALLOWED_MIME_TYPES, true)) {
            Storage::disk($disk)->delete($path);
            throw ValidationException::withMessages(['path'=>'نوع فایل مجاز نیست. فقط JPG، PNG، WebP، GIF، MP4 و WebM پذیرفته می‌شود.']);
        }
        $limit = str_starts_with($mime, 'image/') ? 5*1024*1024 : 20*1024*1024;
        if ($size > $limit) {
            Storage::disk($disk)->delete($path);
            throw ValidationException::withMessages(['path'=> str_starts_with($mime,'image/') ? 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد.' : 'حجم ویدیو نباید بیشتر از ۲۰ مگابایت باشد.']);
        }
        return ['disk'=>$disk,'filename'=>basename($path),'size'=>$size,'mime_type'=>$mime];
    }
    protected function afterCreate(): void
    {
        if (str_starts_with((string) $this->record->mime_type, 'image/')) {
            \App\Jobs\GenerateImageVariants::dispatch($this->record->id);
        }
        \App\Http\Middleware\GuestPageCache::invalidate();
        \Filament\Notifications\Notification::make()->success()
            ->title('رسانه آپلود شد')->body('لینک مستقیم: '.$this->record->url)->send();
    }
    protected function getRedirectUrl(): string { return static::getResource()::getUrl('edit', ['record' => $this->record]); }
}
