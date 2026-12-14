<?php

use Illuminate\Support\Facades\Schedule;

// Cek tiket yang melewati batas waktu SLA setiap 15 menit.
Schedule::command('tickets:check-sla')->everyFifteenMinutes()->withoutOverlapping();

// Server demo: kembalikan data contoh setiap 2 jam.
Schedule::command('demo:reset')->everyTwoHours()->when(fn () => config('app.demo'));
