<?php
namespace App\Filament\Resources\WordPressImportRecords;

use App\Filament\Resources\WordPressImportRecords\Pages;
use App\Models\WordPressImportRecord;
use Filament\Actions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/** WordPress import audit/dedupe records + link to the import form. */
class WordPressImportRecordResource extends Resource
{
    protected static ?string $model = WordPressImportRecord::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static ?string $navigationLabel = 'واردکننده وردپرس';
    protected static ?string $modelLabel = 'رکورد وارد وردپرس';
    protected static ?string $pluralModelLabel = 'رکوردهای واردشده از وردپرس';
    protected static ?string $slug = 'wordpress-import-records';
    protected static ?int $navigationSort = 60;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';

    public static function canAccess(): bool
    {
        $user = Auth::user();
        return $user && method_exists($user, 'hasRole') && $user->hasRole('admin');
    }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('source_type')->label('نوع مبدأ')->badge(),
                Tables\Columns\TextColumn::make('source_wp_id')->label('شناسه وردپرس')->searchable(),
                Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable()->limit(60),
                Tables\Columns\TextColumn::make('local_type')->label('نوع مقصد')->placeholder('—'),
                Tables\Columns\TextColumn::make('local_id')->label('شناسه مقصد')->placeholder('—'),
                Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
                    ->color(fn ($s) => $s === 'imported' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('updated_at')->label('آخرین وارد')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('source_type')->label('نوع مبدأ')
                    ->options(['post' => 'مقاله', 'page' => 'برگه', 'category' => 'دسته', 'attachment' => 'رسانه']),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                Actions\Action::make('import')->label('وارد کردن فایل وردپرس')->icon('heroicon-o-arrow-up-tray')
                    ->url(fn () => Route::has('admin.wordpress-import.create')
                        ? route('admin.wordpress-import.create') : url('/admin/wordpress-import'))
                    ->openUrlInNewTab(),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListWordPressImportRecords::route('/')];
    }
}
