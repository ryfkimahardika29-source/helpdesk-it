<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Services\TicketWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketPriorityController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, TicketWorkflow $workflow): RedirectResponse
    {
        $this->authorize('changePriority', $ticket);

        $data = $request->validate([
            'priority' => ['required', Rule::enum(TicketPriority::class)],
        ], [], ['priority' => 'prioritas']);

        $workflow->changePriority($ticket, TicketPriority::from($data['priority']), $request->user());

        return back()->with('success', "Prioritas diubah. Batas waktu baru: {$ticket->due_at->translatedFormat('d M Y H:i')}.");
    }
}
