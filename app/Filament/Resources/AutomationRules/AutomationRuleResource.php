<?php
namespace App\Filament\Resources\AutomationRules;
use App\Filament\Resources\AutomationRules\Pages;
use App\Models\AutomationRule;
use App\Models\User;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class AutomationRuleResource extends Resource
{
    protected static ?string $model = AutomationRule::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';
    protected static ?string $navigationLabel = 'اتوماسیون‌ها';
    protected static ?string $modelLabel = 'قاعده اتوماسیون';
    protected static ?string $pluralModelLabel = 'قاعده‌های اتوماسیون';
    protected static ?string $slug = 'automation-rules';
    protected static ?int $navigationSort = 13;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام قاعده')->required()->maxLength(190)->columnSpanFull(),
        Forms\Components\Select::make('event')->label('رویداد')->options(AutomationRule::EVENTS)->required(),
        Forms\Components\Select::make('action')->label('اکشن امن')->options(AutomationRule::ACTIONS)->required()
            ->helperText('فقط همین چهار اکشن مجازند؛ کد یا درخواست دلخواه اجرا نمی‌شود.'),
        Forms\Components\Toggle::make('is_active')->label('روشن')->default(false),
        Forms\Components\TextInput::make('action_config.title')->label('عنوان وظیفه (اکشن وظیفه)')->maxLength(190)
            ->helperText('متغیرها: {{ name }} {{ phone }} {{ email }} {{ order_number }}'),
        Forms\Components\TextInput::make('action_config.due_in_days')->label('سررسید وظیفه (روز بعد)')->numeric()->integer()->minValue(0)->maxValue(90)->default(1),
        Forms\Components\Select::make('action_config.priority')->label('اولویت وظیفه')->nullable()
            ->options(['low'=>'کم','normal'=>'عادی','high'=>'زیاد','urgent'=>'فوری']),
        Forms\Components\Select::make('action_config.assigned_to')->label('مسئول وظیفه')->nullable()->searchable()
            ->options(fn () => User::whereIn('role', ['admin','editor','shop_manager'])->pluck('name','id')),
        Forms\Components\TextInput::make('action_config.subject')->label('موضوع ایمیل (اکشن ایمیل)')->maxLength(250),
        Forms\Components\Textarea::make('action_config.body')->label('متن ایمیل (اکشن ایمیل)')->rows(5)->columnSpanFull(),
        Forms\Components\TextInput::make('action_config.tag')->label('برچسب (اکشن برچسب)')->maxLength(60),
        Forms\Components\TextInput::make('conditions.min_total')->label('شرط: حداقل مبلغ سفارش/سبد (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\TextInput::make('conditions.tag')->label('شرط: لید این برچسب را داشته باشد')->maxLength(60)->nullable(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('قاعده')->searchable(),
        Tables\Columns\TextColumn::make('event')->label('رویداد')->badge()->formatStateUsing(fn ($s) => AutomationRule::EVENTS[$s] ?? $s),
        Tables\Columns\TextColumn::make('action')->label('اکشن')->formatStateUsing(fn ($s) => AutomationRule::ACTIONS[$s] ?? $s),
        Tables\Columns\ToggleColumn::make('is_active')->label('روشن'),
        Tables\Columns\TextColumn::make('run_count')->label('اجرا'),
        Tables\Columns\TextColumn::make('last_run_at')->label('آخرین اجرا')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListAutomationRules::route('/'), 'create' => Pages\CreateAutomationRule::route('/create'), 'edit' => Pages\EditAutomationRule::route('/{record}/edit')]; }
}
