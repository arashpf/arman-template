<?php
namespace App\Filament\Resources\BookingRequests;
use App\Filament\Resources\BookingRequests\Pages;
use App\Models\BookingRequest;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class BookingRequestResource extends Resource
{
    protected static ?string $model = BookingRequest::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'درخواست‌های نوبت / رزرو';
    protected static ?string $modelLabel = 'درخواست نوبت';
    protected static ?string $pluralModelLabel = 'درخواست‌های نوبت';
    protected static ?string $slug = 'booking-requests';
    protected static ?int $navigationSort = 16;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('booking'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
        Forms\Components\TextInput::make('phone')->label('تلفن')->required()->maxLength(30),
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->maxLength(190),
        Forms\Components\TextInput::make('service')->label('خدمت / موضوع')->maxLength(160),
        Forms\Components\DatePicker::make('preferred_date')->label('تاریخ ترجیحی')->nullable(),
        Forms\Components\TextInput::make('preferred_time')->label('ساعت ترجیحی')->maxLength(30),
        Forms\Components\TextInput::make('guests')->label('تعداد نفرات')->numeric()->integer()->minValue(1)->nullable(),
        Forms\Components\Textarea::make('message')->label('پیام')->rows(3)->columnSpanFull(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(BookingRequest::STATUSES)->required(),
        Forms\Components\Textarea::make('admin_note')->label('یادداشت داخلی')->rows(2)->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('phone')->label('تلفن'),
        Tables\Columns\TextColumn::make('service')->label('خدمت')->placeholder('—'),
        Tables\Columns\TextColumn::make('preferred_date')->label('تاریخ')->date('Y-m-d')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => BookingRequest::STATUSES[$s] ?? $s),
        Tables\Columns\TextColumn::make('created_at')->label('ثبت')->dateTime('Y-m-d H:i')->sortable(),
    ])->defaultSort('created_at','desc')->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListBookingRequests::route('/'),'edit'=>Pages\EditBookingRequest::route('/{record}/edit')]; }
    public static function getNavigationBadge(): ?string { $n = BookingRequest::where('status','new')->count(); return $n ? (string) $n : null; }
}
