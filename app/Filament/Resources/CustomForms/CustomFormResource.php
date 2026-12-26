<?php
namespace App\Filament\Resources\CustomForms;
use App\Filament\Resources\CustomForms\Pages;
use App\Models\CustomForm;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class CustomFormResource extends Resource
{
    protected static ?string $model = CustomForm::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'فرم‌ساز'; protected static ?string $modelLabel = 'فرم‌ساز';
    protected static ?string $pluralModelLabel = 'فرم‌ها';
    protected static ?string $slug = 'custom-forms'; protected static ?int $navigationSort = 30;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('forms'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('عنوان فرم')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->unique(ignoreRecord:true)
            ->helperText('نشانی فرم: /forms/نامک'),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(2)->columnSpanFull(),
        Forms\Components\Repeater::make('fields')->label('فیلدهای فرم')->columnSpanFull()->schema([
            Forms\Components\TextInput::make('name')->label('نام فنی (انگلیسی)')->required()
                ->rules(['regex:/^[a-z][a-z0-9_]*$/'])->helperText('مثلاً full_name'),
            Forms\Components\TextInput::make('label')->label('برچسب')->required(),
            Forms\Components\Select::make('type')->label('نوع')->options([
                'text'=>'متن','email'=>'ایمیل','tel'=>'تلفن','number'=>'عدد',
                'textarea'=>'متن بلند','select'=>'انتخابی','checkbox'=>'تیک',
            ])->default('text')->required(),
            Forms\Components\TextInput::make('options')->label('گزینه‌ها (با ویرگول)')->helperText('فقط برای نوع انتخابی'),
            Forms\Components\Toggle::make('required')->label('الزامی'),
        ])->columns(2)->defaultItems(1),
        Forms\Components\TextInput::make('success_message')->label('پیام موفقیت')->maxLength(255),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
        Tables\Columns\TextColumn::make('slug')->label('نامک'),
        Tables\Columns\TextColumn::make('submissions_count')->label('ارسال‌ها')->counts('submissions'),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListCustomForms::route('/'),'create'=>Pages\CreateCustomForm::route('/create'),'edit'=>Pages\EditCustomForm::route('/{record}/edit')]; }

}
