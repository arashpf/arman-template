<?php
namespace App\Filament\Resources\LearningPaths;
use App\Filament\Resources\LearningPaths\Pages;
use App\Models\LearningPath;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: learning_paths). */
class LearningPathResource extends Resource
{
    protected static ?string $model = LearningPath::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';
    protected static ?string $navigationLabel = 'مسیرهای یادگیری';
    protected static ?string $modelLabel = 'مسیر یادگیری';
    protected static ?string $pluralModelLabel = 'مسیرهای یادگیری';
    protected static ?string $slug = 'learning-paths';
    protected static ?int $navigationSort = 75;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('learning_paths'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->helperText('خالی بگذارید تا خودکار ساخته شود.'),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('course_ids')->label('شناسه دوره‌ها به ترتیب (JSON)')->rows(3)->columnSpanFull()->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) && trim($state) !== '' ? json_decode($state, true) : null),
        Forms\Components\TextInput::make('level')->label('سطح')->maxLength(190),
        Forms\Components\Toggle::make('is_published')->label('منتشر'),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('مسیر')->searchable(),
        Tables\Columns\TextColumn::make('level')->label('سطح')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListLearningPaths::route('/'), 'create' => Pages\CreateLearningPath::route('/create'), 'edit' => Pages\EditLearningPath::route('/{record}/edit')]; }
}
