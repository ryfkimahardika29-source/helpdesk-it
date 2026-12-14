<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_only_see_own_tickets(): void
    {
        $siti = $this->employee();
        $agus = $this->employee();
        $own = $this->ticketFor($siti, attributes: ['title' => 'Tiket milik Siti']);
        $other = $this->ticketFor($agus, attributes: ['title' => 'Tiket milik Agus']);

        $this->actingAs($siti)->get(route('tickets.show', $own))->assertOk();
        $this->actingAs($siti)->get(route('tickets.show', $other))->assertForbidden();

        $this->actingAs($siti)->get('/tickets')
            ->assertSee('Tiket milik Siti')
            ->assertDontSee('Tiket milik Agus');
    }

    public function test_technician_only_sees_assigned_tickets(): void
    {
        $budi = $this->technician();
        $andi = $this->technician();
        $mine = $this->ticketFor($this->employee(), $budi, TicketStatus::Diproses, ['title' => 'Tugas Budi']);
        $notMine = $this->ticketFor($this->employee(), $andi, TicketStatus::Diproses, ['title' => 'Tugas Andi']);
        $unassigned = $this->ticketFor($this->employee(), attributes: ['title' => 'Belum ada teknisi']);

        $this->actingAs($budi)->get(route('tickets.show', $mine))->assertOk();
        $this->actingAs($budi)->get(route('tickets.show', $notMine))->assertForbidden();
        $this->actingAs($budi)->get(route('tickets.show', $unassigned))->assertForbidden();

        $this->actingAs($budi)->get('/tickets')
            ->assertSee('Tugas Budi')
            ->assertDontSee('Tugas Andi')
            ->assertDontSee('Belum ada teknisi');
    }

    public function test_admin_sees_every_ticket(): void
    {
        $admin = $this->admin();
        $ticket = $this->ticketFor($this->employee(), attributes: ['title' => 'Tiket karyawan lain']);

        $this->actingAs($admin)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($admin)->get('/tickets')->assertSee('Tiket karyawan lain');
    }

    public function test_ticket_list_can_be_searched_and_filtered(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $printer = $this->ticketFor($employee, attributes: ['title' => 'Printer macet']);
        $this->ticketFor($employee, attributes: ['title' => 'Wi-Fi lambat']);
        $this->ticketFor($employee, attributes: ['title' => 'Laptop sudah beres', 'status' => TicketStatus::Ditutup]);
        $this->ticketFor($employee, attributes: ['title' => 'Monitor terlambat', 'due_at' => now()->subHour()]);

        $this->actingAs($admin)->get('/tickets?q=printer')
            ->assertSee('Printer macet')->assertDontSee('Wi-Fi lambat');

        $this->actingAs($admin)->get('/tickets?q='.$printer->code)
            ->assertSee('Printer macet')->assertDontSee('Wi-Fi lambat');

        $this->actingAs($admin)->get('/tickets?status=open')
            ->assertSee('Wi-Fi lambat')->assertDontSee('Laptop sudah beres');

        $this->actingAs($admin)->get('/tickets?overdue=1')
            ->assertSee('Monitor terlambat')->assertDontSee('Printer macet');
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get('/tickets?status=hacked')
            ->assertSessionHasErrors('status');
    }
}
