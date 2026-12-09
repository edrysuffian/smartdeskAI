<?php

namespace App\Services\Ai;

use InvalidArgumentException;

class AiJsonParser
{
    /**
     * Parse model text into an associative array.
     * Accepts raw JSON, or JSON wrapped in a markdown fence.
     *
     * @return array<string, mixed>
     */
    public function parse(string $raw): array
    {
        $cleaned = trim($raw);

        // Models often wrap JSON in ```json ... ``` — strip the fence, keep the object.
        if (preg_match('/```(?:json)?\s*(\{[\s\S]*\})\s*```/i', $cleaned, $matches)) {
            $cleaned = trim($matches[1]);
        } else {
            $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\s*```$/', '', $cleaned) ?? $cleaned;
            $cleaned = trim($cleaned);
        }

        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('AI response was not valid JSON.');
        }

        return $decoded;
    }
}
