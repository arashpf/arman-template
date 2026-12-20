<?php
namespace Database\Factories;
use App\Models\KitchenTicket;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<KitchenTicket> */
class KitchenTicketFactory extends Factory
{
    protected $model = KitchenTicket::class;
    public function definition(): array
    {
        return ['number'=>'K'.fake()->unique()->numerify('####'),'station'=>'kitchen','status'=>'queued','items_snapshot'=>[],'queued_at'=>now()];
    }
}
