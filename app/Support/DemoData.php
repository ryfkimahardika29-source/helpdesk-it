<?php

namespace App\Support;

use App\Models\Ticket;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Salinan data demo untuk server demo online.
 *
 * Seeder cukup dijalankan sekali saat image dibuat (demo:snapshot). Saat server
 * menyala atau saat reset terjadwal (demo:reset), salinan itu dipulihkan lalu
 * semua waktunya digeser ke "sekarang". Hasilnya sama seperti menjalankan seeder
 * ulang, tetapi selesai dalam hitungan detik walau CPU server kecil.
 */
final class DemoData
{
    /**
     * Kolom waktu yang ikut digeser, per tabel.
     */
    public const TIMESTAMPS = [
        'users' => ['email_verified_at', 'created_at', 'updated_at'],
        'categories' => ['created_at', 'updated_at'],
        'tickets' => [
            'due_at', 'first_response_at', 'resolved_at', 'closed_at',
            'sla_breach_notified_at', 'created_at', 'updated_at',
        ],
        'ticket_comments' => ['created_at', 'updated_at'],
        'ticket_attachments' => ['created_at', 'updated_at'],
        'ticket_activities' => ['created_at'],
        'notifications' => ['read_at', 'created_at', 'updated_at'],
    ];

    public static function snapshotPath(): string
    {
        return database_path('demo/snapshot.sqlite');
    }

    public static function metaPath(): string
    {
        return database_path('demo/snapshot.json');
    }

    /**
     * Path file SQLite yang dipakai aplikasi. Perintah demo hanya bekerja di SQLite.
     */
    public static function databasePath(): string
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if (config("database.connections.{$connection}.driver") !== 'sqlite' || in_array($database, [null, '', ':memory:'], true)) {
            throw new RuntimeException('Data demo hanya mendukung database SQLite berbasis file.');
        }

        return $database;
    }

    /**
     * Geser semua waktu sejauh $seconds detik, lalu sesuaikan kode tiket
     * (TKT-yymm-xxxx) dengan bulan pembuatannya yang baru.
     */
    public static function shiftTimestamps(Connection $db, int $seconds): void
    {
        if ($seconds === 0) {
            return;
        }

        $modifier = sprintf('%+d seconds', $seconds);

        $db->transaction(function () use ($db, $modifier) {
            foreach (self::TIMESTAMPS as $table => $columns) {
                $db->table($table)->update(array_combine($columns, array_map(
                    fn (string $column) => $db->raw("datetime({$column}, '{$modifier}')"),
                    $columns,
                )));
            }

            $renamed = [];

            foreach ($db->table('tickets')->select('id', 'code', 'created_at')->get() as $ticket) {
                $code = Ticket::codeFor($ticket->id, Carbon::parse($ticket->created_at));

                if ($code !== $ticket->code) {
                    $db->table('tickets')->where('id', $ticket->id)->update(['code' => $code]);
                    $renamed[$ticket->code] = $code;
                }
            }

            // Pesan notifikasi menyebut kode tiket, jadi ikut diganti.
            if ($renamed !== []) {
                foreach ($db->table('notifications')->select('id', 'data')->get() as $notification) {
                    $data = strtr($notification->data, $renamed);

                    if ($data !== $notification->data) {
                        $db->table('notifications')->where('id', $notification->id)->update(['data' => $data]);
                    }
                }
            }
        });
    }
}
