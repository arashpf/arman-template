<?php
namespace App\Filament\Resources\MediaFolders;
use App\Filament\Resources\MediaFolders\Pages;
use App\Models\MediaFolder;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class MediaFolderResource extends Resource
{
    protected static ?string $model = MediaFolder::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-folder';
    protected static ?string $navigationLabel = 'پوشه‌های رسانه'; protected static ?string $modelLabel = 'پوشه‌های رسانه';
    protected static ?string $pluralModelLabel = 'پوشه‌های رسانه';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    protected static ?string $slug = 'media-folders'; protected static ?int $navigationSort = 6;
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام پوشه')->required()->maxLength(120),
        Forms\Components\Select::make('parent_id')->label('پوشه والد')->nullable()->searchable()
            ->options(fn () => \App\Models\MediaFolder::pluck('name','id')),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->default(0),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('parent.name')->label('والد')->placeholder('—'),
        Tables\Columns\TextColumn::make('media_count')->label('رسانه‌ها')->counts('media'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListMediaFolders::route('/'),'create'=>Pages\CreateMediaFolder::route('/create'),'edit'=>Pages\EditMediaFolder::route('/{record}/edit')]; }

}
