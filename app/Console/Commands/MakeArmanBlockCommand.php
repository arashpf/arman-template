<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
class MakeArmanBlockCommand extends Command
{
    protected $signature = 'make:arman-block {key : کلید انگلیسی بلوک} {--name= : نام فارسی بلوک}';
    protected $description = 'ساخت اسکلت بلوک صفحه‌ساز جدید';
    public function handle(): int
    {
        $key = Str::snake(strtolower((string) $this->argument('key')));
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $key)) { $this->error('کلید بلوک نامعتبر است.'); return self::FAILURE; }
        $dir = resource_path('views/front/partials/blocks');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/'.$key.'.blade.php';
        if (File::exists($path)) { $this->error('این بلوک از قبل وجود دارد.'); return self::FAILURE; }
        $name = $this->option('name') ?: $key;
        File::put($path, "{{-- بلوک {$name}: داده‌ها در \$d و تنظیمات ظاهر در کلیدهای _bg/_padding/_align است. --}}\n<div class=\"text-center\">\n    <h2 class=\"text-2xl font-bold\">{{ \$d['title'] ?? '' }}</h2>\n    @if(!empty(\$d['text']))<p class=\"opacity-80 mt-3\">{{ \$d['text'] }}</p>@endif\n</div>\n");
        $this->info("بلوک {$key} ساخته شد: resources/views/front/partials/blocks/{$key}.blade.php");
        $this->line('قدم بعدی: تعریف فیلدهای بلوک در app/Filament/Support/BlockSchemas.php و case رندر آن در blocks.blade.php');
        return self::SUCCESS;
    }
}
