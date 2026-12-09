<?php

namespace Tests\Unit;

use App\DTO\TicketClassification;
use App\Enums\TicketCategory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TicketClassificationDtoTest extends TestCase
{
    public function test_it_parses_valid_payload(): void
    {
        $dto = TicketClassification::fromArray([
            'category' => 'technical',
            'priority' => 'medium',
            'sentiment' => 'neutral',
            'summary' => 'App crashes when saving notes.',
            'language' => 'en',
        ]);

        $this->assertSame(TicketCategory::Technical, $dto->category);
        $this->assertSame('en', $dto->language);
    }

    public function test_it_rejects_invalid_priority(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TicketClassification::fromArray([
            'category' => 'billing',
            'priority' => 'critical',
            'sentiment' => 'negative',
            'summary' => 'Bad priority',
            'language' => 'en',
        ]);
    }
}
