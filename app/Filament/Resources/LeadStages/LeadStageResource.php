<?php
namespace App\Filament\Resources\LeadStages;
use App\Filament\Resources\LeadStages\Pages;
use App\Models\LeadStage;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class LeadStageResource extends Resource
{
    protected static ?string $model = LeadStage::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-view-columns';
    protected static ?string $navigationLabel = 'مراحل خط لوله فروش';
    protected static ?string $modelLabel = 'مرحله فروش';
    protected static ?string $pluralModelLabel = 'مرحله‌های فروش';
    protected static ?string $slug = 'lead-stages';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder { return parent::getEloquentQuery()->orderBy('sort_order'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام مرحله')->required()->maxLength(120),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(120)->helperText('خالی بگذارید تا از نام ساخته شود.'),
        Forms\Components\Select::make('color')->label('رنگ')->nullable()->options(['primary'=>'اصلی','info'=>'آبی','success'=>'سبز','warning'=>'زرد','danger'=>'قرمز','gray'=>'خاکستری']),
        Forms\Components\Select::make('kind')->label('نوع')->options(LeadStage::KINDS)->default('open')->required(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_default')->label('مرحله پیش‌فرض لید جدید'),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('مرحله')->searchable(),
        Tables\Columns\TextColumn::make('kind')->label('نوع')->badge()->formatStateUsing(fn ($s) => LeadStage::KINDS[$s] ?? $s),
        Tables\Columns\TextColumn::make('leads_count')->label('تعداد لید')->counts('leads'),
        Tables\Columns\IconColumn::make('is_default')->boolean()->label('پیش‌فرض'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
        Tables\Columns\TextColumn::make('sort_order')->label('ترتیب'),
    ])->defaultSort('sort_order')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListLeadStages::route('/'), 'create' => Pages\CreateLeadStage::route('/create'), 'edit' => Pages\EditLeadStage::route('/{record}/edit')]; }
}
