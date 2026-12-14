<?php

namespace App\Console\Commands;

use App\Support\DemoData;
use App\Support\Duration;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

#[Signature('demo:reset')]
#[Description('Kembalikan data demo dari salinan dan geser waktunya ke sekarang')]
class DemoReset extends Command
{
    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('Perintah ini hanya untuk mode demo (APP_DEMO=true), karena seluruh data akan diganti.');

            return self::FAILURE;
        }

        if (! File::exists(DemoData::snapshotPath()) || ! File::exists(DemoData::metaPath())) {
            $this->warn('Salinan data demo belum ada. Membuatnya dulu dengan demo:snapshot.');

            return $this->call('demo:snapshot');
        }

        $database = DemoData::databasePath();
        $seededAt = (int) json_decode(File::get(DemoData::metaPath()), true)['seeded_at'];
        $shift = now()->startOfMinute()->getTimestamp() - $seededAt;

        // Siapkan salinan di file sementara dulu, supaya pengunjung tidak pernah
        // melihat data yang waktunya belum digeser.
        $temporary = $database.'.reset';
        File::copy(DemoData::snapshotPath(), $temporary);

        config(['database.connections.demo_reset' => array_merge(
            config('database.connections.'.config('database.default')),
            ['database' => $temporary],
        )]);
        DemoData::shiftTimestamps(DB::connection('demo_reset'), $shift);
        DB::purge('demo_reset');

        // Ganti file database sekaligus, lalu buang jurnal milik file lama.
        DB::disconnect();
        File::move($temporary, $database);
        File::delete([$database.'-journal', $database.'-wal', $database.'-shm']);

        // Lampiran yang diunggah pengunjung ikut dihapus.
        Storage::disk('local')->deleteDirectory('tickets');

        $this->info('Data demo dikembalikan, waktunya dimajukan '.Duration::human(intdiv($shift, 60)).'.');

        return self::SUCCESS;
    }
}
