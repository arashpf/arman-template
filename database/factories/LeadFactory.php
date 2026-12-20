<?php
namespace Database\Factories;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    protected $model = Lead::class;
    public function definition(): array
    {
        return ['name'=>fake()->name(),'phone'=>'09'.fake()->numerify('#########'),'source'=>'test','type'=>'contact','status'=>'new'];
    }
}
