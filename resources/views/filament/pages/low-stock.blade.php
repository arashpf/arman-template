<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">خلاصه</x-slot>
            <p class="text-sm">
                {{ \App\Support\Persian::digits($summary['low']) }} محصول کم‌موجود —
                {{ \App\Support\Persian::digits($summary['out']) }} محصول ناموجود —
                آستانه پیش‌فرض: {{ \App\Support\Persian::digits($summary['threshold']) }}
                (برای هر محصول از فیلد «آستانه موجودی کم» قابل تغییر است)
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">محصولات کم‌موجود</x-slot>
            @if($products->isEmpty())
                <p class="text-sm text-gray-500">محصول کم‌موجودی نیست.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-right border-b">
                                <th class="py-2">محصول</th><th>کد</th><th>دسته</th>
                                <th>موجودی</th><th>آستانه</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $product)
                                <tr class="border-b last:border-0">
                                    <td class="py-2">{{ $product->title }}</td>
                                    <td dir="ltr">{{ $product->sku ?: '—' }}</td>
                                    <td>{{ $product->category?->name ?: '—' }}</td>
                                    <td class="{{ (int) $product->stock <= 0 ? 'text-danger-600 font-bold' : 'text-warning-600 font-bold' }}">
                                        {{ \App\Support\Persian::digits($product->stock) }}
                                    </td>
                                    <td>{{ \App\Support\Persian::digits($product->low_stock_threshold ?? $summary['threshold']) }}</td>
                                    <td>
                                        <a class="text-primary-600 hover:underline"
                                           href="{{ \App\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $product]) }}">
                                            ویرایش
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        @if($variants->isNotEmpty())
            <x-filament::section>
                <x-slot name="heading">گزینه‌های (واریانت) کم‌موجود</x-slot>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-right border-b">
                                <th class="py-2">محصول</th><th>گزینه</th><th>کد</th><th>موجودی</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($variants as $variant)
                                <tr class="border-b last:border-0">
                                    <td class="py-2">{{ $variant->product?->title ?: '—' }}</td>
                                    <td>{{ $variant->label() }}</td>
                                    <td dir="ltr">{{ $variant->sku ?: '—' }}</td>
                                    <td class="font-bold">{{ \App\Support\Persian::digits($variant->stock) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
