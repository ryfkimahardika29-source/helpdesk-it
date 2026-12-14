<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Support\DemoData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.demo' => true]);
    }

    public function test_demo_banner_is_shown_on_every_page(): void
    {
        $this->actingAs($this->employee())
            ->get('/dashboard')
            ->assertSee('Mode demo.')
            ->assertSee('setiap 2 jam');
    }

    public function test_demo_account_password_cannot_be_changed(): void
    {
        $user = User::factory()->create(['email' => 'siti@helpdesk.test']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'rahasiaBaru123',
                'password_confirmation' => 'rahasiaBaru123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('password', 'current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_admin_cannot_edit_demo_accounts_but_can_edit_new_ones(): void
    {
        $admin = $this->admin();
        $demo = User::factory()->technician()->create(['email' => 'budi@helpdesk.test']);
        $created = User::factory()->create(['email' => 'pengunjung@contoh.id']);

        $this->actingAs($admin)
            ->from(route('admin.users.edit', $demo))
            ->put(route('admin.users.update', $demo), [
                'name' => 'Diganti',
                'email' => 'budi@helpdesk.test',
                'role' => 'teknisi',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.users.edit', $demo))
            ->assertSessionHas('error');

        $this->assertTrue($demo->fresh()->is_active);
        $this->assertNotSame('Diganti', $demo->fresh()->name);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $created), [
                'name' => 'Pengunjung Baru',
                'email' => 'pengunjung@contoh.id',
                'role' => 'karyawan',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Pengunjung Baru', $created->fresh()->name);
    }

    public function test_demo_accounts_are_not_locked_outside_demo_mode(): void
    {
        config(['app.demo' => false]);

        $this->assertFalse(User::factory()->make(['email' => 'siti@helpdesk.test'])->isLockedDemoAccount());
    }

    public function test_shifting_moves_every_timestamp_and_renames_ticket_codes(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 23:00:00'));
        $technician = $this->technician();
        $ticket = $this->ticketFor($this->employee(), $technician, TicketStatus::Ditugaskan, [
            'due_at' => now()->addHours(8),
        ]);
        $technician->notifyNow(new TicketAssigned($ticket), ['database']);
        $oldCode = $ticket->code;
        $this->assertStringStartsWith('TKT-2611-', $oldCode);

        DemoData::shiftTimestamps(DB::connection(), 2 * 3600);

        $ticket->refresh();
        $this->assertSame('2026-12-01 01:00:00', $ticket->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 09:00:00', $ticket->due_at->format('Y-m-d H:i:s'));
        $this->assertNull($ticket->resolved_at);
        $this->assertStringStartsWith('TKT-2612-', $ticket->code);

        $notification = $technician->notifications()->sole();
        $this->assertSame($ticket->code, $notification->data['code']);
        $this->assertStringNotContainsString($oldCode, json_encode($notification->data));
    }

    public function test_reset_command_refuses_to_run_outside_demo_mode(): void
    {
        config(['app.demo' => false]);

        $this->artisan('demo:reset')->assertFailed();
        $this->artisan('demo:snapshot')->assertFailed();
    }
}
