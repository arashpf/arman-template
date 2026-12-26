<?php
namespace App\Filament\Resources\ActivityLogs;
use App\Filament\Resources\ActivityLogs\Pages;
use App\Models\ActivityLog;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';
    protected static ?string $navigationLabel = 'لاگ فعالیت'; protected static ?string $modelLabel = 'لاگ فعالیت';
    protected static ?string $pluralModelLabel = 'لاگ‌های فعالیت';
    protected static ?string $slug = 'activity-logs'; protected static ?int $navigationSort = 42;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('action')->label('عملیات')->disabled(),
        Forms\Components\TextInput::make('description')->label('توضیح')->disabled(),
        Forms\Components\TextInput::make('ip_address')->label('IP')->disabled(),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('created_at')->label('زمان')->dateTime('Y-m-d H:i')->sortable(),
        Tables\Columns\TextColumn::make('user.name')->label('کاربر')->placeholder('—'),
        Tables\Columns\TextColumn::make('action')->label('عملیات')->badge(),
        Tables\Columns\TextColumn::make('description')->label('توضیح'),
        Tables\Columns\TextColumn::make('ip_address')->label('IP'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListActivityLogs::route('/'),'edit'=>Pages\EditActivityLog::route('/{record}/edit')]; }

}
