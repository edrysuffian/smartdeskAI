<?php

namespace Tests\Unit;

use App\Services\Ai\KnowledgeBase;
use Tests\TestCase;

class KnowledgeBaseTest extends TestCase
{
    public function test_it_returns_relevant_faq_entries_for_refund_query(): void
    {
        $entries = (new KnowledgeBase)->relevantEntries(
            'Duplicate charge',
            'I was charged twice and need a refund for the duplicate payment.',
            3
        );

        $this->assertNotEmpty($entries);
        $this->assertStringContainsString('refund', strtolower($entries[0]));
        $this->assertLessThanOrEqual(3, count($entries));
    }

    public function test_it_splits_entries_on_separator_lines(): void
    {
        $entries = (new KnowledgeBase)->relevantEntries(
            'Dark mode',
            'Please add dark mode support for night shifts.',
            3
        );

        $this->assertNotEmpty($entries);
        $this->assertStringContainsString('dark mode', strtolower(implode("\n", $entries)));
        $this->assertStringNotContainsString('---', $entries[0]);
    }
}
