<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Baru = 'baru';
    case Ditugaskan = 'ditugaskan';
    case Diproses = 'diproses';
    case MenungguPengguna = 'menunggu_pengguna';
    case Selesai = 'selesai';
    case Ditutup = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Ditugaskan => 'Ditugaskan',
            self::Diproses => 'Diproses',
            self::MenungguPengguna => 'Menunggu Pengguna',
            self::Selesai => 'Selesai',
            self::Ditutup => 'Ditutup',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Baru => 'bg-blue-100 text-blue-800',
            self::Ditugaskan => 'bg-indigo-100 text-indigo-800',
            self::Diproses => 'bg-amber-100 text-amber-800',
            self::MenungguPengguna => 'bg-purple-100 text-purple-800',
            self::Selesai => 'bg-emerald-100 text-emerald-800',
            self::Ditutup => 'bg-slate-200 text-slate-700',
        };
    }

    /**
     * Tiket dianggap masih terbuka (dihitung SLA-nya) selama belum selesai atau ditutup.
     */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Selesai, self::Ditutup], true);
    }

    /**
     * @return list<self>
     */
    public static function openStatuses(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->isOpen()));
    }

    /**
     * Perpindahan status yang diizinkan dari status ini. Siapa yang boleh
     * melakukannya diatur oleh TicketWorkflow::allowedTransitions().
     * Baru -> Ditugaskan hanya lewat penugasan teknisi, bukan lewat pilihan status.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Baru => [self::Ditutup],
            self::Ditugaskan => [self::Diproses, self::MenungguPengguna, self::Selesai],
            self::Diproses => [self::MenungguPengguna, self::Selesai],
            self::MenungguPengguna => [self::Diproses, self::Selesai],
            self::Selesai => [self::Diproses, self::Ditutup],
            self::Ditutup => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->transitions(), true);
    }
}
