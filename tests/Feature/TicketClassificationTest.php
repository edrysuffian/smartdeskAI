<?php

namespace Tests\Feature;

use App\Enums\AiStatus;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Jobs\ClassifyTicketJob;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Ai\OpenAiTicketAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TicketClassificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.driver' => 'openai',
            'ai.openai.api_key' => 'test-key',
            'ai.openai.model' => 'gpt-4o-mini',
            'ai.openai.base_url' => 'https://api.openai.com/v1',
            'ai.timeout' => 30,
            'ai.retries' => 2,
        ]);

        $this->app->forgetInstance(\App\Contracts\TicketAiService::class);
        $this->app->singleton(\App\Contracts\TicketAiService::class, OpenAiTicketAiService::class);
    }

    public function test_valid_ai_response_is_saved_on_ticket(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'category' => 'billing',
                            'priority' => 'high',
                            'sentiment' => 'negative',
                            'summary' => 'Customer was charged twice and wants a refund.',
                            'language' => 'en',
                        ]),
                    ],
                ]],
                'usage' => [
                    'prompt_tokens' => 10,
                    'completion_tokens' => 20,
                    'total_tokens' => 30,
                ],
            ], 200),
        ]);

        $ticket = Ticket::factory()->create([
            'subject' => 'Duplicate charge',
            'message' => 'I was billed twice for the same invoice and need a refund please.',
        ]);

        (new ClassifyTicketJob($ticket))->handle(
            app(\App\Contracts\TicketAiService::class),
            app(\App\Services\Ai\TicketSimilarityService::class),
        );

        $ticket->refresh();

        $this->assertSame(AiStatus::Done, $ticket->ai_status);
        $this->assertSame(TicketCategory::Billing, $ticket->category);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame('en', $ticket->language);
        $this->assertDatabaseHas('ai_requests', [
            'ticket_id' => $ticket->id,
            'type' => 'classify',
            'success' => 1,
        ]);
    }

    public function test_invalid_json_triggers_retry_then_marks_failed(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::sequence()
                ->push([
                    'choices' => [['message' => ['content' => 'not-json']]],
                    'usage' => ['prompt_tokens' => 1, 'completion_tokens' => 1, 'total_tokens' => 2],
                ], 200)
                ->push([
                    'choices' => [['message' => ['content' => 'still-not-json']]],
                    'usage' => ['prompt_tokens' => 1, 'completion_tokens' => 1, 'total_tokens' => 2],
                ], 200),
        ]);

        $ticket = Ticket::factory()->create();

        (new ClassifyTicketJob($ticket))->handle(
            app(\App\Contracts\TicketAiService::class),
            app(\App\Services\Ai\TicketSimilarityService::class),
        );

        $ticket->refresh();

        $this->assertSame(AiStatus::Failed, $ticket->ai_status);
        Http::assertSentCount(2);
    }

    public function test_out_of_range_priority_is_rejected(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'category' => 'billing',
                                'priority' => 'critical',
                                'sentiment' => 'negative',
                                'summary' => 'Out of range priority example.',
                                'language' => 'en',
                            ]),
                        ],
                    ]],
                    'usage' => ['prompt_tokens' => 1, 'completion_tokens' => 1, 'total_tokens' => 2],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'category' => 'billing',
                                'priority' => 'critical',
                                'sentiment' => 'negative',
                                'summary' => 'Still invalid after retry.',
                                'language' => 'en',
                            ]),
                        ],
                    ]],
                    'usage' => ['prompt_tokens' => 1, 'completion_tokens' => 1, 'total_tokens' => 2],
                ], 200),
        ]);

        $ticket = Ticket::factory()->create();

        (new ClassifyTicketJob($ticket))->handle(
            app(\App\Contracts\TicketAiService::class),
            app(\App\Services\Ai\TicketSimilarityService::class),
        );

        $ticket->refresh();

        $this->assertSame(AiStatus::Failed, $ticket->ai_status);
        $this->assertNull($ticket->priority);
        Http::assertSentCount(2);
    }

    public function test_server_error_is_retried_without_crashing(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::sequence()
                ->push(['error' => 'server'], 500)
                ->push(['error' => 'server'], 500)
                ->push(['error' => 'server'], 500),
        ]);

        $ticket = Ticket::factory()->create();

        (new ClassifyTicketJob($ticket))->handle(
            app(\App\Contracts\TicketAiService::class),
            app(\App\Services\Ai\TicketSimilarityService::class),
        );

        $ticket->refresh();

        $this->assertSame(AiStatus::Failed, $ticket->ai_status);
        $this->assertNotNull($ticket->id);
    }

    public function test_creating_ticket_dispatches_classification_job(): void
    {
        Queue::fake();

        $response = $this->post(route('tickets.store'), [
            'customer_name' => 'Pat Lee',
            'customer_email' => 'pat@example.com',
            'subject' => 'Cannot access billing portal',
            'category' => 'billing',
            'message' => 'I have been unable to open the billing portal for the last two days and need help.',
        ]);

        $response->assertRedirect();
        Queue::assertPushed(ClassifyTicketJob::class);
        $this->assertDatabaseHas('tickets', [
            'customer_email' => 'pat@example.com',
        ]);
    }

    public function test_guests_cannot_reach_agent_pages_and_draft_is_rate_limited(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $agent = User::factory()->create();
        $ticket = Ticket::factory()->create();

        config(['ai.driver' => 'fake']);
        $this->app->forgetInstance(\App\Contracts\TicketAiService::class);
        $this->app->singleton(\App\Contracts\TicketAiService::class, \App\Services\Ai\FakeTicketAiService::class);

        $this->actingAs($agent);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('agent.tickets.draft', $ticket))->assertSuccessful();
        }

        $this->postJson(route('agent.tickets.draft', $ticket))->assertStatus(429);
    }
}
