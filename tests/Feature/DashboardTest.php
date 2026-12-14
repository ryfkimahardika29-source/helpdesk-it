<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_calculates_sla_metrics(): void
    {
        $this->freezeSecond();
        $admin = $this->admin();
        $technician = $this->technician();
        $employee = $this->employee();

        // Dua tiket selesai: satu tepat waktu (2 jam), satu terlambat (6 jam).
        $this->ticketFor($employee, $technician, TicketStatus::Ditutup, [
            'created_at' => now()->subHours(10), 'due_at' => now()->subHours(6), 'resolved_at' => now()->subHours(8),
        ]);
        $this->ticketFor($employee, $technician, TicketStatus::Ditutup, [
            'created_at' => now()->subHours(10), 'due_at' => now()->subHours(6), 'resolved_at' => now()->subHours(4),
        ]);
        $this->ticketFor($employee, attributes: ['due_at' => now()->subHour()]);
        $this->ticketFor($employee, $technician, TicketStatus::Diproses, ['due_at' => now()->addHours(3)]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard.admin')
            ->assertViewHas('openCount', 2)
            ->assertViewHas('unassignedCount', 1)
            ->assertViewHas('overdueCount', 1)
            ->assertViewHas('slaCompliance', 50.0)
            ->assertViewHas('avgResolutionMinutes', 240)
            ->assertSee('4 jam');
    }

    public function test_technician_dashboard_shows_own_queue(): void
    {
        $technician = $this->technician();
        $this->ticketFor($this->employee(), $technician, TicketStatus::Diproses, ['title' => 'Antrean saya']);
        $this->ticketFor($this->employee(), $this->technician(), TicketStatus::Diproses, ['title' => 'Antrean orang lain']);

        $this->actingAs($technician)->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard.technician')
            ->assertSee('Antrean saya')
            ->assertDontSee('Antrean orang lain');
    }

    public function test_employee_dashboard_asks_for_confirmation(): void
    {
        $employee = $this->employee();
        $this->ticketFor($employee, $this->technician(), TicketStatus::Selesai, ['title' => 'Printer sudah diperbaiki', 'resolved_at' => now()]);

        $this->actingAs($employee)->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard.employee')
            ->assertSee('Perlu konfirmasi Anda')
            ->assertSee('Printer sudah diperbaiki');
    }

    public function test_every_page_renders_for_every_role(): void
    {
        $this->seed();

        foreach (['admin@helpdesk.test', 'budi@helpdesk.test', 'siti@helpdesk.test'] as $email) {
            $user = User::where('email', $email)->sole();
            $ticket = Ticket::visibleTo($user)->latest()->firstOrFail();

            foreach (['/dashboard', '/tickets', '/tickets?status=open&sort=due', '/tickets/create', route('tickets.show', $ticket), '/notifications', '/profile'] as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
    }
}
