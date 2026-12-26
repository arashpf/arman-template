<?php
namespace App\Filament\Resources\ConsultationRequests;
use App\Filament\Resources\ConsultationRequests\Pages;
use App\Models\ConsultationRequest;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class ConsultationRequestResource extends Resource
{
    protected static ?string $model = ConsultationRequest::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'درخواست‌های مشاوره';
    protected static ?string $modelLabel = 'درخواست مشاوره';
    protected static ?string $pluralModelLabel = 'درخواست‌های مشاوره';
    protected static ?string $slug = 'consultation-requests';
    protected static ?int $navigationSort = 38;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('consultation'); }
    public static function getNavigationBadge(): ?string
    {
        try { $n = ConsultationRequest::where('status','new')->count(); } catch (\Throwable) { return null; }
        return $n ? (string) $n : null;
    }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
        Forms\Components\TextInput::make('phone')->label('تلفن')->required()->maxLength(40),
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->maxLength(190)->nullable(),
        Forms\Components\TextInput::make('topic')->label('موضوع')->maxLength(190)->nullable(),
        Forms\Components\TextInput::make('preferred_time')->label('زمان مناسب تماس')->maxLength(120)->nullable(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(ConsultationRequest::STATUSES)->default('new')->required(),
        Forms\Components\Textarea::make('message')->label('پیام')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('admin_note')->label('یادداشت داخلی')->rows(2)->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('phone')->label('تلفن')->searchable(),
        Tables\Columns\TextColumn::make('topic')->label('موضوع')->limit(40)->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => ConsultationRequest::STATUSES[$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'new' => 'warning', 'done' => 'success', 'cancelled' => 'danger', default => 'info' }),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable(),
    ])->defaultSort('created_at','desc')
        ->filters([Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(ConsultationRequest::STATUSES)])
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListConsultationRequests::route('/'), 'create' => Pages\CreateConsultationRequest::route('/create'), 'edit' => Pages\EditConsultationRequest::route('/{record}/edit')]; }
}
