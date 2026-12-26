<?php
namespace App\Filament\Resources\Doctors;
use App\Filament\Resources\Doctors\Pages;
use App\Models\Doctor;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: clinic). */
class DoctorResource extends Resource
{
    protected static ?string $model = Doctor::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';
    protected static ?string $navigationLabel = 'پزشکان';
    protected static ?string $modelLabel = 'پزشک';
    protected static ?string $pluralModelLabel = 'پزشکان';
    protected static ?string $slug = 'doctors';
    protected static ?int $navigationSort = 72;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('clinic'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام پزشک')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->helperText('خالی بگذارید تا خودکار ساخته شود.'),
        Forms\Components\TextInput::make('specialty')->label('تخصص')->maxLength(190),
        Forms\Components\TextInput::make('visit_fee')->label('هزینه ویزیت (تومان)')->numeric()->integer()->minValue(0)->nullable(),
        Forms\Components\Textarea::make('bio')->label('درباره')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('schedule')->label('برنامه کاری (JSON)')->rows(3)->columnSpanFull()->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_UNESCAPED_UNICODE) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) && trim($state) !== '' ? json_decode($state, true) : null),
        Forms\Components\Toggle::make('is_active')->label('فعال'),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('پزشک')->searchable(),
        Tables\Columns\TextColumn::make('specialty')->label('تخصص')->placeholder('—'),
        Tables\Columns\TextColumn::make('visit_fee')->label('ویزیت')->numeric(),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListDoctors::route('/'), 'create' => Pages\CreateDoctor::route('/create'), 'edit' => Pages\EditDoctor::route('/{record}/edit')]; }
}
