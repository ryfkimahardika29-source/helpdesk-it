<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return match ($user->role) {
            Role::Admin => $this->admin(),
            Role::Teknisi => $this->technician($user),
            Role::Karyawan => $this->employee($user),
        };
    }

    private function admin(): View
    {
        $since = now()->subDays(30);

        $statusCounts = Ticket::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $resolved = Ticket::query()
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '>=', $since)
            ->get(['id', 'created_at', 'resolved_at', 'due_at']);

        $categories = Category::query()
            ->withCount([
                'tickets as open_count' => fn (Builder $q) => $q->open(),
                'tickets as recent_count' => fn (Builder $q) => $q->where('created_at', '>=', $since),
            ])
            ->orderByDesc('recent_count')
            ->get();

        $technicians = User::availableTechnicians()
            ->withCount(['assignedTickets as overdue_count' => fn (Builder $q) => $q->overdue()])
            ->get();

        return view('dashboard.admin', [
            'statusCounts' => $statusCounts,
            'openCount' => Ticket::open()->count(),
            'unassignedCount' => Ticket::where('status', TicketStatus::Baru)->count(),
            'overdueCount' => Ticket::overdue()->count(),
            'avgResolutionMinutes' => $resolved->isEmpty() ? null : (int) round($resolved->avg(fn (Ticket $t) => $t->resolutionMinutes())),
            'slaCompliance' => $resolved->isEmpty() ? null : round($resolved->filter(fn (Ticket $t) => $t->metSla())->count() / $resolved->count() * 100),
            'resolvedCount' => $resolved->count(),
            'categories' => $categories,
            'technicians' => $technicians,
            'overdueTickets' => Ticket::overdue()->with('assignee', 'category')->orderBy('due_at')->limit(5)->get(),
            'unassignedTickets' => Ticket::where('status', TicketStatus::Baru)->with('requester', 'category')->orderBy('due_at')->limit(5)->get(),
        ]);
    }

    private function technician(User $user): View
    {
        $mine = Ticket::where('assignee_id', $user->id);

        return view('dashboard.technician', [
            'openCount' => (clone $mine)->open()->count(),
            'overdueCount' => (clone $mine)->overdue()->count(),
            'waitingCount' => (clone $mine)->where('status', TicketStatus::MenungguPengguna)->count(),
            'resolvedThisMonth' => (clone $mine)->where('resolved_at', '>=', now()->startOfMonth())->count(),
            'queue' => (clone $mine)->open()->with('requester', 'category')->orderBy('due_at')->limit(10)->get(),
        ]);
    }

    private function employee(User $user): View
    {
        $mine = Ticket::where('requester_id', $user->id);

        return view('dashboard.employee', [
            'openCount' => (clone $mine)->open()->count(),
            'toConfirm' => (clone $mine)->where('status', TicketStatus::Selesai)->with('assignee')->latest('resolved_at')->get(),
            'recent' => (clone $mine)->with('assignee', 'category')->latest()->limit(8)->get(),
        ]);
    }
}
