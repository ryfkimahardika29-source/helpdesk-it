<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TicketStatusController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, TicketWorkflow $workflow): RedirectResponse
    {
        $this->authorize('view', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [], ['status' => 'status', 'note' => 'catatan']);

        $to = TicketStatus::from($data['status']);

        // Pelapor yang membuka kembali tiket wajib menjelaskan apa yang masih bermasalah.
        $reopening = $ticket->status === TicketStatus::Selesai && $to === TicketStatus::Diproses;
        if ($reopening && $request->user()->is($ticket->requester) && blank($data['note'] ?? null)) {
            throw ValidationException::withMessages([
                'note' => 'Jelaskan apa yang masih bermasalah supaya teknisi bisa menindaklanjuti.',
            ]);
        }

        // Melempar AuthorizationException (403) jika perpindahan status tidak diizinkan.
        $workflow->changeStatus($ticket, $to, $request->user(), $data['note'] ?? null);

        $message = match ($to) {
            TicketStatus::Ditutup => 'Tiket ditutup. Terima kasih atas konfirmasinya.',
            TicketStatus::Diproses => $request->user()->is($ticket->requester)
                ? 'Tiket dibuka kembali dan dikembalikan ke teknisi.'
                : 'Status tiket menjadi Diproses.',
            default => "Status tiket menjadi {$to->label()}.",
        };

        return back()->with('success', $message);
    }
}
