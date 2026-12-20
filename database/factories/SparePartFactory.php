<?php
namespace Database\Factories;
use App\Models\SparePart;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<SparePart> */
class SparePartFactory extends Factory
{
    protected $model = SparePart::class;
    public function definition(): array
    {
        return ['sku'=>fake()->unique()->bothify('SP-####'),'name'=>fake()->words(2,true),'unit'=>'عدد','quantity'=>10,'min_quantity'=>2,'is_active'=>true];
    }
}
