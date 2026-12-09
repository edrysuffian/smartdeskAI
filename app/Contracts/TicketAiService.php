<?php

namespace App\Contracts;

use App\DTO\TicketClassification;
use App\Models\Ticket;

interface TicketAiService
{
    public function classify(Ticket $ticket): TicketClassification;

    public function draftReply(Ticket $ticket): string;
}
