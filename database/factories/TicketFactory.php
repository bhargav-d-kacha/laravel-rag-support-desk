<?php

namespace Database\Factories;

use App\Enums\AiStatus;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'subject' => fake()->sentence(),
            'status' => TicketStatus::Open,
            'priority' => Priority::Normal,
            'ai_status' => AiStatus::NoAnswer,
            'due_at' => now()->addDay(),
        ];
    }
}
