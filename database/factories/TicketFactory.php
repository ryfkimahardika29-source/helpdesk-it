<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        $priority = fake()->randomElement(TicketPriority::cases());

        return [
            'requester_id' => User::factory(),
            'category_id' => Category::factory(),
            'assignee_id' => null,
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'location' => 'Lantai '.fake()->numberBetween(1, 4),
            'priority' => $priority,
            'status' => TicketStatus::Baru,
            'due_at' => now()->addHours($priority->slaHours()),
        ];
    }

    public function priority(TicketPriority $priority): static
    {
        return $this->state(fn () => [
            'priority' => $priority,
            'due_at' => now()->addHours($priority->slaHours()),
        ]);
    }

    public function assignedTo(User $technician, TicketStatus $status = TicketStatus::Ditugaskan): static
    {
        return $this->state(fn () => ['assignee_id' => $technician->id, 'status' => $status]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => ['due_at' => now()->subHour()]);
    }

    public function resolved(bool $onTime = true): static
    {
        return $this->state(function (array $attributes) use ($onTime) {
            $due = $attributes['due_at'];

            return [
                'status' => TicketStatus::Selesai,
                'resolved_at' => $onTime ? $due->copy()->subHour() : $due->copy()->addHour(),
            ];
        });
    }
}
