<?php

use Illuminate\Support\Facades\Schedule;

// Cek tiket yang melewati batas waktu SLA setiap 15 menit.
Schedule::command('tickets:check-sla')->everyFifteenMinutes()->withoutOverlapping();
