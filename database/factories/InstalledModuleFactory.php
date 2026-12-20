<?php
namespace Database\Factories;
use App\Models\InstalledModule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<InstalledModule> */
class InstalledModuleFactory extends Factory
{
    protected $model = InstalledModule::class;
    public function definition(): array
    {
        $slug = 'module-'.Str::lower(Str::random(8));
        return [
            'name' => 'ماژول نمونه',
            'slug' => $slug,
            'version' => '1.0.0',
            'core_version' => '^6.0',
            'status' => InstalledModule::STATUS_QUARANTINED,
            'path' => 'modules-quarantine/'.$slug,
            'manifest' => ['name' => 'ماژول نمونه', 'slug' => $slug,
                'version' => '1.0.0', 'core_version' => '^6.0'],
            'scan_report' => ['files' => 1, 'findings' => [], 'critical' => 0, 'warnings' => 0],
        ];
    }
}
