<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\TicketActivity;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_admin_assigns_ticket_to_technician(): void
    {
        $admin = $this->admin();
        $technician = $this->technician();
        $ticket = $this->ticketFor($this->employee());

        $this->actingAs($admin)
            ->patch(route('tickets.assign', $ticket), ['assignee_id' => $technician->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertTrue($ticket->assignee->is($technician));
        $this->assertSame(TicketStatus::Ditugaskan, $ticket->status);
        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $ticket->id, 'type' => TicketActivity::ASSIGNED, 'to_value' => $technician->name]);
        Notification::assertSentTo($technician, TicketAssigned::class);
    }

    public function test_only_admin_can_assign(): void
    {
        $technician = $this->technician();
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee);

        $this->actingAs($technician)->patch(route('tickets.assign', $ticket), ['assignee_id' => $technician->id])->assertForbidden();
        $this->actingAs($employee)->patch(route('tickets.assign', $ticket), ['assignee_id' => $technician->id])->assertForbidden();

        $this->assertNull($ticket->fresh()->assignee_id);
    }

    public function test_ticket_cannot_be_assigned_to_non_technician_or_inactive_technician(): void
    {
        $admin = $this->admin();
        $ticket = $this->ticketFor($this->employee());
        $inactive = User::factory()->technician()->inactive()->create();

        $this->actingAs($admin)->patch(route('tickets.assign', $ticket), ['assignee_id' => $this->employee()->id])->assertSessionHasErrors('assignee_id');
        $this->actingAs($admin)->patch(route('tickets.assign', $ticket), ['assignee_id' => $inactive->id])->assertSessionHasErrors('assignee_id');
    }

    public function test_technician_works_on_ticket_until_resolved(): void
    {
        $this->freezeSecond();
        $technician = $this->technician();
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee, $technician, TicketStatus::Ditugaskan);

        $this->actingAs($technician)->patch(route('tickets.status', $ticket), ['status' => 'diproses'])->assertSessionHas('success');
        $this->assertSame(TicketStatus::Diproses, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->first_response_at);

        $this->actingAs($technician)->patch(route('tickets.status', $ticket), [
            'status' => 'selesai',
            'note' => 'Roller printer sudah dibersihkan.',
        ])->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Selesai, $ticket->status);
        $this->assertTrue($ticket->resolved_at->equalTo(now()));
        $this->assertDatabaseHas('ticket_comments', ['ticket_id' => $ticket->id, 'body' => 'Roller printer sudah dibersihkan.', 'is_internal' => false]);
        Notification::assertSentTo($employee, TicketStatusChanged::class);
    }

    public function test_invalid_transition_is_forbidden(): void
    {
        $technician = $this->technician();
        $ticket = $this->ticketFor($this->employee(), $technician, TicketStatus::Ditugaskan);

        // Ditugaskan tidak bisa langsung Ditutup.
        $this->actingAs($technician)->patch(route('tickets.status', $ticket), ['status' => 'ditutup'])->assertForbidden();

        $this->assertSame(TicketStatus::Ditugaskan, $ticket->fresh()->status);
    }

    public function test_technician_cannot_close_ticket_on_behalf_of_requester(): void
    {
        $technician = $this->technician();
        $ticket = $this->ticketFor($this->employee(), $technician, TicketStatus::Selesai, ['resolved_at' => now()]);

        $this->actingAs($technician)->patch(route('tickets.status', $ticket), ['status' => 'ditutup'])->assertForbidden();
    }

    public function test_technician_cannot_touch_ticket_assigned_to_someone_else(): void
    {
        $ticket = $this->ticketFor($this->employee(), $this->technician(), TicketStatus::Ditugaskan);

        $this->actingAs($this->technician())->patch(route('tickets.status', $ticket), ['status' => 'diproses'])->assertForbidden();
    }

    public function test_requester_confirms_and_closes_resolved_ticket(): void
    {
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee, $this->technician(), TicketStatus::Selesai, ['resolved_at' => now()]);

        $this->actingAs($employee)->patch(route('tickets.status', $ticket), ['status' => 'ditutup'])->assertSessionHas('success');

        $this->assertSame(TicketStatus::Ditutup, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->closed_at);
    }

    public function test_requester_must_explain_when_reopening(): void
    {
        $employee = $this->employee();
        $technician = $this->technician();
        $ticket = $this->ticketFor($employee, $technician, TicketStatus::Selesai, ['resolved_at' => now()]);

        $this->actingAs($employee)->patch(route('tickets.status', $ticket), ['status' => 'diproses'])->assertSessionHasErrors('note');
        $this->assertSame(TicketStatus::Selesai, $ticket->fresh()->status);

        $this->actingAs($employee)->patch(route('tickets.status', $ticket), ['status' => 'diproses', 'note' => 'Masih macet di halaman 3.']);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Diproses, $ticket->status);
        $this->assertNull($ticket->resolved_at);
        Notification::assertSentTo($technician, TicketStatusChanged::class);
    }

    public function test_requester_cannot_resolve_own_ticket(): void
    {
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee, $this->technician(), TicketStatus::Diproses);

        $this->actingAs($employee)->patch(route('tickets.status', $ticket), ['status' => 'selesai'])->assertForbidden();
    }

    public function test_requester_reply_moves_waiting_ticket_back_to_in_progress(): void
    {
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee, $this->technician(), TicketStatus::MenungguPengguna);

        $this->actingAs($employee)->post(route('tickets.comments.store', $ticket), ['body' => 'Pesan errornya "access denied".']);

        $this->assertSame(TicketStatus::Diproses, $ticket->fresh()->status);
    }

    public function test_changing_priority_recalculates_due_date(): void
    {
        $this->freezeSecond();
        $admin = $this->admin();
        $ticket = $this->ticketFor($this->employee(), attributes: ['priority' => TicketPriority::Rendah, 'due_at' => now()->addHours(72)]);

        $this->actingAs($admin)->patch(route('tickets.priority', $ticket), ['priority' => 'kritis'])->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame(TicketPriority::Kritis, $ticket->priority);
        $this->assertTrue($ticket->due_at->equalTo($ticket->created_at->copy()->addHours(4)));
        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $ticket->id, 'type' => TicketActivity::PRIORITY_CHANGED, 'from_value' => 'rendah', 'to_value' => 'kritis']);
    }

    public function test_employee_cannot_change_priority(): void
    {
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee);

        $this->actingAs($employee)->patch(route('tickets.priority', $ticket), ['priority' => 'kritis'])->assertForbidden();
    }
}
