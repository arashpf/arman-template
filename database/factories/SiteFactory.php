<?php
namespace Database\Factories;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Site> */
class SiteFactory extends Factory
{
    protected $model = Site::class;
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'domain' => fake()->unique()->domainName(),
            'is_primary' => false,
            'is_active' => true,
        ];
    }
}
