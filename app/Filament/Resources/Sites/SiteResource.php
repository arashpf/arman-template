<?php
namespace App\Filament\Resources\Sites;
use App\Filament\Resources\Sites\Pages;
use App\Models\Site;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class SiteResource extends Resource
{
    protected static ?string $model = Site::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationLabel = 'سایت‌ها (چندسایته)'; protected static ?string $modelLabel = 'سایت‌ها (چندسایته)';
    protected static ?string $pluralModelLabel = 'سایت‌ها (چندسایته)';
    protected static ?string $slug = 'sites'; protected static ?int $navigationSort = 41;
    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('multisite'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام سایت')->required()->maxLength(120),
        Forms\Components\TextInput::make('domain')->label('دامنه')->maxLength(190)->unique(ignoreRecord:true)
            ->helperText('مثلاً shop.example.com — برای سایت اصلی خالی بماند')
            ->rules(['nullable','regex:/^[a-z0-9.-]+$/i']),
        Forms\Components\Toggle::make('is_primary')->label('سایت اصلی'),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('domain')->label('دامنه')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_primary')->boolean()->label('اصلی'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListSites::route('/'),'create'=>Pages\CreateSite::route('/create'),'edit'=>Pages\EditSite::route('/{record}/edit')]; }

}
