<?php
namespace App\Filament\Resources\ShippingMethods;
use App\Filament\Resources\ShippingMethods\Pages;
use App\Models\ShippingMethod;
use App\Models\Site;
use App\Support\Persian;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as DbSchema;
use Throwable;

class ShippingMethodResource extends Resource
{
    protected static ?string $model = ShippingMethod::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationLabel = 'روش‌های ارسال';
    protected static ?string $modelLabel = 'روش ارسال';
    protected static ?string $pluralModelLabel = 'روش‌های ارسال';
    protected static ?string $slug = 'shipping-methods';
    protected static ?int $navigationSort = 22;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';

    /** Admin/shop manager only; stays reachable if the cart is switched off. */
    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        return method_exists($user, 'hasRole')
            ? $user->hasRole('admin', 'shop_manager')
            : $user->isAdmin() === true;
    }

    private static function hasColumn(string $column): bool
    {
        static $cache = [];
        if (!array_key_exists($column, $cache)) {
            try { $cache[$column] = DbSchema::hasColumn('shipping_methods', $column); }
            catch (Throwable) { $cache[$column] = true; }
        }
        return $cache[$column];
    }

    public static function form(Schema $schema): Schema
    {
        $fields = [
            Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(120)
                ->placeholder('مثلاً: پست پیشتاز، پیک شهری، تحویل حضوری'),
            Forms\Components\TextInput::make('cost')->label('هزینه (تومان)')
                ->numeric()->integer()->minValue(0)->default(0)->required(),
            Forms\Components\TextInput::make('free_over')->label('ارسال رایگان بالای (تومان)')
                ->numeric()->integer()->minValue(0)->nullable()
                ->helperText('اگر جمع سبد به این مبلغ برسد، ارسال رایگان می‌شود.'),
        ];
        if (self::hasColumn('min_weight')) {
            $fields[] = Forms\Components\TextInput::make('min_weight')->label('حداقل وزن سبد (کیلوگرم)')
                ->numeric()->minValue(0)->step(0.001)->nullable()
                ->helperText('این روش فقط برای سبدهای در بازه وزنی نشان داده می‌شود؛ خالی یعنی بدون محدودیت.');
            $fields[] = Forms\Components\TextInput::make('max_weight')->label('حداکثر وزن سبد (کیلوگرم)')
                ->numeric()->minValue(0)->step(0.001)->nullable()->gte('min_weight');
        }
        if (self::hasColumn('cities')) {
            $fields[] = Forms\Components\TagsInput::make('cities')->label('شهرهای تحت پوشش')
                ->placeholder('نام شهر را بنویسید و Enter بزنید')
                ->helperText('خالی یعنی همه شهرها. مثلاً پیک شهری فقط برای یک شهر.')
                ->columnSpanFull();
        }
        if (self::hasColumn('delivery_days')) {
            $fields[] = Forms\Components\TextInput::make('delivery_days')->label('زمان تحویل تقریبی (روز کاری)')
                ->numeric()->integer()->minValue(0)->nullable();
        }
        if (self::hasColumn('site_id')) {
            $fields[] = Forms\Components\Select::make('site_id')->label('سایت')->searchable()->nullable()
                ->options(fn () => Site::query()->pluck('name', 'id'))
                ->helperText('خالی یعنی همه سایت‌ها.');
        }
        if (self::hasColumn('is_pickup')) {
            $fields[] = Forms\Components\Toggle::make('is_pickup')->label('تحویل حضوری از فروشگاه');
        }
        $fields[] = Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->default(0);
        $fields[] = Forms\Components\Toggle::make('is_active')->label('فعال')->default(true);
        return $schema->components($fields)->columns(2);
    }

    public static function table(Table $table): Table
    {
        $columns = [
            Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
            Tables\Columns\TextColumn::make('cost')->label('هزینه')
                ->formatStateUsing(fn ($s) => $s ? Persian::price($s) : 'رایگان'),
            Tables\Columns\TextColumn::make('free_over')->label('رایگان بالای')
                ->formatStateUsing(fn ($s) => $s ? Persian::price($s) : '—')->toggleable(),
        ];
        if (self::hasColumn('cities')) {
            $columns[] = Tables\Columns\TextColumn::make('cities')->label('شهرها')
                ->formatStateUsing(fn ($s) => is_array($s) && $s ? implode('، ', $s) : 'همه شهرها')
                ->toggleable();
        }
        if (self::hasColumn('max_weight')) {
            $columns[] = Tables\Columns\TextColumn::make('max_weight')->label('حداکثر وزن')
                ->formatStateUsing(fn ($s, ShippingMethod $r) => $s
                    ? Persian::digits($r->min_weight ?? 0).' تا '.Persian::digits($s).' کیلوگرم' : 'بدون محدودیت')
                ->toggleable();
        }
        $columns[] = Tables\Columns\TextColumn::make('sort_order')->label('ترتیب')->toggleable();
        $columns[] = Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال');

        $filters = [Tables\Filters\TernaryFilter::make('is_active')->label('فعال')];
        if (self::hasColumn('site_id')) {
            $filters[] = Tables\Filters\SelectFilter::make('site_id')->label('سایت')
                ->options(fn () => Site::query()->pluck('name', 'id'));
        }

        return $table->columns($columns)->filters($filters)->defaultSort('sort_order')
            ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListShippingMethods::route('/'), 'create' => Pages\CreateShippingMethod::route('/create'), 'edit' => Pages\EditShippingMethod::route('/{record}/edit')];
    }
}
