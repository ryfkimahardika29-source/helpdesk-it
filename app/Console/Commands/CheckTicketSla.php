<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\TicketWorkflow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:check-sla')]
#[Description('Kirim peringatan untuk tiket yang baru saja melewati batas waktu SLA')]
class CheckTicketSla extends Command
{
    public function handle(TicketWorkflow $workflow): int
    {
        $tickets = Ticket::overdue()
            ->whereNull('sla_breach_notified_at')
            ->with('assignee')
            ->get();

        foreach ($tickets as $ticket) {
            $workflow->flagSlaBreach($ticket);
        }

        $this->info("{$tickets->count()} tiket melewati SLA dan sudah diberi peringatan.");

        return self::SUCCESS;
    }
}
