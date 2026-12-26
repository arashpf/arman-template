<?php
namespace App\Filament\Resources\FormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages;
use App\Models\FormSubmission;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class FormSubmissionResource extends Resource
{
    protected static ?string $model = FormSubmission::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox';
    protected static ?string $navigationLabel = 'ارسال‌های فرم'; protected static ?string $modelLabel = 'ارسال‌های فرم';
    protected static ?string $pluralModelLabel = 'ارسال‌های فرم';
    protected static ?string $slug = 'form-submissions'; protected static ?int $navigationSort = 31;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('forms'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('form.title')->label('فرم')->disabled(),
        Forms\Components\Textarea::make('data')->label('داده‌ها')->disabled()->rows(8)->columnSpanFull()
            ->formatStateUsing(fn ($s) => is_array($s) ? collect($s)->map(fn ($v,$k) => "$k: $v")->implode("\n") : $s),
        Forms\Components\Toggle::make('is_read')->label('خوانده شده'),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\IconColumn::make('is_read')->boolean()->label('خوانده شده'),
        Tables\Columns\TextColumn::make('form.title')->label('فرم'),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable(),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListFormSubmissions::route('/'),'edit'=>Pages\EditFormSubmission::route('/{record}/edit')]; }

}
