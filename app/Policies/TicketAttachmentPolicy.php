<?php

namespace App\Policies;

use App\Models\TicketAttachment;
use App\Models\User;

class TicketAttachmentPolicy
{
    /**
     * Lampiran ikut aturan tiketnya. Lampiran pada catatan internal
     * tidak boleh diunduh oleh pelapor.
     */
    public function view(User $user, TicketAttachment $attachment): bool
    {
        $ticket = $attachment->ticket;

        if (! $user->can('view', $ticket)) {
            return false;
        }

        if ($attachment->comment?->is_internal) {
            return $user->can('viewInternalNotes', $ticket);
        }

        return true;
    }
}
