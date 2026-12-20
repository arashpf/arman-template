<?php
namespace Database\Factories;
use App\Models\LearningPath;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<LearningPath> */
class LearningPathFactory extends Factory
{
    protected $model = LearningPath::class;
    public function definition(): array
    {
        return ['title'=>fake()->sentence(3),'slug'=>fake()->unique()->slug(),'course_ids'=>[],'is_published'=>true];
    }
}
