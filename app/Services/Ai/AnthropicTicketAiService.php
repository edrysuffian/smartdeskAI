<?php

namespace App\Services\Ai;

use App\Contracts\TicketAiService;
use App\DTO\TicketClassification;
use App\Models\Ticket;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class AnthropicTicketAiService implements TicketAiService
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
            $raw = $this->chat($ticket, 'classify', $system, $user);

            return TicketClassification::fromArray($this->decodeJson($raw));
        } catch (InvalidArgumentException $first) {
            Log::warning('Anthropic classify parse failed; retrying with stricter prompt.', [
                'ticket_id' => $ticket->id,
                'error' => $first->getMessage(),
            ]);

            $strict = $this->prompts->load('classify_strict');
            $raw = $this->chat($ticket, 'classify', $strict, $user);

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
        $reply = trim($this->chat($ticket, 'draft', $system, $user));

        if ($reply === '') {
            throw new RuntimeException('AI returned an empty draft reply.');
        }

        return $reply;
    }

    protected function chat(Ticket $ticket, string $type, string $system, string $user): string
    {
        $apiKey = config('ai.anthropic.api_key');
        $model = (string) config('ai.anthropic.model');
        $baseUrl = rtrim((string) config('ai.anthropic.base_url'), '/');

        if (! $apiKey) {
            throw new RuntimeException('ANTHROPIC_API_KEY is not configured.');
        }

        $started = hrtime(true);
        $success = false;
        $error = null;
        $tokens = [];

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => config('ai.anthropic.version'),
                'content-type' => 'application/json',
            ])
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
                ->post($baseUrl.'/messages', [
                    'model' => $model,
                    'max_tokens' => 1024,
                    'system' => $system,
                    'messages' => [
                        ['role' => 'user', 'content' => $user],
                    ],
                ]);

            $content = collect($response->json('content') ?? [])
                ->where('type', 'text')
                ->pluck('text')
                ->implode("\n");

            $tokens = [
                'prompt_tokens' => $response->json('usage.input_tokens'),
                'completion_tokens' => $response->json('usage.output_tokens'),
                'total_tokens' => ((int) $response->json('usage.input_tokens')) + ((int) $response->json('usage.output_tokens')),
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
