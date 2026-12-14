<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Jobs\SendTelegramMessage;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketComment;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCommented;
use App\Notifications\TicketCreated;
use App\Notifications\TicketSlaBreached;
use App\Notifications\TicketStatusChanged;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Semua perubahan pada tiket lewat kelas ini, supaya aturan alur status,
 * riwayat (audit trail), dan notifikasi selalu konsisten.
 */
class TicketWorkflow
{
    /**
     * @param  array{title: string, description: string, category_id: int, priority: string, location?: ?string}  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function create(User $requester, array $data, array $files = []): Ticket
    {
        $priority = TicketPriority::from($data['priority']);

        $ticket = DB::transaction(function () use ($requester, $data, $files, $priority) {
            $ticket = Ticket::create([
                'requester_id' => $requester->id,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'] ?? null,
                'priority' => $priority,
                'status' => TicketStatus::Baru,
                'due_at' => now()->addHours($priority->slaHours()),
            ]);

            $this->storeAttachments($ticket, $requester, $files);
            $this->log($ticket, $requester, TicketActivity::CREATED);

            return $ticket;
        });

        $ticket->load('requester', 'category');

        $admins = User::active()->where('role', Role::Admin)->whereKeyNot($requester->id)->get();
        Notification::send($admins, new TicketCreated($ticket));

        $this->telegram(sprintf(
            "🆕 <b>Tiket baru %s</b> (%s)\n%s\nPelapor: %s\nKategori: %s",
            $ticket->code,
            $priority->label(),
            e($ticket->title),
            e($requester->name),
            e($ticket->category->name),
        ), $ticket);

        return $ticket;
    }

    public function assign(Ticket $ticket, User $technician, User $by): void
    {
        if (! $technician->isTechnician() || ! $technician->is_active) {
            throw new \InvalidArgumentException('Tiket hanya bisa ditugaskan ke teknisi yang aktif.');
        }

        if ($ticket->assignee_id === $technician->id) {
            return;
        }

        $previous = $ticket->assignee;

        DB::transaction(function () use ($ticket, $technician, $by, $previous) {
            $ticket->assignee()->associate($technician);
            $this->log($ticket, $by, TicketActivity::ASSIGNED, $previous?->name, $technician->name);

            if ($ticket->status === TicketStatus::Baru) {
                $this->log($ticket, $by, TicketActivity::STATUS_CHANGED, TicketStatus::Baru->value, TicketStatus::Ditugaskan->value);
                $ticket->status = TicketStatus::Ditugaskan;
            }

            $ticket->save();
        });

        if ($technician->isNot($by)) {
            $technician->notify(new TicketAssigned($ticket));
        }

        $this->telegram(sprintf(
            "👷 <b>%s</b> ditugaskan ke %s\n%s",
            $ticket->code,
            e($technician->name),
            e($ticket->title),
        ), $ticket);
    }

    /**
     * Status tujuan yang boleh dipilih pengguna ini untuk tiket ini.
     *
     * @return list<TicketStatus>
     */
    public function allowedTransitions(Ticket $ticket, User $user): array
    {
        return array_values(array_filter(
            $ticket->status->transitions(),
            fn (TicketStatus $to) => $this->userCanMove($ticket, $user, $to),
        ));
    }

    public function changeStatus(Ticket $ticket, TicketStatus $to, User $by, ?string $note = null): void
    {
        if (! in_array($to, $this->allowedTransitions($ticket, $by), true)) {
            throw new AuthorizationException(sprintf(
                'Status tidak bisa diubah dari %s menjadi %s.',
                $ticket->status->label(),
                $to->label(),
            ));
        }

        $from = $ticket->status;

        DB::transaction(function () use ($ticket, $to, $by, $note, $from) {
            $ticket->status = $to;

            match ($to) {
                TicketStatus::Selesai => $ticket->resolved_at = now(),
                TicketStatus::Ditutup => $ticket->closed_at = now(),
                default => null,
            };

            // Dibuka kembali setelah selesai: hitung ulang sebagai belum selesai.
            if ($from === TicketStatus::Selesai && $to === TicketStatus::Diproses) {
                $ticket->resolved_at = null;
            }

            if ($by->isStaff() && $to === TicketStatus::Diproses) {
                $ticket->first_response_at ??= now();
            }

            $ticket->save();
            $this->log($ticket, $by, TicketActivity::STATUS_CHANGED, $from->value, $to->value, $note);

            if (filled($note)) {
                $ticket->comments()->create(['user_id' => $by->id, 'body' => $note, 'is_internal' => false]);
            }
        });

        Notification::send(
            $this->otherParties($ticket, $by),
            new TicketStatusChanged($ticket, $by, $note),
        );
    }

    public function changePriority(Ticket $ticket, TicketPriority $priority, User $by): void
    {
        if ($ticket->priority === $priority) {
            return;
        }

        $from = $ticket->priority;
        $ticket->priority = $priority;
        $ticket->due_at = $ticket->created_at->copy()->addHours($priority->slaHours());

        // Batas waktu baru masih di depan: izinkan peringatan SLA dikirim lagi nanti.
        if ($ticket->due_at->isFuture()) {
            $ticket->sla_breach_notified_at = null;
        }

        $ticket->save();
        $this->log($ticket, $by, TicketActivity::PRIORITY_CHANGED, $from->value, $priority->value);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function addComment(Ticket $ticket, User $by, string $body, bool $internal = false, array $files = []): TicketComment
    {
        if ($internal && ! $by->isStaff()) {
            throw new AuthorizationException('Hanya staf IT yang bisa menulis catatan internal.');
        }

        $comment = DB::transaction(function () use ($ticket, $by, $body, $internal, $files) {
            $comment = $ticket->comments()->create([
                'user_id' => $by->id,
                'body' => $body,
                'is_internal' => $internal,
            ]);

            $this->storeAttachments($ticket, $by, $files, $comment);
            $this->log($ticket, $by, TicketActivity::COMMENTED, note: $internal ? 'internal' : null);

            if ($by->isStaff() && ! $internal) {
                $ticket->first_response_at ??= now();
                $ticket->save();
            }

            // Pelapor membalas saat teknisi menunggu jawabannya: tiket otomatis diproses lagi.
            if ($ticket->status === TicketStatus::MenungguPengguna && $by->is($ticket->requester)) {
                $this->log($ticket, $by, TicketActivity::STATUS_CHANGED, $ticket->status->value, TicketStatus::Diproses->value);
                $ticket->status = TicketStatus::Diproses;
                $ticket->save();
            }

            return $comment;
        });

        $comment->load('author');

        $recipients = $internal
            ? $this->otherParties($ticket, $by)->filter(fn (User $user) => $user->isStaff())
            : $this->otherParties($ticket, $by);

        Notification::send($recipients, new TicketCommented($ticket, $comment));

        return $comment;
    }

    /**
     * Tandai tiket yang baru saja melewati SLA dan kirim peringatan satu kali.
     */
    public function flagSlaBreach(Ticket $ticket): void
    {
        $ticket->sla_breach_notified_at = now();
        $ticket->save();
        $this->log($ticket, null, TicketActivity::SLA_BREACHED);

        $recipients = User::active()->where('role', Role::Admin)->get();
        if ($ticket->assignee?->is_active) {
            $recipients->push($ticket->assignee);
        }

        Notification::send($recipients->unique('id'), new TicketSlaBreached($ticket));

        $this->telegram(sprintf(
            "⏰ <b>%s melewati SLA</b> (%s)\n%s\nTeknisi: %s",
            $ticket->code,
            $ticket->priority->label(),
            e($ticket->title),
            e($ticket->assignee?->name ?? 'belum ditugaskan'),
        ), $ticket);
    }

    private function userCanMove(Ticket $ticket, User $user, TicketStatus $to): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTechnician() && $ticket->assignee_id === $user->id) {
            // Menutup tiket adalah hak pelapor (konfirmasi) atau admin.
            return $to !== TicketStatus::Ditutup;
        }

        if ($ticket->requester_id === $user->id) {
            // Pelapor hanya bisa mengonfirmasi atau menolak hasil pekerjaan.
            return $ticket->status === TicketStatus::Selesai
                && in_array($to, [TicketStatus::Diproses, TicketStatus::Ditutup], true);
        }

        return false;
    }

    /**
     * Pelapor dan teknisi tiket, selain orang yang sedang beraksi.
     * Jika belum ada teknisi, admin yang diberi tahu.
     *
     * @return Collection<int, User>
     */
    private function otherParties(Ticket $ticket, User $actor): Collection
    {
        $ticket->loadMissing('requester', 'assignee');

        $people = collect([$ticket->requester, $ticket->assignee])->filter();

        if ($ticket->assignee === null) {
            $people = $people->merge(User::active()->where('role', Role::Admin)->get());
        }

        return $people
            ->filter(fn (User $user) => $user->is_active && $user->isNot($actor))
            ->unique('id')
            ->values();
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeAttachments(Ticket $ticket, User $by, array $files, ?TicketComment $comment = null): void
    {
        foreach ($files as $file) {
            $ticket->attachments()->create([
                'comment_id' => $comment?->id,
                'user_id' => $by->id,
                // Disimpan di disk privat; hanya bisa diunduh lewat rute yang dicek hak aksesnya.
                'path' => $file->store("tickets/{$ticket->id}", 'local'),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }

    private function log(Ticket $ticket, ?User $by, string $type, ?string $from = null, ?string $to = null, ?string $note = null): void
    {
        $ticket->activities()->create([
            'user_id' => $by?->id,
            'type' => $type,
            'from_value' => $from,
            'to_value' => $to,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private function telegram(string $html, Ticket $ticket): void
    {
        if (app(TelegramNotifier::class)->isConfigured()) {
            SendTelegramMessage::dispatch($html."\n".route('tickets.show', $ticket))->afterCommit();
        }
    }
}
