<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\TicketStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'department', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isTechnician(): bool
    {
        return $this->role === Role::Teknisi;
    }

    /**
     * Staf IT (teknisi atau admin) boleh melihat catatan internal dan menangani tiket.
     */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isTechnician();
    }

    /**
     * Di server demo, akun bawaan seeder dikunci supaya tombol login demo
     * selalu bisa dipakai pengunjung berikutnya.
     */
    public function isLockedDemoAccount(): bool
    {
        return config('app.demo') && str_ends_with($this->email, '@helpdesk.test');
    }

    /** @return HasMany<Ticket, $this> */
    public function requestedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'requester_id');
    }

    /** @return HasMany<Ticket, $this> */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assignee_id');
    }

    /** @param Builder<User> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Teknisi aktif, diurutkan dari yang tiket terbukanya paling sedikit.
     *
     * @param  Builder<User>  $query
     */
    public function scopeAvailableTechnicians(Builder $query): void
    {
        $query->active()
            ->where('role', Role::Teknisi)
            ->withCount(['assignedTickets as open_tickets_count' => fn (Builder $q) => $q->whereIn('status', TicketStatus::openStatuses())])
            ->orderBy('open_tickets_count')
            ->orderBy('name');
    }
}
