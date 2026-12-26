<?php
namespace App\Filament\Resources\Coupons;
use App\Filament\Resources\Coupons\Pages;
use App\Models\Coupon;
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

class CouponResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['افزایش فروش', 'کدهای تخفیف', 1];
    protected static ?string $model = Coupon::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';
    protected static ?string $navigationLabel = 'کدهای تخفیف';
    protected static ?string $modelLabel = 'کد تخفیف';
    protected static ?string $pluralModelLabel = 'کدهای تخفیف';
    protected static ?string $slug = 'coupons';
    protected static ?int $navigationSort = 21;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';

    /** Admin/shop manager only; stays reachable if the cart is switched off. */
    public static function canAccess(): bool
    {
        if (static::inCustomerPanel()) return \App\Support\ClientPermissions::currentClientCan('coupons', 'view'); // v19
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
            try { $cache[$column] = DbSchema::hasColumn('coupons', $column); }
            catch (Throwable) { $cache[$column] = true; }
        }
        return $cache[$column];
    }

    public static function form(Schema $schema): Schema
    {
        $fields = [
            Forms\Components\TextInput::make('code')->label('کد')->required()->maxLength(60)->unique(ignoreRecord: true),
            Forms\Components\Select::make('type')->label('نوع')
                ->options(['percent' => 'درصدی', 'fixed' => 'مبلغ ثابت (تومان)'])->default('percent')->required(),
            Forms\Components\TextInput::make('value')->label('مقدار')->numeric()->integer()->minValue(0)->required()
                ->helperText('برای نوع درصدی، عدد درصد است (حداکثر ۱۰۰).'),
        ];
        if (self::hasColumn('max_discount')) {
            $fields[] = Forms\Components\TextInput::make('max_discount')->label('سقف تخفیف (تومان)')
                ->numeric()->integer()->minValue(0)->nullable()
                ->helperText('برای کد درصدی؛ تخفیف از این مبلغ بیشتر نمی‌شود. خالی یعنی بدون سقف.');
        }
        $fields[] = Forms\Components\TextInput::make('min_total')->label('حداقل خرید (تومان)')
            ->numeric()->integer()->minValue(0)->default(0);
        $fields[] = Forms\Components\TextInput::make('max_uses')->label('حداکثر استفاده کلی')
            ->numeric()->integer()->minValue(1)->nullable();
        if (self::hasColumn('usage_limit_per_user')) {
            $fields[] = Forms\Components\TextInput::make('usage_limit_per_user')->label('حداکثر استفاده هر مشتری')
                ->numeric()->integer()->minValue(1)->nullable();
        }
        if (self::hasColumn('site_id')) {
            $fields[] = Forms\Components\Select::make('site_id')->label('سایت')->searchable()->nullable()
                ->options(fn () => Site::query()->pluck('name', 'id'))
                ->helperText('خالی یعنی همه سایت‌ها.');
        }
        $fields[] = Forms\Components\DateTimePicker::make('starts_at')->label('شروع')->nullable();
        $fields[] = Forms\Components\DateTimePicker::make('expires_at')->label('پایان')->nullable()->after('starts_at');
        $fields[] = Forms\Components\Toggle::make('is_active')->label('فعال')->default(true);
        return $schema->components($fields)->columns(2);
    }

    public static function table(Table $table): Table
    {
        $columns = [
            Tables\Columns\TextColumn::make('code')->label('کد')->searchable(),
            Tables\Columns\TextColumn::make('type')->label('نوع')
                ->formatStateUsing(fn ($s) => $s === 'percent' ? 'درصدی' : 'مبلغ ثابت'),
            Tables\Columns\TextColumn::make('value')->label('مقدار')
                ->formatStateUsing(fn ($s, Coupon $r) => $r->type === 'percent'
                    ? Persian::digits($s).'٪' : Persian::price($s)),
        ];
        if (self::hasColumn('max_discount')) {
            $columns[] = Tables\Columns\TextColumn::make('max_discount')->label('سقف تخفیف')
                ->formatStateUsing(fn ($s) => $s ? Persian::price($s) : 'بدون سقف')->toggleable();
        }
        $columns[] = Tables\Columns\TextColumn::make('used_count')->label('استفاده‌شده')
            ->formatStateUsing(fn ($s, Coupon $r) => Persian::digits($s ?? 0)
                .($r->max_uses ? ' از '.Persian::digits($r->max_uses) : ''));
        $columns[] = Tables\Columns\TextColumn::make('expires_at')->label('پایان')
            ->dateTime('Y-m-d H:i')->placeholder('بدون پایان')->toggleable();
        $columns[] = Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال');

        $filters = [
            Tables\Filters\TernaryFilter::make('is_active')->label('فعال'),
            Tables\Filters\SelectFilter::make('type')->label('نوع')
                ->options(['percent' => 'درصدی', 'fixed' => 'مبلغ ثابت']),
        ];
        if (self::hasColumn('site_id')) {
            $filters[] = Tables\Filters\SelectFilter::make('site_id')->label('سایت')
                ->options(fn () => Site::query()->pluck('name', 'id'));
        }

        return $table->columns($columns)->filters($filters)
            ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
            ->bulkActions([Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListCoupons::route('/'), 'create' => Pages\CreateCoupon::route('/create'), 'edit' => Pages\EditCoupon::route('/{record}/edit')];
    }
}
