<?php

namespace Tests;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function technician(): User
    {
        return User::factory()->technician()->create();
    }

    protected function employee(): User
    {
        return User::factory()->create();
    }

    /**
     * Tiket milik $requester yang sudah ditangani $technician dengan status tertentu.
     */
    protected function ticketFor(User $requester, ?User $technician = null, TicketStatus $status = TicketStatus::Baru, array $attributes = []): Ticket
    {
        return Ticket::factory()
            ->for($requester, 'requester')
            ->for(Category::factory())
            ->create([
                'assignee_id' => $technician?->id,
                'status' => $status,
                ...$attributes,
            ]);
    }
}
