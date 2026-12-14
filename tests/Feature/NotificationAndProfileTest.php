<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\User;
use App\Notifications\TicketAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificationAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_notification_marks_it_read_and_opens_ticket(): void
    {
        $technician = $this->technician();
        $ticket = $this->ticketFor($this->employee(), $technician, TicketStatus::Ditugaskan);
        $technician->notifyNow(new TicketAssigned($ticket), ['database']);
        $notification = $technician->notifications()->sole();

        $this->actingAs($technician)->get('/dashboard')->assertSee('Notifikasi');

        $this->actingAs($technician)
            ->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_cannot_open_someone_elses_notification(): void
    {
        $technician = $this->technician();
        $ticket = $this->ticketFor($this->employee(), $technician, TicketStatus::Ditugaskan);
        $technician->notifyNow(new TicketAssigned($ticket), ['database']);

        $this->actingAs($this->employee())
            ->get(route('notifications.open', $technician->notifications()->sole()->id))
            ->assertNotFound();
    }

    public function test_user_changes_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'salah',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }
}
