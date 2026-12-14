<?php

namespace App\Notifications;

class TicketSlaBreached extends TicketNotification
{
    protected function subject(): string
    {
        return 'Tiket melewati batas waktu SLA';
    }

    protected function message(): string
    {
        return "Tiket \"{$this->ticket->title}\" belum selesai dan sudah melewati batas waktu {$this->ticket->due_at->translatedFormat('d M Y H:i')}.";
    }

    protected function details(): array
    {
        return [
            "Prioritas: {$this->ticket->priority->label()}",
            'Teknisi: '.($this->ticket->assignee?->name ?? 'belum ditugaskan'),
        ];
    }
}
