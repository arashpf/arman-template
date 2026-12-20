<?php
namespace Database\Factories;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Vendor> */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;
    public function definition(): array
    {
        return ['name'=>fake()->company(),'slug'=>fake()->unique()->slug(),'commission_percent'=>10,'status'=>'active'];
    }
}
