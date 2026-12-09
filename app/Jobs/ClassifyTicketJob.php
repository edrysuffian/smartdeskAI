<?php

namespace App\Jobs;

use App\Contracts\TicketAiService;
use App\Enums\AiStatus;
use App\Enums\SourceType;
use App\Models\Ticket;
use App\Services\Ai\TicketSimilarityService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ClassifyTicketJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Ticket $ticket) {}

    public function handle(TicketAiService $ai, TicketSimilarityService $similarity): void
    {
        $ticket = $this->ticket->fresh();

        if (! $ticket) {
            return;
        }

        $ticket->forceFill(['ai_status' => AiStatus::Pending])->save();

        try {
            $classification = $ai->classify($ticket);

            $ticket->forceFill([
                'category' => $classification->category,
                'priority' => $classification->priority,
                'sentiment' => $classification->sentiment,
                'summary' => $classification->summary,
                'language' => $classification->language,
                'category_source' => SourceType::Ai,
                'priority_source' => SourceType::Ai,
                'ai_status' => AiStatus::Done,
            ])->save();

            $similarity->storeEmbedding($ticket->fresh());
        } catch (Throwable $e) {
            Log::error('Ticket classification failed.', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);

            $ticket->forceFill([
                'ai_status' => AiStatus::Failed,
            ])->save();
        }
    }
}
