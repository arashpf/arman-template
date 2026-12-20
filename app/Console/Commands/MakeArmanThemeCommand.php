<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
class MakeArmanThemeCommand extends Command
{
    protected $signature = 'make:arman-theme {key : کلید انگلیسی قالب، مثل industrial-dark} {--name= : نام فارسی قالب}';
    protected $description = 'ساخت اسکلت قالب جدید آرمان';
    public function handle(): int
    {
        $key = strtolower((string) $this->argument('key'));
        if (!preg_match('/^[a-z][a-z0-9-]*$/', $key)) { $this->error('کلید قالب باید انگلیسی و با حرف شروع شود.'); return self::FAILURE; }
        $dir = resource_path('views/themes/'.$key);
        if (File::exists($dir)) { $this->error('این قالب از قبل وجود دارد.'); return self::FAILURE; }
        File::ensureDirectoryExists($dir.'/layouts');
        File::put($dir.'/layouts/app.blade.php', "@include('front.layouts.app')\n{{-- قالب {$key}: هدر/فوتر از شخصی‌ساز می‌آید؛ برای override کامل، layout اختصاصی اینجا بنویسید. --}}\n");
        File::put($dir.'/home.blade.php', "@extends(\\App\\Support\\Theme::layout())\n@section('content')\n@if(!empty(\$homePage) && !empty(\$homePage->blocks))\n    @include('front.partials.blocks', ['blocks' => \$homePage->blocks])\n@else\n    @include('front.partials.home-default')\n@endif\n@endsection\n");
        File::put($dir.'/theme.json', json_encode([
            'key'=>$key,'name'=>$this->option('name') ?: $key,'version'=>'1.0.0',
            'description'=>'قالب سفارشی آرمان','primary'=>'#2563eb','secondary'=>'#0f172a',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->info("قالب {$key} ساخته شد: resources/views/themes/{$key}");
        $this->line('برای فعال‌سازی، قالب را به config/themes.php اضافه کنید و از شخصی‌ساز انتخابش کنید.');
        return self::SUCCESS;
    }
}
