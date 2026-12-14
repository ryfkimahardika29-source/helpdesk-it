<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Notifications\TicketCommented;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommentAndAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_comment_notifies_technician(): void
    {
        Notification::fake();
        $employee = $this->employee();
        $technician = $this->technician();
        $ticket = $this->ticketFor($employee, $technician, TicketStatus::Diproses);

        $this->actingAs($employee)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'Sudah saya coba restart, masih sama.'])
            ->assertSessionHas('success');

        Notification::assertSentTo($technician, TicketCommented::class);
        Notification::assertNotSentTo($employee, TicketCommented::class);
    }

    public function test_internal_note_is_hidden_from_requester(): void
    {
        Notification::fake();
        $employee = $this->employee();
        $technician = $this->technician();
        $ticket = $this->ticketFor($employee, $technician, TicketStatus::Diproses);

        $this->actingAs($technician)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Unit ini sudah 3 kali rusak, usulkan ganti baru.',
            'is_internal' => 1,
        ]);

        $this->actingAs($technician)->get(route('tickets.show', $ticket))->assertSee('Unit ini sudah 3 kali rusak');
        $this->actingAs($employee)->get(route('tickets.show', $ticket))->assertDontSee('Unit ini sudah 3 kali rusak');
        Notification::assertNotSentTo($employee, TicketCommented::class);
    }

    public function test_employee_cannot_write_internal_note(): void
    {
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee, $this->technician(), TicketStatus::Diproses);

        $this->actingAs($employee)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'Rahasia', 'is_internal' => 1])
            ->assertForbidden();

        $this->assertSame(0, $ticket->comments()->count());
    }

    public function test_closed_ticket_cannot_be_commented(): void
    {
        $employee = $this->employee();
        $ticket = $this->ticketFor($employee, $this->technician(), TicketStatus::Ditutup);

        $this->actingAs($employee)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'Masih rusak'])
            ->assertForbidden();
    }

    public function test_attachment_download_follows_ticket_access(): void
    {
        Storage::fake('local');
        $employee = $this->employee();
        $technician = $this->technician();
        $ticket = $this->ticketFor($employee, $technician, TicketStatus::Diproses);

        $this->actingAs($employee)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Ini foto pesan errornya.',
            'attachments' => [UploadedFile::fake()->image('error.jpg')],
        ]);
        $attachment = $ticket->attachments()->sole();

        $this->actingAs($employee)->get(route('attachments.show', $attachment))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($technician)->get(route('attachments.show', $attachment))->assertOk();
        $this->actingAs($this->employee())->get(route('attachments.show', $attachment))->assertForbidden();
        $this->actingAs($this->technician())->get(route('attachments.show', $attachment))->assertForbidden();
    }

    public function test_attachment_on_internal_note_is_hidden_from_requester(): void
    {
        Storage::fake('local');
        $employee = $this->employee();
        $technician = $this->technician();
        $ticket = $this->ticketFor($employee, $technician, TicketStatus::Diproses);

        $this->actingAs($technician)->post(route('tickets.comments.store', $ticket), [
            'body' => 'Foto label garansi.',
            'is_internal' => 1,
            'attachments' => [UploadedFile::fake()->image('garansi.jpg')],
        ]);
        $attachment = $ticket->attachments()->sole();

        $this->actingAs($technician)->get(route('attachments.show', $attachment))->assertOk();
        $this->actingAs($employee)->get(route('attachments.show', $attachment))->assertForbidden();
    }
}
