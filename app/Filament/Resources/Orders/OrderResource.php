<?php
namespace App\Filament\Resources\Orders;
use App\Support\Commerce;
use App\Filament\Resources\Orders\Pages;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Site;
use App\Support\Persian;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema as DbSchema;
use Throwable;

class OrderResource extends Resource
{
    use \App\Filament\Concerns\CustomerPanelResource; // v19 PDF menu
    protected static array $customerNav = ['سفارش‌ها', 'سفارش‌های ثبت شده', 1];
    protected static ?string $model = Order::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'سفارش‌ها';
    protected static ?string $modelLabel = 'سفارش';
    protected static ?string $pluralModelLabel = 'سفارش‌ها';
    protected static ?string $slug = 'orders';
    protected static ?int $navigationSort = 20;
    protected static string|\UnitEnum|null $navigationGroup = 'محصولات و سفارش‌ها';

    /**
     * Orders stay reachable for admin/shop manager even if the cart is later
     * switched off (historical orders, deposits and installments must remain
     * manageable); other staff roles do not see financial data.
     */
    public static function canAccess(): bool
    {
        if (static::inCustomerPanel()) return \App\Support\ClientPermissions::currentClientCan('orders', 'view'); // v19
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
            try { $cache[$column] = DbSchema::hasColumn('orders', $column); }
            catch (Throwable) { $cache[$column] = true; }
        }
        return $cache[$column];
    }

    /** Default statuses merged with the admin's custom ones (commerce_order_statuses). */
    public static function statusOptions(): array
    {
        if (method_exists(Order::class, 'statuses')) return Order::statuses();
        $options = Order::STATUSES;
        try {
            $custom = Setting::get('commerce_order_statuses');
            $custom = is_array($custom) ? $custom : json_decode((string) $custom, true);
            foreach ((array) $custom as $key => $label) {
                if (is_array($label) && !empty($label['key'])) $options[$label['key']] = $label['label'] ?? $label['key'];
                elseif (is_string($key)) $options[$key] = (string) $label;
            }
        } catch (Throwable) {
        }
        return $options;
    }

    public static function form(Schema $schema): Schema
    {
        $money = fn (string $name, string $label) => Forms\Components\TextInput::make($name)
            ->label($label)->numeric()->integer()->minValue(0)->nullable();

        $customer = [
            Forms\Components\TextInput::make('number')->label('شماره سفارش')->disabled(),
            Forms\Components\Select::make('status')->label('وضعیت')->options(self::statusOptions())->required(),
            Forms\Components\TextInput::make('customer_name')->label('نام مشتری')->required()->maxLength(120),
            Forms\Components\TextInput::make('customer_phone')->label('تلفن')->maxLength(30),
            Forms\Components\TextInput::make('customer_email')->label('ایمیل')->email()->maxLength(190),
        ];
        foreach ([
            'company' => 'نام شرکت / سازمان', 'economic_code' => 'کد اقتصادی',
            'city' => 'شهر', 'postal_code' => 'کد پستی',
        ] as $column => $label) {
            if (self::hasColumn($column)) {
                $customer[] = Forms\Components\TextInput::make($column)->label($label)->maxLength(160)->nullable();
            }
        }
        if (self::hasColumn('site_id')) {
            $customer[] = Forms\Components\Select::make('site_id')->label('سایت')->searchable()->nullable()
                ->options(fn () => Site::query()->pluck('name', 'id'));
        }
        $customer[] = Forms\Components\Textarea::make('address')->label('نشانی')->rows(3)->columnSpanFull();
        $customer[] = Forms\Components\Textarea::make('note')->label('یادداشت مشتری')->rows(2)->columnSpanFull();
        if (self::hasColumn('internal_note')) {
            $customer[] = Forms\Components\Textarea::make('internal_note')->label('یادداشت داخلی (به مشتری نشان داده نمی‌شود)')
                ->rows(3)->columnSpanFull();
        }
        if (self::hasColumn('checkout_fields')) {
            $customer[] = Forms\Components\KeyValue::make('checkout_fields')
                ->label('اطلاعات تکمیلی تسویه')->keyLabel('فیلد')->valueLabel('مقدار')->columnSpanFull();
        }

        $totals = [
            $money('subtotal', 'جمع جزء (تومان)'),
            $money('discount_total', 'تخفیف (تومان)'),
            $money('shipping_total', 'هزینه ارسال (تومان)'),
        ];
        if (self::hasColumn('tax_total')) $totals[] = $money('tax_total', 'مالیات (تومان)');
        $totals[] = $money('total', 'مبلغ نهایی (تومان)');
        if (self::hasColumn('paid_amount')) $totals[] = $money('paid_amount', 'مبلغ پرداخت‌شده (تومان)');
        if (self::hasColumn('deposit_amount')) $totals[] = $money('deposit_amount', 'بیعانه (تومان)');
        if (self::hasColumn('payment_method')) {
            $totals[] = Forms\Components\Select::make('payment_method')->label('روش پرداخت')
                ->options(Commerce::PAYMENT_METHOD_LABELS)->nullable();
        }
        $totals[] = Forms\Components\TextInput::make('coupon_code')->label('کد تخفیف')->disabled();
        $totals[] = Forms\Components\DateTimePicker::make('paid_at')->label('زمان پرداخت')->nullable();
        if (self::hasColumn('invoice_token')) {
            $totals[] = Forms\Components\TextInput::make('invoice_token')->label('توکن فاکتور')->disabled()
                ->helperText('لینک فاکتور مشتری با این توکن ساخته می‌شود؛ منتشرش نکنید.');
        }

        $sections = [
            Section::make('مشتری و نشانی')->columnSpanFull()->schema($customer)->columns(2),
            Section::make('مبلغ و پرداخت')->columnSpanFull()->schema($totals)->columns(2),
        ];

        if (method_exists(Order::class, 'items')) {
            $sections[] = Section::make('اقلام سفارش')->columnSpanFull()->schema([
                Forms\Components\Repeater::make('items')->label('اقلام')->relationship('items')
                    ->schema([
                        Forms\Components\TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                        $money('price', 'قیمت واحد (تومان)')->required(),
                        Forms\Components\TextInput::make('quantity')->label('تعداد')->numeric()->integer()->minValue(1)->required(),
                        $money('total', 'جمع (تومان)')->required(),
                    ])
                    ->columns(2)->defaultItems(0)->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
            ]);
        }

        if (method_exists(Order::class, 'installments')) {
            $sections[] = Section::make('اقساط')->columnSpanFull()
                ->description('وضعیت هر قسط را اینجا پیگیری کنید؛ مشتری هم اقساطش را در حساب کاربری می‌بیند.')
                ->schema([
                    Forms\Components\Repeater::make('installments')->label('اقساط')->relationship('installments')
                        ->schema([
                            Forms\Components\TextInput::make('sequence')->label('شماره قسط')
                                ->numeric()->integer()->minValue(1)->nullable(),
                            $money('amount', 'مبلغ قسط (تومان)')->required(),
                            $money('paid_amount', 'مبلغ پرداخت‌شده (تومان)'),
                            Forms\Components\DatePicker::make('due_date')->label('سررسید')->nullable(),
                            Forms\Components\DateTimePicker::make('paid_at')->label('زمان پرداخت')->nullable(),
                            Forms\Components\Select::make('status')->label('وضعیت')->options(
                                defined(\App\Models\Installment::class.'::STATUSES')
                                    ? \App\Models\Installment::STATUSES
                                    : ['pending' => 'در انتظار پرداخت', 'partial' => 'پرداخت جزئی',
                                       'paid' => 'پرداخت‌شده', 'overdue' => 'سررسید گذشته', 'cancelled' => 'لغوشده']
                            )->default('pending'),
                            Forms\Components\TextInput::make('note')->label('یادداشت')->maxLength(255)->nullable(),
                        ])
                        ->columns(2)->defaultItems(0)->collapsible()
                        ->addActionLabel('افزودن قسط'),
                ]);
        }

        if (method_exists(Order::class, 'statusHistories')) {
            $sections[] = Section::make('تاریخچه وضعیت')->columnSpanFull()->schema([
                Forms\Components\Repeater::make('statusHistories')->label('تاریخچه')->relationship('statusHistories')
                    ->schema([
                        Forms\Components\Select::make('from_status')->label('از وضعیت')->options(self::statusOptions())->disabled(),
                        Forms\Components\Select::make('to_status')->label('به وضعیت')->options(self::statusOptions())->disabled(),
                        Forms\Components\TextInput::make('note')->label('توضیح')->disabled(),
                        Forms\Components\DateTimePicker::make('created_at')->label('زمان')->disabled(),
                    ])
                    ->columns(2)->defaultItems(0)
                    ->addable(false)->deletable(false)->reorderable(false),
            ]);
        }

        return $schema->components($sections);
    }

    public static function table(Table $table): Table
    {
        $columns = [
            Tables\Columns\TextColumn::make('number')->label('شماره')->searchable(),
            Tables\Columns\TextColumn::make('invoice_number')->label('شماره فاکتور')->placeholder('—')->toggleable(),
            Tables\Columns\TextColumn::make('customer_name')->label('مشتری')->searchable(),
            Tables\Columns\TextColumn::make('customer_phone')->label('تلفن')->searchable()->toggleable(),
            Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
                ->formatStateUsing(fn ($s) => self::statusOptions()[$s] ?? $s),
        ];
        if (self::hasColumn('payment_method')) {
            $columns[] = Tables\Columns\TextColumn::make('payment_method')->label('پرداخت')
                ->formatStateUsing(fn ($s) => Commerce::PAYMENT_METHOD_LABELS[$s] ?? $s ?? '—')->toggleable();
        }
        $columns[] = Tables\Columns\TextColumn::make('total')->label('مبلغ')
            ->formatStateUsing(fn ($s) => Persian::price($s))->sortable();
        if (self::hasColumn('paid_amount')) {
            $columns[] = Tables\Columns\TextColumn::make('balance')->label('مانده')
                ->getStateUsing(function (Order $record) {
                    try {
                        return method_exists($record, 'balanceDue')
                            ? $record->balanceDue()
                            : max(0, (int) $record->total - (int) ($record->paid_amount ?? 0));
                    } catch (Throwable) {
                        return null;
                    }
                })
                ->formatStateUsing(fn ($s) => Persian::price($s))->toggleable();
        }
        $columns[] = Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable();

        $filters = [
            Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(self::statusOptions()),
            Tables\Filters\Filter::make('created_at')->label('بازه تاریخ')
                ->schema([
                    Forms\Components\DatePicker::make('from')->label('از تاریخ'),
                    Forms\Components\DatePicker::make('until')->label('تا تاریخ'),
                ])
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
        ];
        if (self::hasColumn('payment_method')) {
            $filters[] = Tables\Filters\SelectFilter::make('payment_method')->label('روش پرداخت')
                ->options(Commerce::PAYMENT_METHOD_LABELS);
        }
        if (self::hasColumn('site_id')) {
            $filters[] = Tables\Filters\SelectFilter::make('site_id')->label('سایت')
                ->options(fn () => Site::query()->pluck('name', 'id'));
        }

        return $table->columns($columns)->filters($filters)
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Actions\Action::make('exportCsv')->label('خروجی CSV')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => self::exportCsv()),
            ])
            ->actions([
                Actions\Action::make('invoice')->label('چاپ فاکتور')->icon('heroicon-o-printer')
                    ->url(fn (Order $record) => self::invoiceUrl($record))
                    ->openUrlInNewTab()
                    ->visible(fn (Order $record) => self::invoiceUrl($record) !== null),
                Actions\Action::make('confirmOffline')->label('تأیید رسید آفلاین')->icon('heroicon-o-check-circle')
                    ->visible(fn (Order $record) => $record->payments()->where('status', 'pending_review')->exists())
                    ->requiresConfirmation()
                    ->action(function (Order $record): void {
                        $payment = $record->payments()->where('status', 'pending_review')->latest('id')->first();
                        if ($payment) \App\Services\OrderService::confirmOfflinePayment($payment, Auth::user());
                    }),
                Actions\Action::make('cancelRefund')->label('لغو و بازپرداخت')->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->visible(fn (Order $record) => !in_array($record->status, ['cancelled', 'refunded'], true))
                    ->requiresConfirmation()
                    ->modalDescription('موجودی، کوپن، کیف پول، کارت هدیه و امتیاز برمی‌گردد. برگشت پول درگاه باید از بانک/درگاه هم انجام شود (در مغایرت‌گیری پیگیری می‌شود).')
                    ->schema([
                        Forms\Components\TextInput::make('reason')->label('دلیل')->maxLength(255),
                        Forms\Components\Toggle::make('refund_to_wallet')->label('بازپرداخت به کیف پول مشتری (به‌جای برگشت بانکی)'),
                    ])
                    ->action(fn (Order $record, array $data) => \App\Services\OrderService::cancelAndRefund(
                        $record, Auth::user(), $data['reason'] ?? null, (bool) ($data['refund_to_wallet'] ?? false))),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkAction::make('changeStatus')->label('تغییر وضعیت')->icon('heroicon-o-arrow-path')
                    ->schema([
                        Forms\Components\Select::make('status')->label('وضعیت جدید')
                            ->options(self::statusOptions())->required(),
                    ])
                    ->action(fn ($records, array $data) => $records->each(
                        fn (Order $record) => \App\Services\OrderService::transition($record, $data['status'], 'تغییر گروهی وضعیت', Auth::user())))
                    ->deselectRecordsAfterCompletion(),
                Actions\DeleteBulkAction::make(),
            ]);
    }

    /** Printable invoice lives on the front (token link); see shop/invoice view. */
    public static function invoiceUrl(Order $order): ?string
    {
        if (class_exists(\App\Services\InvoiceService::class)
            && method_exists(\App\Services\InvoiceService::class, 'invoiceUrl')) {
            try { return \App\Services\InvoiceService::invoiceUrl($order); } catch (Throwable) {}
        }
        $token = $order->invoice_token ?? null;
        // fix-7: the real routes are invoice.show / invoice.token; the old
        // orders.invoice / admin.orders.invoice names never existed.
        if ($token && Route::has('invoice.token')) {
            return route('invoice.token', ['number' => $order->number, 'token' => $token]);
        }
        if (Route::has('invoice.show')) {
            return route('invoice.show', ['number' => $order->number]);
        }
        return null;
    }

    /** Streamed CSV of the latest orders (UTF-8 BOM so Excel reads Persian). */
    public static function exportCsv()
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['شماره سفارش', 'تاریخ', 'مشتری', 'تلفن', 'ایمیل', 'شرکت', 'شهر', 'کد پستی',
                'وضعیت', 'روش پرداخت', 'جمع جزء', 'تخفیف', 'ارسال', 'مالیات', 'مبلغ نهایی',
                'پرداخت‌شده', 'بیعانه', 'مانده', 'کد تخفیف']);
            Order::query()->latest('id')->limit(5000)->cursor()->each(function (Order $order) use ($out): void {
                $balance = null;
                try {
                    $balance = method_exists($order, 'balanceDue')
                        ? $order->balanceDue()
                        : max(0, (int) $order->total - (int) ($order->paid_amount ?? 0));
                } catch (Throwable) {
                }
                fputcsv($out, [
                    $order->number, $order->created_at?->format('Y-m-d H:i'),
                    $order->customer_name, $order->customer_phone, $order->customer_email,
                    $order->company ?? '', $order->city ?? '', $order->postal_code ?? '',
                    self::statusOptions()[$order->status] ?? $order->status,
                    Commerce::PAYMENT_METHOD_LABELS[$order->payment_method ?? ''] ?? ($order->payment_method ?? ''),
                    $order->subtotal, $order->discount_total, $order->shipping_total,
                    $order->tax_total ?? 0, $order->total, $order->paid_amount ?? 0,
                    $order->deposit_amount ?? 0, $balance, $order->coupon_code ?? '',
                ]);
            });
            fclose($out);
        }, 'orders-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListOrders::route('/'), 'edit' => Pages\EditOrder::route('/{record}/edit')];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = Order::whereIn('status', ['pending', 'paid'])->count();
            return $n ? (string) $n : null;
        } catch (Throwable) {
            return null;
        }
    }
    public static function getGloballySearchableAttributes(): array { return ['number','customer_name','customer_phone','customer_email']; }
}
