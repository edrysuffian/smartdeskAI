<?php

namespace App\Services\Ai;

use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class TicketSimilarityService
{
    public function __construct(
        protected OpenAiTicketAiService $openAi,
    ) {}

    /**
     * @return Collection<int, Ticket>
     */
    public function similarTickets(Ticket $ticket, int $limit = 3): Collection
    {
        if (! is_array($ticket->embedding) || $ticket->embedding === []) {
            return collect();
        }

        $candidates = Ticket::query()
            ->whereNotNull('embedding')
            ->where('id', '!=', $ticket->id)
            ->where('ai_status', 'done')
            ->latest()
            ->limit(100)
            ->get(['id', 'reference', 'subject', 'category', 'priority', 'status', 'summary', 'embedding']);

        return $candidates
            ->map(function (Ticket $candidate) use ($ticket) {
                $score = $this->cosineSimilarity($ticket->embedding ?? [], $candidate->embedding ?? []);

                return ['ticket' => $candidate, 'score' => $score];
            })
            ->filter(fn (array $row) => $row['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('ticket')
            ->values();
    }

    public function storeEmbedding(Ticket $ticket): void
    {
        if (config('ai.driver') === 'fake' || ! config('ai.openai.api_key')) {
            return;
        }

        try {
            $embedding = $this->openAi->embed($ticket->subject."\n".$ticket->message);
            $ticket->forceFill(['embedding' => $embedding])->save();
        } catch (Throwable $e) {
            Log::warning('Failed to store ticket embedding.', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    protected function cosineSimilarity(array $a, array $b): float
    {
        $count = min(count($a), count($b));

        if ($count === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $count; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}
