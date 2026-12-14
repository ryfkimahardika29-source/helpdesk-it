<?php

namespace App\Notifications;

class TicketAssigned extends TicketNotification
{
    protected function subject(): string
    {
        return 'Tiket ditugaskan kepada Anda';
    }

    protected function message(): string
    {
        return "Anda ditugaskan menangani tiket: {$this->ticket->title}";
    }

    protected function details(): array
    {
        return [
            "Pelapor: {$this->ticket->requester->name}".($this->ticket->location ? " ({$this->ticket->location})" : ''),
            "Prioritas: {$this->ticket->priority->label()}, selesaikan sebelum {$this->ticket->due_at->translatedFormat('d M Y H:i')}",
        ];
    }
}
