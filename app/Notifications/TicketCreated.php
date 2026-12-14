<?php

namespace App\Notifications;

class TicketCreated extends TicketNotification
{
    protected function subject(): string
    {
        return 'Tiket baru menunggu penugasan';
    }

    protected function message(): string
    {
        return "{$this->ticket->requester->name} membuat tiket baru: {$this->ticket->title}";
    }

    protected function details(): array
    {
        return [
            "Kategori: {$this->ticket->category->name}",
            "Prioritas: {$this->ticket->priority->label()} (batas waktu {$this->ticket->due_at->translatedFormat('d M Y H:i')})",
        ];
    }
}
