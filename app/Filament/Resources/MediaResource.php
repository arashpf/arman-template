<?php
namespace App\Filament\Resources;
use App\Filament\Resources\MediaResource\Pages;
use App\Models\Media;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
class MediaResource extends Resource
{
    protected static ?string $model = Media::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationLabel = 'رسانه‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا';
    protected static ?string $modelLabel = 'رسانه';
    protected static ?int $navigationSort = 5;
    /** Explicit whitelist. SVG is intentionally not allowed (stored XSS risk). */
    public const ALLOWED_MIME_TYPES = ['image/jpeg','image/png','image/webp','image/gif','video/mp4','video/webm'];
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\FileUpload::make('path')->label('فایل')->disk('public')
                ->directory('media/'.date('Y/m'))->acceptedFileTypes(self::ALLOWED_MIME_TYPES)
                ->maxSize(20480)->required()
                ->helperText('تصویر حداکثر ۵ مگابایت و ویدیو حداکثر ۲۰ مگابایت. SVG مجاز نیست.'),
            Forms\Components\TextInput::make('alt')->label('متن جایگزین (alt)')->maxLength(190),
            Forms\Components\TextInput::make('title')->label('عنوان')->maxLength(190),
            Forms\Components\Textarea::make('caption')->label('توضیح تصویر')->rows(2)->maxLength(500),
            Forms\Components\TextInput::make('direct_url')->label('لینک مستقیم فایل (برای استفاده در کد)')
                ->readOnly()->dehydrated(false)->extraInputAttributes(['onclick'=>'this.select();navigator.clipboard&&navigator.clipboard.writeText(this.value)'])->visible(fn ($record) => $record !== null)
                ->formatStateUsing(fn ($record) => $record?->url)
                ->helperText('روی لینک کلیک کنید تا کپی شود؛ در HTML/CSS استفاده کنید.'),
            Forms\Components\Select::make('folder_id')->label('پوشه')->nullable()->searchable()
                ->options(fn () => \App\Models\MediaFolder::pluck('name','id')),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\ImageColumn::make('preview')->label('پیش‌نمایش')->height(50)
                ->getStateUsing(fn (Media $r) => $r->isImage() ? $r->url : null),
            Tables\Columns\TextColumn::make('filename')->label('نام فایل')->searchable(),
            Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable()->placeholder('—'),
            Tables\Columns\TextColumn::make('folder.name')->label('پوشه')->placeholder('—'),
            Tables\Columns\TextColumn::make('mime_type')->label('نوع'),
            Tables\Columns\TextColumn::make('size')->label('حجم')->formatStateUsing(fn ($s) => number_format(((int)$s)/1024, 1).' KB'),
            Tables\Columns\TextColumn::make('direct_url')->label('لینک مستقیم')->copyable()
                ->getStateUsing(fn (Media $r) => $r->url)->limit(40),
            Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d'),
        ])->filters([
            Tables\Filters\SelectFilter::make('folder_id')->label('پوشه')
                ->options(fn () => \App\Models\MediaFolder::pluck('name','id')),
            Tables\Filters\SelectFilter::make('mime_type')->label('نوع')
                ->options(['image/jpeg'=>'JPG','image/png'=>'PNG','image/webp'=>'WebP','image/gif'=>'GIF','video/mp4'=>'MP4','video/webm'=>'WebM']),
        ])->actions([
            Actions\Action::make('copy_url')->label('کپی URL')->icon('heroicon-o-clipboard')
                ->action(fn (Media $r) => \Filament\Notifications\Notification::make()->title('لینک: '.$r->url)->success()->send()),
            Actions\EditAction::make(),
            Actions\DeleteAction::make()->before(fn (Media $r) => Storage::disk($r->disk)->delete($r->path)),
        ]);
    }
    public static function getPages(): array { return ['index'=>Pages\ListMedia::route('/'),'create'=>Pages\CreateMedia::route('/create'),'edit'=>Pages\EditMedia::route('/{record}/edit')]; }
}
