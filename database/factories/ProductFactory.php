<?php
namespace Database\Factories;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;
    public function definition(): array
    {
        return ['title'=>fake()->words(3,true),'slug'=>fake()->unique()->slug(),'price'=>fake()->numberBetween(10000,5000000),'stock'=>fake()->numberBetween(0,100),'is_published'=>true];
    }
}
