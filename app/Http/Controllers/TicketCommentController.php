<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttachmentRules;
use App\Models\Ticket;
use App\Services\TicketWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketCommentController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, TicketWorkflow $workflow): RedirectResponse
    {
        $this->authorize('comment', $ticket);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => AttachmentRules::rules(),
        ], [], ['body' => 'komentar', 'attachments' => 'lampiran', 'attachments.*' => 'lampiran']);

        $internal = $request->boolean('is_internal');

        if ($internal) {
            $this->authorize('addInternalNote', $ticket);
        }

        $workflow->addComment($ticket, $request->user(), $data['body'], $internal, $request->file('attachments', []));

        return back()->with('success', $internal ? 'Catatan internal disimpan.' : 'Komentar terkirim.');
    }
}
