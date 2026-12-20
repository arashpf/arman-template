<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach($profiles as $key => $profile)
            <div class="rounded-xl border p-4 {{ $current === $key ? 'ring-2 ring-primary-500' : '' }}">
                <div class="font-bold">{{ $profile['name'] }}</div>
                <p class="text-sm opacity-80 mt-1">{{ $profile['description'] }}</p>
                <p class="text-xs mt-2">حالت فروش: {{ \App\Support\Commerce::MODES[$profile['commerce_mode']] ?? $profile['commerce_mode'] }}</p>
                @if($current === $key)<p class="text-xs font-bold mt-2">پروفایل فعلی</p>@endif
            </div>
        @endforeach
    </div>
    <form wire:submit="apply">{{ $this->form }}</form>
</x-filament-panels::page>
