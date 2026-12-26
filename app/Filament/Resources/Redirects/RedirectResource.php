<?php
namespace App\Filament\Resources\Redirects;
use App\Filament\Resources\Redirects\Pages;
use App\Models\Redirect;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-uturn-right';
    protected static ?string $navigationLabel = 'ریدایرکت‌ها'; protected static ?string $modelLabel = 'ریدایرکت‌ها';
    protected static ?string $pluralModelLabel = 'ریدایرکت‌ها';
    protected static ?string $slug = 'redirects'; protected static ?int $navigationSort = 40;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('source')->label('مسیر مبدأ')->required()->maxLength(500)
            ->unique(ignoreRecord:true)->helperText('مثلاً /old-page')
            ->rules(['regex:#^/[^\s]*$#']),
        Forms\Components\TextInput::make('destination')->label('مقصد')->required()->maxLength(500)
            ->helperText('مسیر داخلی (/new-page) یا نشانی کامل'),
        Forms\Components\Select::make('status_code')->label('کد وضعیت')->options([301=>'301 دائمی',302=>'302 موقت',307=>'307',308=>'308'])->default(301)->required(),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('source')->label('مبدأ')->searchable(),
        Tables\Columns\TextColumn::make('destination')->label('مقصد'),
        Tables\Columns\TextColumn::make('status_code')->label('کد'),
        Tables\Columns\TextColumn::make('hits')->label('بازدید'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListRedirects::route('/'),'create'=>Pages\CreateRedirect::route('/create'),'edit'=>Pages\EditRedirect::route('/{record}/edit')]; }

}
