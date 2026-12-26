<?php
namespace App\Filament\Resources\ContactMessages;
use App\Filament\Resources\ContactMessages\Pages;
use App\Models\ContactMessage;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class ContactMessageResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['پشتیبانی', 'درخواست‌های پشتیبانی', 1];
    protected static ?string $model = ContactMessage::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';
    protected static ?string $navigationLabel = 'پیام‌های تماس'; protected static ?string $modelLabel = 'پیام تماس';
    protected static ?string $pluralModelLabel = 'پیام‌های تماس';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا و سئو';
    protected static ?string $slug = 'contact-messages'; protected static ?int $navigationSort = 8;
    public static function getNavigationBadge(): ?string { $n=ContactMessage::where('is_read',false)->count(); return $n? (string)$n : null; }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->disabled(),
        Forms\Components\TextInput::make('email')->label('ایمیل')->disabled(),
        Forms\Components\TextInput::make('phone')->label('تلفن')->disabled(),
        Forms\Components\TextInput::make('subject')->label('موضوع')->disabled(),
        Forms\Components\Textarea::make('message')->label('متن پیام')->disabled()->rows(6)->columnSpanFull(),
        Forms\Components\Toggle::make('is_read')->label('خوانده شده'),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\IconColumn::make('is_read')->boolean()->label('خوانده شده'),
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('subject')->label('موضوع')->placeholder('—'),
        Tables\Columns\TextColumn::make('email')->label('ایمیل')->placeholder('—'),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i'),
    ])->defaultSort('created_at','desc')->actions([
        Actions\Action::make('mark_read')->label('خوانده شد')->icon('heroicon-o-check')
            ->visible(fn(ContactMessage $r)=>!$r->is_read)->action(fn(ContactMessage $r)=>$r->update(['is_read'=>true])),
        Actions\EditAction::make()->label('مشاهده'), Actions\DeleteAction::make(),
    ]); }
    public static function getPages(): array { return ['index'=>Pages\ListContactMessages::route('/'),'edit'=>Pages\EditContactMessage::route('/{record}/edit')]; }
}
