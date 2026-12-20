<?php
namespace Database\Factories;
use App\Models\SecurityEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<SecurityEvent> */
class SecurityEventFactory extends Factory
{
    protected $model = SecurityEvent::class;
    public function definition(): array
    {
        return ['type'=>'test.event','severity'=>'warning','ip_address'=>'127.0.0.1'];
    }
}
