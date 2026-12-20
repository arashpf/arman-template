<?php
namespace Database\Factories;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Property> */
class PropertyFactory extends Factory
{
    protected $model = Property::class;
    public function definition(): array
    {
        return ['title'=>fake()->sentence(3),'slug'=>fake()->unique()->slug(),'deal_type'=>'sale','property_type'=>'apartment','price'=>1000000000,'city'=>'تهران','area'=>90,'rooms'=>2,'status'=>'published'];
    }
}
