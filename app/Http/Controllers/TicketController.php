<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in([...array_column(TicketStatus::cases(), 'value'), 'open'])],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'category' => ['nullable', 'integer'],
            'assignee' => ['nullable', 'string'],
            'overdue' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['newest', 'due'])],
        ]);

        $tickets = Ticket::query()
            ->visibleTo($user)
            ->with('requester', 'assignee', 'category')
            ->when($filters['q'] ?? null, function (Builder $query, string $q) {
                $query->where(fn (Builder $w) => $w
                    ->where('code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%"));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $status === 'open'
                ? $query->open()
                : $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($filters['category'] ?? null, fn (Builder $query, int $category) => $query->where('category_id', $category))
            ->when($user->isAdmin() ? ($filters['assignee'] ?? null) : null, fn (Builder $query, string $assignee) => $assignee === 'none'
                ? $query->whereNull('assignee_id')
                : $query->where('assignee_id', (int) $assignee))
            ->when($request->boolean('overdue'), fn (Builder $query) => $query->overdue())
            ->when(($filters['sort'] ?? 'newest') === 'due', fn (Builder $query) => $query->orderBy('due_at'), fn (Builder $query) => $query->latest()->latest('id'))
            ->paginate(15)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'categories' => Category::orderBy('name')->get(),
            'technicians' => $user->isAdmin() ? User::availableTechnicians()->get() : collect(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('tickets.create', [
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreTicketRequest $request, TicketWorkflow $workflow): RedirectResponse
    {
        $ticket = $workflow->create(
            $request->user(),
            $request->safe()->except('attachments'),
            $request->file('attachments', []),
        );

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->code} berhasil dibuat. Tim IT akan segera menindaklanjuti.");
    }

    public function show(Request $request, Ticket $ticket, TicketWorkflow $workflow): View
    {
        $this->authorize('view', $ticket);

        $user = $request->user();
        $canSeeInternal = $user->can('viewInternalNotes', $ticket);

        $ticket->load([
            'requester', 'assignee', 'category',
            'attachments' => fn ($q) => $q->whereNull('comment_id'),
            'comments' => fn ($q) => $q->when(! $canSeeInternal, fn ($q) => $q->where('is_internal', false)),
            'comments.author',
            'comments.attachments',
            'activities.user',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
            'canSeeInternal' => $canSeeInternal,
            'transitions' => $workflow->allowedTransitions($ticket, $user),
            'technicians' => $user->can('assign', $ticket) ? User::availableTechnicians()->get() : collect(),
        ]);
    }
}
