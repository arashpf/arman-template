<?php
namespace App\Filament\Resources\CalendarBookings;
use App\Filament\Resources\CalendarBookings\Pages;
use App\Models\CalendarBooking;
use App\Models\BookingService;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class CalendarBookingResource extends Resource
{
    protected static ?string $model = CalendarBooking::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'رزروهای تقویمی';
    protected static ?string $modelLabel = 'رزرو';
    protected static ?string $pluralModelLabel = 'رزروها';
    protected static ?string $slug = 'calendar-bookings';
    protected static ?int $navigationSort = 37;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('calendar_booking'); }
    public static function getNavigationBadge(): ?string
    {
        try { $n = CalendarBooking::where('status','pending')->count(); } catch (\Throwable) { return null; }
        return $n ? (string) $n : null;
    }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('booking_service_id')->label('خدمت')->required()->searchable()
            ->options(fn () => BookingService::pluck('title','id')),
        Forms\Components\TextInput::make('name')->label('نام مشتری')->required()->maxLength(120),
        Forms\Components\TextInput::make('phone')->label('تلفن')->required()->maxLength(40),
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->maxLength(190)->nullable(),
        Forms\Components\DatePicker::make('date')->label('تاریخ')->required(),
        Forms\Components\TextInput::make('start_time')->label('شروع (HH:MM)')->required()->maxLength(5),
        Forms\Components\TextInput::make('end_time')->label('پایان (HH:MM)')->required()->maxLength(5),
        Forms\Components\Select::make('status')->label('وضعیت')->options(CalendarBooking::STATUSES)->default('pending')->required(),
        Forms\Components\Textarea::make('note')->label('توضیح مشتری')->rows(2)->columnSpanFull(),
        Forms\Components\Textarea::make('admin_note')->label('یادداشت داخلی')->rows(2)->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('مشتری')->searchable(),
        Tables\Columns\TextColumn::make('phone')->label('تلفن')->searchable(),
        Tables\Columns\TextColumn::make('service.title')->label('خدمت'),
        Tables\Columns\TextColumn::make('date')->label('تاریخ')->date('Y-m-d')->sortable(),
        Tables\Columns\TextColumn::make('start_time')->label('ساعت'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => CalendarBooking::STATUSES[$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'confirmed' => 'success', 'pending' => 'warning', 'cancelled','no_show' => 'danger', default => 'gray' }),
    ])->defaultSort('date')
        ->filters([Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(CalendarBooking::STATUSES)])
        ->actions([
            Actions\Action::make('confirm')->label('تأیید')->icon('heroicon-o-check')
                ->visible(fn (CalendarBooking $r) => $r->status === 'pending')
                ->action(fn (CalendarBooking $r) => $r->update(['status' => 'confirmed'])),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListCalendarBookings::route('/'), 'create' => Pages\CreateCalendarBooking::route('/create'), 'edit' => Pages\EditCalendarBooking::route('/{record}/edit')]; }
}
