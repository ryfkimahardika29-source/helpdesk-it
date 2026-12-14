<?php

namespace App\Console\Commands;

use App\Support\DemoData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

#[Signature('demo:snapshot')]
#[Description('Isi ulang database dengan data demo, lalu simpan salinannya untuk demo:reset')]
class DemoSnapshot extends Command
{
    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('Perintah ini hanya untuk mode demo (APP_DEMO=true), karena seluruh data akan diganti.');

            return self::FAILURE;
        }

        $database = DemoData::databasePath();
        File::ensureDirectoryExists(dirname($database));

        if (! File::exists($database)) {
            File::put($database, '');
        }

        // Seeder memakai menit ini sebagai "sekarang"; demo:reset menggeser waktu dari titik ini.
        $seededAt = now()->startOfMinute();

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);

        DB::disconnect();
        File::ensureDirectoryExists(dirname(DemoData::snapshotPath()));
        File::copy($database, DemoData::snapshotPath());
        File::put(DemoData::metaPath(), json_encode(['seeded_at' => $seededAt->getTimestamp()]));

        $this->info('Salinan data demo tersimpan di '.DemoData::snapshotPath());

        return self::SUCCESS;
    }
}
