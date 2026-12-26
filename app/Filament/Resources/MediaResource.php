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
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['محتوا', 'رسانه‌ها', 9, false];
    protected static ?string $model = Media::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationLabel = 'رسانه‌ها';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا و سئو';
    protected static ?string $modelLabel = 'رسانه';
    protected static ?string $pluralModelLabel = 'رسانه‌ها';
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
                ->readOnly()->dehydrated(false)->extraInputAttributes(['dir'=>'ltr','onclick'=>"this.select();window.armanCopy&&armanCopy(this.value,null)"])->visible(fn ($record) => $record !== null)
                ->formatStateUsing(fn ($record) => $record?->url)
                ->helperText('روی لینک کلیک کنید تا کپی شود؛ در HTML/CSS استفاده کنید.'),
            Forms\Components\Select::make('folder_id')->label('پوشه')->nullable()->searchable()
                ->options(fn () => \App\Models\MediaFolder::pluck('name','id')),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid(['default' => 1, 'sm' => 2, 'lg' => 3, 'xl' => 4])
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    // ImageColumn treats a relative "/storage/..." value as a
                    // disk path and drops the preview; give it the real path
                    // on its disk so Filament builds a loadable URL.
                    Tables\Columns\ImageColumn::make('preview')->label('')
                        ->disk(fn (Media $r) => $r->disk ?: 'public')
                        ->imageHeight(190)->imageWidth('100%')
                        ->extraImgAttributes(['style' => 'display:block;width:100%;max-width:100%;height:190px;object-fit:cover;border-radius:16px;background:linear-gradient(135deg,rgba(99,102,241,.18),rgba(249,115,22,.18))'])
                        ->getStateUsing(fn (Media $r) => $r->isImage() ? $r->path : null),
                    Tables\Columns\TextColumn::make('filename')->label('')->searchable()->weight('bold')->limit(30)
                        ->extraAttributes(['dir' => 'ltr', 'style' => 'display:block;text-align:left;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis']),
                    Tables\Columns\TextColumn::make('title')->label('')->searchable()->placeholder('بدون عنوان')->color('gray')->limit(40)
                        ->extraAttributes(['style' => 'font-size:12px']),
                    // fix37: ViewColumn, not TextColumn->html() — Filament
                    // sanitizes html columns and stripped the button/input,
                    // so no copy button appeared in the card at all.
                    Tables\Columns\ViewColumn::make('copy_link')->label('')
                        ->view('filament.tables.media-copy'),
                    Tables\Columns\TextColumn::make('meta')->label('')->color('gray')
                        ->getStateUsing(fn (Media $r) => number_format(((int) $r->size) / 1024, 1).' KB · '.$r->created_at?->format('Y-m-d'))
                        ->extraAttributes(['style' => 'font-size:12px']),
                ])->space(2)->extraAttributes(['style' => 'min-width:0;max-width:100%;overflow:hidden;padding:6px']),
            ])->filters([
                Tables\Filters\SelectFilter::make('folder_id')->label('پوشه')
                    ->options(fn () => \App\Models\MediaFolder::pluck('name','id')),
                Tables\Filters\SelectFilter::make('mime_type')->label('نوع')
                    ->options(['image/jpeg'=>'JPG','image/png'=>'PNG','image/webp'=>'WebP','image/gif'=>'GIF','video/mp4'=>'MP4','video/webm'=>'WebM']),
            ])->actions([
                Actions\EditAction::make()->label('ویرایش')->size('sm'),
                Actions\DeleteAction::make()->label('حذف')->size('sm')->before(fn (Media $r) => Storage::disk($r->disk)->delete($r->path)),
            ])->defaultSort('created_at', 'desc');
    }
    public static function getPages(): array { return ['index'=>Pages\ListMedia::route('/'),'create'=>Pages\CreateMedia::route('/create'),'edit'=>Pages\EditMedia::route('/{record}/edit')]; }
}
