<?php

namespace App\DTO;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use InvalidArgumentException;

readonly class TicketClassification
{
    public function __construct(
        public TicketCategory $category,
        public TicketPriority $priority,
        public TicketSentiment $sentiment,
        public string $summary,
        public string $language,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $category = TicketCategory::tryFrom((string) ($data['category'] ?? ''));
        $priority = TicketPriority::tryFrom((string) ($data['priority'] ?? ''));
        $sentiment = TicketSentiment::tryFrom((string) ($data['sentiment'] ?? ''));
        $summary = trim((string) ($data['summary'] ?? ''));
        $language = strtolower(trim((string) ($data['language'] ?? '')));

        if ($category === null) {
            throw new InvalidArgumentException('Invalid category value.');
        }

        if ($priority === null) {
            throw new InvalidArgumentException('Invalid priority value.');
        }

        if ($sentiment === null) {
            throw new InvalidArgumentException('Invalid sentiment value.');
        }

        if ($summary === '' || mb_strlen($summary) > 200) {
            throw new InvalidArgumentException('Invalid summary value.');
        }

        if (! preg_match('/^[a-z]{2}(-[a-z]{2})?$/i', $language)) {
            throw new InvalidArgumentException('Invalid language value.');
        }

        return new self(
            category: $category,
            priority: $priority,
            sentiment: $sentiment,
            summary: $summary,
            language: strtolower($language),
        );
    }

    /**
     * @return array{category: string, priority: string, sentiment: string, summary: string, language: string}
     */
    public function toArray(): array
    {
        return [
            'category' => $this->category->value,
            'priority' => $this->priority->value,
            'sentiment' => $this->sentiment->value,
            'summary' => $this->summary,
            'language' => $this->language,
        ];
    }
}
