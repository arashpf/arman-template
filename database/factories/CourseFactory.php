<?php
namespace Database\Factories;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    protected $model = Course::class;
    public function definition(): array
    {
        return ['title'=>fake()->sentence(3),'slug'=>fake()->unique()->slug(),'is_published'=>true,'price'=>0];
    }
}
