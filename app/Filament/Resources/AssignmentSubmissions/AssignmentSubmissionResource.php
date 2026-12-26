<?php
namespace App\Filament\Resources\AssignmentSubmissions;
use App\Filament\Resources\AssignmentSubmissions\Pages;
use App\Models\AssignmentSubmission;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v7 panel resource (module-gated: learning_paths). */
class AssignmentSubmissionResource extends Resource
{
    protected static ?string $model = AssignmentSubmission::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'پاسخ تکلیف‌ها';
    protected static ?string $modelLabel = 'پاسخ تکلیف';
    protected static ?string $pluralModelLabel = 'پاسخ‌های تکلیف';
    protected static ?string $slug = 'assignment-submissions';
    protected static ?int $navigationSort = 77;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\Modules::enabled('learning_paths'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('assignment.title')->label('تکلیف')->disabled(),
        Forms\Components\TextInput::make('user.name')->label('دانشجو')->disabled(),
        Forms\Components\Textarea::make('body')->label('متن پاسخ')->rows(4)->columnSpanFull(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(AssignmentSubmission::STATUSES)->required(),
        Forms\Components\TextInput::make('score')->label('نمره')->numeric()->integer()->nullable(),
        Forms\Components\Textarea::make('feedback')->label('بازخورد')->rows(4)->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('assignment.title')->label('تکلیف')->placeholder('—'),
        Tables\Columns\TextColumn::make('user.name')->label('دانشجو')->placeholder('—'),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge(),
        Tables\Columns\TextColumn::make('score')->label('نمره')->placeholder('—'),
        Tables\Columns\TextColumn::make('submitted_at')->label('ارسال')->dateTime('Y-m-d H:i')->placeholder('—'),
    ])->defaultSort('id', 'desc')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListAssignmentSubmissions::route('/'), 'create' => Pages\CreateAssignmentSubmission::route('/create'), 'edit' => Pages\EditAssignmentSubmission::route('/{record}/edit')]; }
}
