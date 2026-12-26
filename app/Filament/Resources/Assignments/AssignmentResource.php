<?php
namespace App\Filament\Resources\Assignments;
use App\Filament\Resources\Assignments\Pages;
use App\Models\Assignment;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: learning_paths). */
class AssignmentResource extends Resource
{
    protected static ?string $model = Assignment::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';
    protected static ?string $navigationLabel = 'تکلیف‌ها';
    protected static ?string $modelLabel = 'تکلیف';
    protected static ?string $pluralModelLabel = 'تکلیف‌ها';
    protected static ?string $slug = 'assignments';
    protected static ?int $navigationSort = 76;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('learning_paths'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('course_id')->label('دوره')->relationship('course','title')->searchable()->nullable(),
        Forms\Components\Select::make('learning_path_id')->label('مسیر')->relationship('learningPath','title')->searchable()->nullable(),
        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(190),
        Forms\Components\Textarea::make('description')->label('شرح تکلیف')->rows(4)->columnSpanFull(),
        Forms\Components\DateTimePicker::make('due_at')->label('مهلت')->nullable(),
        Forms\Components\TextInput::make('max_score')->label('نمره کامل')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_published')->label('منتشر'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('تکلیف')->searchable(),
        Tables\Columns\TextColumn::make('course.title')->label('دوره')->placeholder('—'),
        Tables\Columns\TextColumn::make('due_at')->label('مهلت')->dateTime('Y-m-d H:i')->placeholder('—'),
        Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListAssignments::route('/'), 'create' => Pages\CreateAssignment::route('/create'), 'edit' => Pages\EditAssignment::route('/{record}/edit')]; }
}
