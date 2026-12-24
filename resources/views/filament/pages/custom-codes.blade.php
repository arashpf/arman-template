<x-filament-panels::page>
    <form wire:submit="save">{{ $this->form }}</form>
    @if (request()->query('section') === 'home')
        {{-- fix-43: arriving from the customizer «صفحه اصلی» shortcut —
             jump straight to the home custom-code field. --}}
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                setTimeout(function () {
                    var field = document.getElementById('home-custom-code');
                    if (field) {
                        field.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        field.focus({ preventScroll: true });
                    }
                }, 150);
            });
        </script>
    @endif
</x-filament-panels::page>
