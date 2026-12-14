<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin()
            || $ticket->requester_id === $user->id
            || $ticket->assignee_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Tiket yang sudah ditutup tidak bisa dikomentari lagi; buat tiket baru.
     */
    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== TicketStatus::Ditutup;
    }

    /**
     * Catatan internal hanya untuk staf IT yang menangani tiket.
     */
    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() && $this->view($user, $ticket);
    }

    public function viewInternalNotes(User $user, Ticket $ticket): bool
    {
        return $this->addInternalNote($user, $ticket);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && $ticket->status->isOpen();
    }

    public function changePriority(User $user, Ticket $ticket): bool
    {
        return $ticket->status->isOpen()
            && ($user->isAdmin() || ($user->isTechnician() && $ticket->assignee_id === $user->id));
    }
}
