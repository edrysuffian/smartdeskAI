<?php

namespace App\Services\Ai;

use App\Contracts\TicketAiService;
use App\DTO\TicketClassification;
use App\Models\Ticket;
use Illuminate\Support\Facades\Log;
use Throwable;

class FallbackTicketAiService implements TicketAiService
{
    public function __construct(
        protected TicketAiService $primary,
        protected TicketAiService $secondary,
    ) {}

    public function classify(Ticket $ticket): TicketClassification
    {
        try {
            return $this->primary->classify($ticket);
        } catch (Throwable $e) {
            Log::warning('Primary AI classify failed; trying fallback provider.', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);

            return $this->secondary->classify($ticket);
        }
    }

    public function draftReply(Ticket $ticket): string
    {
        try {
            return $this->primary->draftReply($ticket);
        } catch (Throwable $e) {
            Log::warning('Primary AI draft failed; trying fallback provider.', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);

            return $this->secondary->draftReply($ticket);
        }
    }
}
