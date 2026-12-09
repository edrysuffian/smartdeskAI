<?php

namespace Database\Factories;

use App\Enums\AiStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'reference' => sprintf('SD-%06d', fake()->unique()->numberBetween(1, 999999)),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'subject' => fake()->sentence(6),
            'message' => fake()->paragraphs(2, true),
            'status' => TicketStatus::New,
            'ai_status' => AiStatus::Pending,
        ];
    }
}
