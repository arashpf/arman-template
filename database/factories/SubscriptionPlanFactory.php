<?php
namespace Database\Factories;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<SubscriptionPlan> */
class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;
    public function definition(): array
    {
        return ['name'=>fake()->words(2,true),'slug'=>fake()->unique()->slug(),'price'=>100000,'interval_days'=>30,'is_active'=>true];
    }
}
