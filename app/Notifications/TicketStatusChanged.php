<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketStatusChanged extends TicketNotification
{
    public function __construct(Ticket $ticket, public User $actor, public ?string $note = null)
    {
        parent::__construct($ticket);
    }

    protected function subject(): string
    {
        return match ($this->ticket->status) {
            TicketStatus::Selesai => 'Tiket selesai, mohon konfirmasi',
            TicketStatus::MenungguPengguna => 'Teknisi menunggu jawaban Anda',
            default => "Status tiket menjadi {$this->ticket->status->label()}",
        };
    }

    protected function message(): string
    {
        return "{$this->actor->name} mengubah status tiket \"{$this->ticket->title}\" menjadi {$this->ticket->status->label()}.";
    }

    protected function details(): array
    {
        $lines = $this->note ? ["Catatan: {$this->note}"] : [];

        if ($this->ticket->status === TicketStatus::Selesai) {
            $lines[] = 'Jika masalah sudah teratasi, tutup tiket. Jika belum, buka kembali tiket dari halaman tiket.';
        }

        return $lines;
    }
}
