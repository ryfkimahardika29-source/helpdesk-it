<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\TicketActivity;
use App\Notifications\TicketSlaBreached;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SlaTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_tickets_are_flagged_once(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $technician = $this->technician();
        $overdue = $this->ticketFor($this->employee(), $technician, TicketStatus::Diproses, ['due_at' => now()->subMinutes(5)]);
        $onTrack = $this->ticketFor($this->employee(), $technician, TicketStatus::Diproses, ['due_at' => now()->addHour()]);
        $resolvedLate = $this->ticketFor($this->employee(), $technician, TicketStatus::Selesai, ['due_at' => now()->subDay(), 'resolved_at' => now()]);

        $this->artisan('tickets:check-sla')->expectsOutputToContain('1 tiket')->assertSuccessful();

        $this->assertNotNull($overdue->fresh()->sla_breach_notified_at);
        $this->assertNull($onTrack->fresh()->sla_breach_notified_at);
        $this->assertNull($resolvedLate->fresh()->sla_breach_notified_at);
        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $overdue->id, 'type' => TicketActivity::SLA_BREACHED]);
        Notification::assertSentToTimes($admin, TicketSlaBreached::class, 1);
        Notification::assertSentToTimes($technician, TicketSlaBreached::class, 1);

        // Jalan lagi: tidak ada peringatan ganda.
        $this->artisan('tickets:check-sla')->expectsOutputToContain('0 tiket')->assertSuccessful();
        Notification::assertSentToTimes($admin, TicketSlaBreached::class, 1);
    }

    public function test_sla_check_is_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command ?? '', 'tickets:check-sla'));

        $this->assertCount(1, $events);
        $this->assertSame('*/15 * * * *', $events->first()->expression);
    }
}
