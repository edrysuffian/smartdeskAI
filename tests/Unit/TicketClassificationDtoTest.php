<?php

namespace Tests\Unit;

use App\DTO\TicketClassification;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Services\Ai\AiJsonParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TicketClassificationDtoTest extends TestCase
{
    public function test_it_parses_valid_example_from_spec(): void
    {
        $dto = TicketClassification::fromArray([
            'category' => 'billing',
            'priority' => 'high',
            'sentiment' => 'negative',
            'summary' => 'Customer was charged RM49.90 twice on 2 November and wants the duplicate refunded.',
            'language' => 'en',
        ]);

        $this->assertSame(TicketCategory::Billing, $dto->category);
        $this->assertSame(TicketPriority::High, $dto->priority);
        $this->assertSame('en', $dto->language);
    }

    public function test_it_rejects_priority_not_allowed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TicketClassification::fromArray([
            'category' => 'billing',
            'priority' => 'critical',
            'sentiment' => 'negative',
            'summary' => 'Charged twice.',
            'language' => 'en',
        ]);
    }

    public function test_it_rejects_missing_field(): void
    {
        $this->expectException(InvalidArgumentException::class);

        // Missing sentiment + language (from expected-ai-output.json)
        TicketClassification::fromArray([
            'category' => 'technical',
            'priority' => 'medium',
            'summary' => 'App crashes on login.',
        ]);
    }

    public function test_it_rejects_non_json(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new AiJsonParser)->parse('Sure! Here is the classification: category = technical');
    }

    public function test_it_accepts_json_wrapped_in_markdown_fence(): void
    {
        $raw = "```json\n{\"category\":\"account\",\"priority\":\"low\",\"sentiment\":\"neutral\",\"summary\":\"User asks how to change email.\",\"language\":\"ms\"}\n```";

        $data = (new AiJsonParser)->parse($raw);
        $dto = TicketClassification::fromArray($data);

        $this->assertSame(TicketCategory::Account, $dto->category);
        $this->assertSame('ms', $dto->language);
    }
}
