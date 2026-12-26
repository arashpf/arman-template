<?php
namespace App\Filament\Resources\ContentEntries;
use App\Filament\Resources\ContentEntries\Pages;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\Media;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class ContentEntryResource extends Resource
{
    protected static ?string $model = ContentEntry::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?string $navigationLabel = 'رکوردهای محتوای سفارشی';
    protected static ?string $modelLabel = 'رکورد محتوا';
    protected static ?string $pluralModelLabel = 'رکوردهای محتوا';
    protected static ?string $slug = 'content-entries';
    protected static ?int $navigationSort = 26;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('custom_content'); }

    /**
     * Dynamic fields from the selected content type — replaces the old raw
     * KeyValue editor. Values still land in content_entries.data[key], so
     * existing records and the front views keep working unchanged.
     */
    private static function dynamicFields(): Group
    {
        return Group::make()->columnSpanFull()->columns(2)
            ->schema(function (Get $get): array {
                $typeId = $get('content_type_id');
                if (!$typeId) return [];
                $type = ContentType::find($typeId);
                if (!$type) return [];
                $components = [];
                foreach ($type->fieldDefinitions() as $field) {
                    $name = 'data.'.$field['key'];
                    $label = $field['label'] ?? $field['key'];
                    $options = ContentType::optionsList($field);
                    $component = match ($field['type'] ?? 'text') {
                        'textarea' => Forms\Components\Textarea::make($name)->label($label)->rows(3)->columnSpanFull(),
                        'number' => Forms\Components\TextInput::make($name)->label($label)->numeric(),
                        'date' => Forms\Components\DatePicker::make($name)->label($label),
                        'boolean' => Forms\Components\Toggle::make($name)->label($label),
                        'url' => Forms\Components\TextInput::make($name)->label($label)->url()->maxLength(500),
                        'select' => Forms\Components\Select::make($name)->label($label)->nullable()
                            ->options($options ? array_combine($options, $options) : []),
                        'image', 'file' => Forms\Components\Select::make($name)->label($label)
                            ->searchable()->nullable()
                            ->options(fn () => Media::query()
                                ->when(($field['type'] ?? '') === 'image',
                                    fn ($q) => $q->where('mime_type', 'like', 'image/%')->where('mime_type', '!=', 'image/svg+xml'))
                                ->pluck('filename', 'id')),
                        default => Forms\Components\TextInput::make($name)->label($label)->maxLength(500),
                    };
                    if (!empty($field['required'])) $component->required();
                    $components[] = $component;
                }
                return $components;
            });
    }

    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('content_type_id')->label('نوع محتوا')->required()->live()
            ->options(fn () => ContentType::where('is_active', true)->pluck('name', 'id')),
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)
            ->rules(['nullable', 'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u']),
        Forms\Components\Select::make('cover_media_id')->label('تصویر کاور')->searchable()->nullable()
            ->options(fn () => Media::where('mime_type', 'like', 'image/%')->where('mime_type', '!=', 'image/svg+xml')->pluck('filename', 'id')),
        Forms\Components\Textarea::make('excerpt')->label('خلاصه')->rows(2)->maxLength(500)->columnSpanFull(),
        Forms\Components\RichEditor::make('body')->label('توضیحات')->columnSpanFull(),
        Section::make('فیلدهای سفارشی')->columnSpanFull()->schema([self::dynamicFields()])
            ->description('فیلدها از تعریف نوع محتوا ساخته می‌شوند.'),
        Section::make('سئو و ترجمه انگلیسی')->columnSpanFull()->columns(2)->collapsible()->schema([
            Forms\Components\TextInput::make('meta_title')->label('عنوان سئو')->nullable()->maxLength(190),
            Forms\Components\Textarea::make('meta_description')->label('توضیحات متا')->rows(2)->maxLength(320),
            Forms\Components\TextInput::make('translations.en.title')->label('عنوان انگلیسی (EN)')->nullable()->maxLength(190),
            Forms\Components\Textarea::make('translations.en.excerpt')->label('خلاصه انگلیسی (EN)')->rows(2)->maxLength(500),
            Forms\Components\TextInput::make('translations.en.meta_title')->label('عنوان سئوی انگلیسی')->nullable()->maxLength(190),
            Forms\Components\Textarea::make('translations.en.meta_description')->label('توضیحات متای انگلیسی')->rows(2)->maxLength(320),
        ]),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_published')->label('منتشر شده')->default(false),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('type.name')->label('نوع محتوا'),
        Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
        Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر شده'),
        Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->sortable(),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d')->toggleable(),
    ])->defaultSort('sort_order')
        ->filters([
            Tables\Filters\SelectFilter::make('content_type_id')->label('نوع محتوا')
                ->options(fn () => ContentType::pluck('name', 'id')),
            Tables\Filters\TernaryFilter::make('is_published')->label('منتشر شده'),
        ])
        ->actions([Actions\EditAction::make(), Actions\ReplicateAction::make()->label('کپی'), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index' => Pages\ListContentEntries::route('/'), 'create' => Pages\CreateContentEntry::route('/create'), 'edit' => Pages\EditContentEntry::route('/{record}/edit')]; }
}
