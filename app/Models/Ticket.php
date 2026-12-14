<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Carbon\CarbonInterface;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'requester_id', 'category_id', 'assignee_id', 'title', 'description', 'location',
    'priority', 'status', 'due_at', 'first_response_at', 'resolved_at', 'closed_at',
    'sla_breach_notified_at',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'due_at' => 'datetime',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'sla_breach_notified_at' => 'datetime',
        ];
    }

    /**
     * Kode tiket dibuat dari ID setelah disimpan, misalnya TKT-2612-0042,
     * sehingga tidak bisa bentrok walau dua tiket dibuat bersamaan.
     */
    protected static function booted(): void
    {
        static::created(function (Ticket $ticket) {
            $ticket->code = static::codeFor($ticket->id, $ticket->created_at);
            $ticket->saveQuietly();
        });
    }

    public static function codeFor(int $id, CarbonInterface $createdAt): string
    {
        return sprintf('TKT-%s-%04d', $createdAt->format('ym'), $id);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<TicketComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->oldest();
    }

    /** @return HasMany<TicketAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    /** @return HasMany<TicketActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class)->latest('created_at')->latest('id');
    }

    /** @param Builder<Ticket> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', TicketStatus::openStatuses());
    }

    /**
     * Tiket terbuka yang sudah melewati batas waktu SLA.
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->open()->where('due_at', '<', now());
    }

    /**
     * Karyawan hanya melihat tiketnya sendiri, teknisi melihat tiket yang
     * ditugaskan kepadanya, admin melihat semua tiket.
     *
     * @param  Builder<Ticket>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isTechnician()) {
            $query->where('assignee_id', $user->id);

            return;
        }

        $query->where('requester_id', $user->id);
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && $this->due_at->isPast();
    }

    /**
     * Apakah tiket yang sudah selesai diselesaikan sebelum batas waktu.
     */
    public function metSla(): ?bool
    {
        if ($this->resolved_at === null) {
            return null;
        }

        return $this->resolved_at->lessThanOrEqualTo($this->due_at);
    }

    public function resolutionMinutes(): ?int
    {
        return $this->resolved_at ? (int) $this->created_at->diffInMinutes($this->resolved_at) : null;
    }
}
