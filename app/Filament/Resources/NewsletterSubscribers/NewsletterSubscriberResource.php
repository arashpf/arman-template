<?php
namespace App\Filament\Resources\NewsletterSubscribers;
use App\Filament\Resources\NewsletterSubscribers\Pages;
use App\Models\NewsletterSubscriber;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';
    protected static ?string $navigationLabel = 'مشترکان خبرنامه'; protected static ?string $modelLabel = 'مشترکان خبرنامه';
    protected static ?string $pluralModelLabel = 'مشترکان خبرنامه';
    protected static ?string $slug = 'newsletter'; protected static ?int $navigationSort = 32;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return \App\Support\Modules::enabled('newsletter'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->required()->unique(ignoreRecord:true),
        Forms\Components\TextInput::make('name')->label('نام')->maxLength(120),
        Forms\Components\DateTimePicker::make('confirmed_at')->label('زمان تأیید')->nullable(),
        Forms\Components\DateTimePicker::make('unsubscribed_at')->label('زمان لغو')->nullable(),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('email')->label('ایمیل')->searchable(),
        Tables\Columns\TextColumn::make('name')->label('نام')->placeholder('—'),
        Tables\Columns\TextColumn::make('confirmed_at')->label('تأییدشده')->dateTime('Y-m-d')->placeholder('در انتظار'),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListNewsletterSubscribers::route('/'),'create'=>Pages\CreateNewsletterSubscriber::route('/create'),'edit'=>Pages\EditNewsletterSubscriber::route('/{record}/edit')]; }

}
