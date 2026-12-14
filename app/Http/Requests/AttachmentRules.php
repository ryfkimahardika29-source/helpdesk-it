<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\File;

/**
 * Aturan lampiran yang sama untuk tiket dan komentar:
 * foto atau PDF, maksimal 2 MB per file. Tipe dicek dari isi file, bukan hanya ekstensi.
 */
class AttachmentRules
{
    /**
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return [
            File::types(['jpg', 'jpeg', 'png', 'webp', 'pdf'])->max(2 * 1024),
        ];
    }
}
