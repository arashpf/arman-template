<?php
namespace App\Filament\Resources\Comments;
use App\Filament\Resources\Comments\Pages;
use App\Models\Comment;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class CommentResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['محصولات', 'نظرهای محصولات', 5];
    protected static ?string $model = Comment::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'نظرات'; protected static ?string $modelLabel = 'نظرات';
    protected static ?string $slug = 'comments'; protected static ?int $navigationSort = 33;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function canAccess(): bool { return static::inCustomerPanel() ? \App\Support\ClientPermissions::currentClientCan('reviews', 'view') : \App\Support\Modules::enabled('comments'); } // v19
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->maxLength(190),
        Forms\Components\Textarea::make('body')->label('متن نظر')->required()->rows(4)->columnSpanFull(),
        Forms\Components\Select::make('status')->label('وضعیت')->options([
            'pending'=>'در انتظار تأیید','approved'=>'تأییدشده','spam'=>'اسپم',
        ])->required(),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('body')->label('نظر')->limit(60),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => ['pending'=>'در انتظار','approved'=>'تأییدشده','spam'=>'اسپم'][$s] ?? $s),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable(),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListComments::route('/'),'edit'=>Pages\EditComment::route('/{record}/edit')]; }
    public static function getNavigationBadge(): ?string { $n = \App\Models\Comment::where('status','pending')->count(); return $n ? (string) $n : null; }
}
