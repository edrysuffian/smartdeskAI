<?php

namespace App\Services\Ai;

use App\Models\AiRequest;
use App\Models\Ticket;

class AiRequestLogger
{
    /**
     * @param  array{prompt_tokens?: int|null, completion_tokens?: int|null, total_tokens?: int|null}  $tokens
     */
    public function log(
        ?Ticket $ticket,
        string $type,
        ?string $model,
        int $durationMs,
        bool $success,
        array $tokens = [],
        ?string $errorMessage = null,
    ): AiRequest {
        return AiRequest::query()->create([
            'ticket_id' => $ticket?->id,
            'type' => $type,
            'model' => $model,
            'duration_ms' => $durationMs,
            'prompt_tokens' => $tokens['prompt_tokens'] ?? null,
            'completion_tokens' => $tokens['completion_tokens'] ?? null,
            'total_tokens' => $tokens['total_tokens'] ?? null,
            'success' => $success,
            'error_message' => $errorMessage,
        ]);
    }
}
