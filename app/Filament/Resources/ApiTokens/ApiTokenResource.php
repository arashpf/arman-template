<?php
namespace App\Filament\Resources\ApiTokens;
use App\Filament\Resources\ApiTokens\Pages;
use App\Models\ApiToken;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class ApiTokenResource extends Resource
{
    protected static ?string $model = ApiToken::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationLabel = 'توکن‌های API'; protected static ?string $modelLabel = 'توکن‌های API';
    protected static ?string $pluralModelLabel = 'توکن‌های API';
    protected static ?string $slug = 'api-tokens'; protected static ?int $navigationSort = 43;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('api'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->disabled(),
        Forms\Components\TextInput::make('user.name')->label('کاربر')->disabled(),
        Forms\Components\DateTimePicker::make('last_used_at')->label('آخرین استفاده')->disabled(),
        Forms\Components\DateTimePicker::make('expires_at')->label('انقضا')->nullable(),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('user.name')->label('کاربر'),
        Tables\Columns\TextColumn::make('last_used_at')->label('آخرین استفاده')->dateTime('Y-m-d H:i')->placeholder('—'),
        Tables\Columns\TextColumn::make('created_at')->label('ساخته‌شده')->dateTime('Y-m-d'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListApiTokens::route('/'),'edit'=>Pages\EditApiToken::route('/{record}/edit')]; }

}
