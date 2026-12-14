<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Notifications\TicketCreated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketCreationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Printer lantai 2 tidak bisa mencetak',
            'category_id' => Category::factory()->create()->id,
            'priority' => TicketPriority::Tinggi->value,
            'location' => 'Lantai 2',
            'description' => 'Printer menampilkan pesan paper jam padahal tidak ada kertas tersangkut.',
            ...$overrides,
        ];
    }

    public function test_employee_can_create_a_ticket(): void
    {
        Notification::fake();
        $this->freezeSecond();
        $admin = $this->admin();
        $employee = $this->employee();

        $response = $this->actingAs($employee)->post('/tickets', $this->payload());

        $ticket = Ticket::sole();
        $response->assertRedirect(route('tickets.show', $ticket))->assertSessionHas('success');

        $this->assertMatchesRegularExpression('/^TKT-\d{4}-\d{4}$/', $ticket->code);
        $this->assertSame(TicketStatus::Baru, $ticket->status);
        $this->assertTrue($ticket->requester->is($employee));
        $this->assertTrue($ticket->due_at->equalTo(now()->addHours(8)), 'Prioritas tinggi harus punya SLA 8 jam');
        $this->assertDatabaseHas('ticket_activities', ['ticket_id' => $ticket->id, 'type' => TicketActivity::CREATED]);

        Notification::assertSentTo($admin, TicketCreated::class);
        Notification::assertNotSentTo($employee, TicketCreated::class);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->employee())
            ->post('/tickets', [])
            ->assertSessionHasErrors(['title', 'category_id', 'priority', 'description']);

        $this->assertSame(0, Ticket::count());
    }

    public function test_inactive_category_cannot_be_used(): void
    {
        $category = Category::factory()->create(['is_active' => false]);

        $this->actingAs($this->employee())
            ->post('/tickets', $this->payload(['category_id' => $category->id]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_attachments_are_stored_privately(): void
    {
        Storage::fake('local');

        $this->actingAs($this->employee())->post('/tickets', $this->payload([
            'attachments' => [
                UploadedFile::fake()->image('error.png', 800, 600),
                UploadedFile::fake()->create('nota.pdf', 300, 'application/pdf'),
            ],
        ]))->assertSessionHasNoErrors();

        $ticket = Ticket::sole();
        $this->assertCount(2, $ticket->attachments);
        foreach ($ticket->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->path);
            $this->assertStringStartsWith("tickets/{$ticket->id}/", $attachment->path);
        }
    }

    public function test_dangerous_or_large_attachments_are_rejected(): void
    {
        Storage::fake('local');
        $employee = $this->employee();

        $this->actingAs($employee)->post('/tickets', $this->payload([
            'attachments' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
        ]))->assertSessionHasErrors('attachments.0');

        $this->actingAs($employee)->post('/tickets', $this->payload([
            'attachments' => [UploadedFile::fake()->image('besar.jpg')->size(3000)],
        ]))->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, Ticket::count());
    }

    public function test_telegram_group_is_notified_when_configured(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        config(['services.telegram.bot_token' => '123:abc', 'services.telegram.chat_id' => '-100200']);

        $this->actingAs($this->employee())->post('/tickets', $this->payload());

        $ticket = Ticket::sole();
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.telegram.org/bot123:abc/sendMessage'
            && $request['chat_id'] === '-100200'
            && str_contains($request['text'], $ticket->code)
            && str_contains($request['text'], 'Printer lantai 2 tidak bisa mencetak'));
    }

    public function test_telegram_is_skipped_when_not_configured(): void
    {
        Http::fake();

        $this->actingAs($this->employee())->post('/tickets', $this->payload())->assertRedirect();

        Http::assertNothingSent();
    }

    public function test_telegram_failure_does_not_break_ticket_creation(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 500)]);
        config(['services.telegram.bot_token' => '123:abc', 'services.telegram.chat_id' => '-100200']);

        $this->actingAs($this->employee())->post('/tickets', $this->payload())->assertRedirect();

        $this->assertSame(1, Ticket::count());
    }
}
