<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketAssignmentController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, TicketWorkflow $workflow): RedirectResponse
    {
        $this->authorize('assign', $ticket);

        $data = $request->validate([
            'assignee_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::Teknisi->value)->where('is_active', true),
            ],
        ], [], ['assignee_id' => 'teknisi']);

        $technician = User::findOrFail($data['assignee_id']);
        $workflow->assign($ticket, $technician, $request->user());

        return back()->with('success', "Tiket ditugaskan ke {$technician->name}.");
    }
}
