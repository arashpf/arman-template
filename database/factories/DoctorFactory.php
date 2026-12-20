<?php
namespace Database\Factories;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Doctor> */
class DoctorFactory extends Factory
{
    protected $model = Doctor::class;
    public function definition(): array
    {
        return ['name'=>fake()->name(),'slug'=>fake()->unique()->slug(),'specialty'=>'عمومی','is_active'=>true];
    }
}
