<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Dasar semua notifikasi tiket: dikirim lewat email dan disimpan
 * di database untuk ditampilkan di halaman Notifikasi.
 */
abstract class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Ticket $ticket) {}

    abstract protected function subject(): string;

    abstract protected function message(): string;

    /**
     * @return list<string>
     */
    protected function details(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("[{$this->ticket->code}] {$this->subject()}")
            ->greeting("Halo, {$notifiable->name}")
            ->line($this->message());

        foreach ($this->details() as $line) {
            $mail->line($line);
        }

        return $mail
            ->action('Buka tiket', route('tickets.show', $this->ticket))
            ->salutation('Helpdesk IT');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'code' => $this->ticket->code,
            'title' => $this->ticket->title,
            'message' => $this->message(),
        ];
    }
}
