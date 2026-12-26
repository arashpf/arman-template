<?php
namespace App\Filament\Resources\AutomationLogs;
use App\Filament\Resources\AutomationLogs\Pages;
use App\Models\AutomationLog;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class AutomationLogResource extends Resource
{
    protected static ?string $model = AutomationLog::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';
    protected static ?string $navigationLabel = 'لاگ اتوماسیون‌ها';
    protected static ?string $modelLabel = 'لاگ اتوماسیون';
    protected static ?string $pluralModelLabel = 'لاگ‌های اتوماسیون';
    protected static ?string $slug = 'automation-logs';
    protected static ?int $navigationSort = 14;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canCreate(): bool { return false; }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('event')->label('رویداد')->disabled(),
        Forms\Components\TextInput::make('action')->label('اکشن')->disabled(),
        Forms\Components\TextInput::make('status')->label('وضعیت')->disabled(),
        Forms\Components\Textarea::make('message')->label('پیام')->rows(3)->disabled()->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('created_at')->label('زمان')->dateTime('Y-m-d H:i:s')->sortable(),
        Tables\Columns\TextColumn::make('rule.name')->label('قاعده')->placeholder('—'),
        Tables\Columns\TextColumn::make('event')->label('رویداد')->badge(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => ['success'=>'موفق','failed'=>'ناموفق','skipped'=>'رد شد'][$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'success' => 'success', 'failed' => 'danger', default => 'gray' }),
        Tables\Columns\TextColumn::make('message')->label('پیام')->limit(80),
    ])->defaultSort('created_at','desc')
        ->filters([Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(['success'=>'موفق','failed'=>'ناموفق','skipped'=>'رد شد'])])
        ->actions([Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListAutomationLogs::route('/'), 'create' => Pages\CreateAutomationLog::route('/create'), 'edit' => Pages\EditAutomationLog::route('/{record}/edit')]; }
}
