<?php

namespace Tests\Unit;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Support\Duration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    public function test_closed_ticket_cannot_move_anywhere(): void
    {
        $this->assertSame([], TicketStatus::Ditutup->transitions());
    }

    public function test_new_ticket_can_only_be_closed_through_status_change(): void
    {
        // Baru -> Ditugaskan hanya lewat penugasan teknisi.
        $this->assertFalse(TicketStatus::Baru->canTransitionTo(TicketStatus::Ditugaskan));
        $this->assertFalse(TicketStatus::Baru->canTransitionTo(TicketStatus::Selesai));
        $this->assertTrue(TicketStatus::Baru->canTransitionTo(TicketStatus::Ditutup));
    }

    public function test_resolved_ticket_can_be_reopened_or_closed(): void
    {
        $this->assertTrue(TicketStatus::Selesai->canTransitionTo(TicketStatus::Diproses));
        $this->assertTrue(TicketStatus::Selesai->canTransitionTo(TicketStatus::Ditutup));
    }

    public function test_open_statuses_exclude_resolved_and_closed(): void
    {
        $open = TicketStatus::openStatuses();

        $this->assertCount(4, $open);
        $this->assertNotContains(TicketStatus::Selesai, $open);
        $this->assertNotContains(TicketStatus::Ditutup, $open);
    }

    public function test_higher_priority_has_shorter_sla(): void
    {
        $hours = array_map(fn (TicketPriority $p) => $p->slaHours(), TicketPriority::cases());

        $this->assertSame([72, 24, 8, 4], $hours);
    }

    #[DataProvider('durations')]
    public function test_duration_is_human_readable(?int $minutes, string $expected): void
    {
        $this->assertSame($expected, Duration::human($minutes));
    }

    public static function durations(): array
    {
        return [
            [null, '–'],
            [40, '40 menit'],
            [60, '1 jam'],
            [135, '2 jam 15 menit'],
            [1440, '1 hari'],
            [1570, '1 hari 2 jam'],
        ];
    }
}
