<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\TicketComment;
use Illuminate\Support\Str;

class TicketCommented extends TicketNotification
{
    public function __construct(Ticket $ticket, public TicketComment $comment)
    {
        parent::__construct($ticket);
    }

    protected function subject(): string
    {
        return $this->comment->is_internal ? 'Catatan internal baru' : 'Komentar baru';
    }

    protected function message(): string
    {
        $kind = $this->comment->is_internal ? 'catatan internal' : 'komentar';

        return "{$this->comment->author->name} menambahkan {$kind} di tiket \"{$this->ticket->title}\".";
    }

    protected function details(): array
    {
        return ['"'.Str::limit($this->comment->body, 300).'"'];
    }
}
