<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Rendah = 'rendah';
    case Sedang = 'sedang';
    case Tinggi = 'tinggi';
    case Kritis = 'kritis';

    public function label(): string
    {
        return match ($this) {
            self::Rendah => 'Rendah',
            self::Sedang => 'Sedang',
            self::Tinggi => 'Tinggi',
            self::Kritis => 'Kritis',
        };
    }

    /**
     * Batas waktu penyelesaian (SLA) dalam jam sejak tiket dibuat.
     */
    public function slaHours(): int
    {
        return match ($this) {
            self::Rendah => 72,
            self::Sedang => 24,
            self::Tinggi => 8,
            self::Kritis => 4,
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Rendah => 'Tidak mengganggu pekerjaan, bisa menunggu (maks. 72 jam)',
            self::Sedang => 'Pekerjaan terganggu tapi masih bisa jalan (maks. 24 jam)',
            self::Tinggi => 'Pekerjaan terhenti untuk satu orang (maks. 8 jam)',
            self::Kritis => 'Banyak orang atau layanan penting terhenti (maks. 4 jam)',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Rendah => 'bg-slate-100 text-slate-700',
            self::Sedang => 'bg-amber-100 text-amber-800',
            self::Tinggi => 'bg-orange-100 text-orange-800',
            self::Kritis => 'bg-red-100 text-red-800',
        };
    }
}
