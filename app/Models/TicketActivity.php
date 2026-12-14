<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat perubahan tiket (audit trail). Tidak pernah diubah setelah dibuat.
 */
#[Fillable(['ticket_id', 'user_id', 'type', 'from_value', 'to_value', 'note', 'created_at'])]
class TicketActivity extends Model
{
    public const UPDATED_AT = null;

    public const CREATED = 'created';

    public const ASSIGNED = 'assigned';

    public const STATUS_CHANGED = 'status_changed';

    public const PRIORITY_CHANGED = 'priority_changed';

    public const COMMENTED = 'commented';

    public const SLA_BREACHED = 'sla_breached';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kalimat yang ditampilkan di riwayat tiket.
     */
    public function description(): string
    {
        $actor = $this->user?->name ?? 'Sistem';

        return match ($this->type) {
            self::CREATED => "{$actor} membuat tiket",
            self::ASSIGNED => $this->from_value
                ? "{$actor} memindahkan tiket dari {$this->from_value} ke {$this->to_value}"
                : "{$actor} menugaskan tiket ke {$this->to_value}",
            self::STATUS_CHANGED => sprintf(
                '%s mengubah status dari %s menjadi %s',
                $actor,
                TicketStatus::tryFrom((string) $this->from_value)?->label() ?? $this->from_value,
                TicketStatus::tryFrom((string) $this->to_value)?->label() ?? $this->to_value,
            ),
            self::PRIORITY_CHANGED => sprintf(
                '%s mengubah prioritas dari %s menjadi %s',
                $actor,
                TicketPriority::tryFrom((string) $this->from_value)?->label() ?? $this->from_value,
                TicketPriority::tryFrom((string) $this->to_value)?->label() ?? $this->to_value,
            ),
            self::COMMENTED => $this->note === 'internal'
                ? "{$actor} menambahkan catatan internal"
                : "{$actor} menambahkan komentar",
            self::SLA_BREACHED => 'Tiket melewati batas waktu SLA',
            default => "{$actor}: {$this->type}",
        };
    }
}
