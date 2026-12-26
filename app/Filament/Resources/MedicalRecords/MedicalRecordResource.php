<?php
namespace App\Filament\Resources\MedicalRecords;
use App\Filament\Resources\MedicalRecords\Pages;
use App\Models\MedicalRecord;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: clinic). */
class MedicalRecordResource extends Resource
{
    protected static ?string $model = MedicalRecord::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'پرونده‌های بیمار';
    protected static ?string $modelLabel = 'پرونده';
    protected static ?string $pluralModelLabel = 'پرونده‌ها';
    protected static ?string $slug = 'medical-records';
    protected static ?int $navigationSort = 74;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('clinic'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('doctor_id')->label('پزشک')->relationship('doctor','name')->searchable()->nullable(),
        Forms\Components\Select::make('user_id')->label('کاربر')->relationship('user','name')->searchable()->nullable(),
        Forms\Components\TextInput::make('patient_name')->label('نام بیمار')->required()->maxLength(190),
        Forms\Components\TextInput::make('patient_phone')->label('تلفن بیمار')->maxLength(190),
        Forms\Components\TextInput::make('title')->label('عنوان')->maxLength(190),
        Forms\Components\Textarea::make('diagnosis')->label('تشخیص')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('prescription')->label('نسخه')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('notes')->label('یادداشت')->rows(4)->columnSpanFull(),
        Forms\Components\DateTimePicker::make('visited_at')->label('زمان مراجعه')->nullable(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('patient_name')->label('بیمار')->searchable(),
        Tables\Columns\TextColumn::make('doctor.name')->label('پزشک')->placeholder('—'),
        Tables\Columns\TextColumn::make('title')->label('عنوان')->placeholder('—'),
        Tables\Columns\TextColumn::make('visited_at')->label('مراجعه')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListMedicalRecords::route('/'), 'create' => Pages\CreateMedicalRecord::route('/create'), 'edit' => Pages\EditMedicalRecord::route('/{record}/edit')]; }
}
