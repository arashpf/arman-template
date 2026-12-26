<?php
namespace App\Filament\Resources\ClinicAppointments;
use App\Filament\Resources\ClinicAppointments\Pages;
use App\Models\ClinicAppointment;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: clinic). */
class ClinicAppointmentResource extends Resource
{
    protected static ?string $model = ClinicAppointment::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'نوبت‌های کلینیک';
    protected static ?string $modelLabel = 'نوبت';
    protected static ?string $pluralModelLabel = 'نوبت‌ها';
    protected static ?string $slug = 'clinic-appointments';
    protected static ?int $navigationSort = 73;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('clinic'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('doctor_id')->label('پزشک')->relationship('doctor','name')->searchable()->required(),
        Forms\Components\TextInput::make('patient_name')->label('نام بیمار')->required()->maxLength(190),
        Forms\Components\TextInput::make('patient_phone')->label('تلفن بیمار')->required()->maxLength(190),
        Forms\Components\TextInput::make('patient_email')->label('ایمیل بیمار')->maxLength(190),
        Forms\Components\DateTimePicker::make('starts_at')->label('شروع')->nullable(),
        Forms\Components\DateTimePicker::make('ends_at')->label('پایان')->nullable(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(ClinicAppointment::STATUSES)->required(),
        Forms\Components\TextInput::make('reason')->label('دلیل مراجعه')->maxLength(190),
        Forms\Components\Textarea::make('note')->label('یادداشت داخلی')->rows(4)->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('doctor.name')->label('پزشک')->placeholder('—'),
        Tables\Columns\TextColumn::make('patient_name')->label('بیمار')->searchable(),
        Tables\Columns\TextColumn::make('patient_phone')->label('تلفن')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('starts_at')->label('زمان')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListClinicAppointments::route('/'), 'create' => Pages\CreateClinicAppointment::route('/create'), 'edit' => Pages\EditClinicAppointment::route('/{record}/edit')]; }
}
