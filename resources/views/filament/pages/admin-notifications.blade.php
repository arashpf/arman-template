<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">اعلان‌های سفارش، لید و رزرو جدید @if($unread)({{ $unread }} خوانده‌نشده)@endif</x-slot>
            @unless($migrated)
                <p class="text-sm text-danger-600">جدول notifications هنوز ساخته نشده است؛ مایگریشن نسخه ۶ را اجرا کنید.</p>
            @else
                <div class="mb-4 flex flex-wrap gap-3">
                    <x-filament::button size="sm" color="gray" wire:click="markAllRead">خواندن همه</x-filament::button>
                    @if(auth()->user()?->is_admin)
                        <x-filament::button size="sm" color="gray" wire:click="scanNow">بررسی فوری موارد جدید</x-filament::button>
                    @endif
                </div>
                @if($notifications->isEmpty())
                    <p class="text-sm text-gray-500">اعلانی نیست. سفارش، لید و رزرو جدید اینجا ظاهر می‌شود (اسکن زمان‌بندی‌شده هر دقیقه).</p>
                @else
                    <ul class="space-y-3 text-sm">
                        @foreach($notifications as $notification)
                            @php $data = (array) $notification->data; @endphp
                            <li class="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 {{ $notification->read_at ? 'opacity-60' : '' }}">
                                <span>
                                    <strong>{{ $data['title'] ?? 'اعلان' }}</strong>
                                    @if(!empty($data['body']))<span class="text-gray-500">— {{ $data['body'] }}</span>@endif
                                    <span class="block text-xs text-gray-400">{{ $notification->created_at?->format('Y-m-d H:i') }}</span>
                                </span>
                                <span class="flex gap-2">
                                    @if(!empty($data['url']) && \App\Support\SafeUrl::isLocalPath($data['url']))
                                        <x-filament::button size="sm" tag="a" href="{{ $data['url'] }}">مشاهده</x-filament::button>
                                    @endif
                                    @unless($notification->read_at)
                                        <x-filament::button size="sm" color="gray" wire:click="markRead('{{ $notification->id }}')">خواندم</x-filament::button>
                                    @endunless
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endunless
        </x-filament::section>
    </div>
</x-filament-panels::page>
