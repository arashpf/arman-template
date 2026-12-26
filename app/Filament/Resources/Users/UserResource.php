<?php
namespace App\Filament\Resources\Users;
use App\Filament\Resources\Users\Pages;
use App\Models\User;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'کاربران'; protected static ?string $modelLabel = 'کاربر';
    protected static ?string $pluralModelLabel = 'کاربران';
    protected static string|\UnitEnum|null $navigationGroup = 'تنظیمات';
    protected static ?string $slug = 'users'; protected static ?int $navigationSort = 9;
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->required()->maxLength(120),
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->required()->maxLength(190)->unique(ignoreRecord:true),
        Forms\Components\TextInput::make('password')->label('رمز عبور')->password()->minLength(10)
            ->required(fn (string $operation): bool => $operation === 'create')
            ->dehydrated(fn ($state) => filled($state))
            ->helperText('در ویرایش، خالی بگذارید تا رمز فعلی حفظ شود.'),
        Forms\Components\Select::make('role')->label('نقش')->options(\App\Models\User::ROLES)
            ->default('customer')->required()
            ->helperText('مدیر، ویراستار، مدیر فروشگاه و نویسنده وارد پنل می‌شوند؛ مشتری فقط حساب فروشگاه دارد.'),
        Forms\Components\TextInput::make('phone')->label('تلفن')->maxLength(30)->nullable(),
        Forms\Components\Toggle::make('is_b2b')->label('مشتری همکار / B2B (قیمت همکار)')->default(false)
            ->visible(fn (): bool => \Illuminate\Support\Facades\Schema::hasColumn('users','is_b2b')),
        Forms\Components\Toggle::make('is_admin')->label('مدیر ارشد (سازگاری با نسخه قبل)')->default(false),
    ]); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
        Tables\Columns\TextColumn::make('email')->label('ایمیل')->searchable(),
        Tables\Columns\TextColumn::make('role')->label('نقش')
            ->formatStateUsing(fn ($s, \App\Models\User $r) => \App\Models\User::ROLES[$r->role()] ?? $s),
        Tables\Columns\IconColumn::make('is_admin')->boolean()->label('مدیر'),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ ساخت')->dateTime('Y-m-d'),
    ])->actions([Actions\EditAction::make(),Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListUsers::route('/'),'create'=>Pages\CreateUser::route('/create'),'edit'=>Pages\EditUser::route('/{record}/edit')]; }
}
