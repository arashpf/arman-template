<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">راهنمای راه‌اندازی سایت — {{ \App\Support\Persian::digits($percent) }}٪ کامل</x-slot>
        <x-slot name="description">هر قدم با انجام واقعی در سایت خودکار تیک می‌خورد.</x-slot>
        <div class="mb-4 h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar"
             aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="پیشرفت راه‌اندازی">
            <div class="h-full bg-primary-500 transition-all" style="width:{{ $percent }}%"></div>
        </div>
        <ol class="grid gap-3 sm:grid-cols-2">
            @foreach($steps as $step)
                <li class="flex items-start gap-3 rounded-lg border p-3 {{ $step['done'] ? 'opacity-70' : '' }}">
                    <span aria-hidden="true" class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $step['done'] ? 'bg-success-500 text-white' : 'bg-gray-200 dark:bg-gray-700' }}">{{ $step['done'] ? '✓' : \App\Support\Persian::digits($loop->iteration) }}</span>
                    <span class="text-sm">
                        <a href="{{ $step['url'] }}" class="font-semibold hover:underline">{{ $step['label'] }}</a>
                        <span class="block text-xs opacity-60">{{ $step['hint'] }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
        @if($doneCount === $totalCount)
            <p class="mt-4 text-sm text-success-600">همه قدم‌های راه‌اندازی کامل است؛ سایت آماده تحویل/انتشار است.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
