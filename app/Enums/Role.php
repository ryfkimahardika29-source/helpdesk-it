<?php

namespace App\Enums;

enum Role: string
{
    case Karyawan = 'karyawan';
    case Teknisi = 'teknisi';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Karyawan => 'Karyawan',
            self::Teknisi => 'Teknisi',
            self::Admin => 'Admin',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Karyawan => 'bg-slate-100 text-slate-700',
            self::Teknisi => 'bg-sky-100 text-sky-800',
            self::Admin => 'bg-violet-100 text-violet-800',
        };
    }
}
