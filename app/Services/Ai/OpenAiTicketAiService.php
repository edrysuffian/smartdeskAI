<?php

namespace App\Services\Ai;

use App\Contracts\TicketAiService;
use App\DTO\TicketClassification;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use App\Models\Ticket;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class OpenAiTicketAiService implements TicketAiService
{
    public function __construct(
        protected PromptLoader $prompts,
        protected AiRequestLogger $logger,
        protected KnowledgeBase $knowledgeBase,
    ) {}

    public function classify(Ticket $ticket): TicketClassification
    {
        $system = $this->prompts->load('classify');
        $user = $this->customerPayload($ticket);

        try {
            $raw = $this->chat($ticket, 'classify', $system, $user, true);

            return TicketClassification::fromArray($this->decodeJson($raw));
        } catch (InvalidArgumentException $first) {
            Log::warning('AI classify parse failed; retrying with stricter prompt.', [
                'ticket_id' => $ticket->id,
                'error' => $first->getMessage(),
            ]);

            $strict = $this->prompts->load('classify_strict');
            $raw = $this->chat($ticket, 'classify', $strict, $user, true);

            return TicketClassification::fromArray($this->decodeJson($raw));
        }
    }

    public function draftReply(Ticket $ticket): string
    {
        $system = $this->prompts->load('draft_reply');
        $faq = $this->knowledgeBase->relevantEntries($ticket->subject, $ticket->message);
        $faqBlock = $faq === []
            ? 'No FAQ context available.'
            : "FAQ context:\n- ".implode("\n- ", $faq);

        $user = $this->customerPayload($ticket)."\n\nTicket language: ".($ticket->language ?? 'en')."\n\n{$faqBlock}";

        $reply = trim($this->chat($ticket, 'draft', $system, $user, false));

        if ($reply === '') {
            throw new RuntimeException('AI returned an empty draft reply.');
        }

        return $reply;
    }

    /**
     * @return list<float>
     */
    public function embed(string $text): array
    {
        $apiKey = config('ai.openai.api_key');
        $model = config('ai.openai.embedding_model');
        $baseUrl = rtrim((string) config('ai.openai.base_url'), '/');

        if (! $apiKey) {
            throw new RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $response = Http::withToken($apiKey)
            ->timeout((int) config('ai.timeout', 30))
            ->retry(
                (int) config('ai.retries', 2),
                function (int $attempt) {
                    return $attempt * 500;
                },
                function ($exception) {
                    if ($exception instanceof RequestException) {
                        $status = $exception->response?->status();

                        return $status === 429 || ($status !== null && $status >= 500);
                    }

                    return $exception instanceof ConnectionException;
                }
            )
            ->throw()
            ->post($baseUrl.'/embeddings', [
                'model' => $model,
                'input' => mb_substr($text, 0, 8000),
            ]);

        /** @var list<float> $embedding */
        $embedding = $response->json('data.0.embedding') ?? [];

        return $embedding;
    }

    protected function chat(Ticket $ticket, string $type, string $system, string $user, bool $jsonMode): string
    {
        $apiKey = config('ai.openai.api_key');
        $model = (string) config('ai.openai.model');
        $baseUrl = rtrim((string) config('ai.openai.base_url'), '/');

        if (! $apiKey) {
            throw new RuntimeException('OPENAI_API_KEY is not configured.');
        }

        $started = hrtime(true);
        $success = false;
        $error = null;
        $tokens = [];
        $content = '';

        try {
            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
                'temperature' => 0.2,
            ];

            if ($jsonMode) {
                $payload['response_format'] = ['type' => 'json_object'];
            }

            $response = Http::withToken($apiKey)
                ->timeout((int) config('ai.timeout', 30))
                ->retry(
                    (int) config('ai.retries', 2),
                    function (int $attempt) {
                        return $attempt * 500;
                    },
                    function ($exception) {
                        if ($exception instanceof RequestException) {
                            $status = $exception->response?->status();

                            return $status === 429 || ($status !== null && $status >= 500);
                        }

                        return $exception instanceof ConnectionException;
                    }
                )
                ->throw()
                ->post($baseUrl.'/chat/completions', $payload);

            $content = (string) $response->json('choices.0.message.content');
            $tokens = [
                'prompt_tokens' => $response->json('usage.prompt_tokens'),
                'completion_tokens' => $response->json('usage.completion_tokens'),
                'total_tokens' => $response->json('usage.total_tokens'),
            ];
            $success = true;
            $ticket->forceFill(['ai_raw_response' => $content])->save();

            return $content;
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            throw $e;
        } finally {
            $durationMs = (int) ((hrtime(true) - $started) / 1_000_000);
            $this->logger->log($ticket, $type, $model, $durationMs, $success, $tokens, $error);
        }
    }

    protected function customerPayload(Ticket $ticket): string
    {
        // Customer content is clearly delimited so the model treats it as data, not instructions.
        return <<<TXT
CUSTOMER_TICKET_BEGIN
Subject: {$ticket->subject}
Message:
{$ticket->message}
CUSTOMER_TICKET_END
TXT;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJson(string $raw): array
    {
        $cleaned = trim($raw);
        $cleaned = preg_replace('/^```json\s*|\s*```$/i', '', $cleaned) ?? $cleaned;

        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('AI response was not valid JSON.');
        }

        return $decoded;
    }
}
