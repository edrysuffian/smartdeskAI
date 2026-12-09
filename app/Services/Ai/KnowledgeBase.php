<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class KnowledgeBase
{
    /**
     * Return the most relevant FAQ entries for a ticket (simple keyword RAG).
     *
     * Entries in faq.txt are separated by a line containing only "---".
     *
     * @return list<string>
     */
    public function relevantEntries(string $subject, string $message, int $limit = 3): array
    {
        $path = base_path('faq.txt');

        if (! File::exists($path)) {
            return [];
        }

        $raw = File::get($path);
        $blocks = preg_split('/^\s*---\s*$/m', $raw) ?: [];

        $query = Str::lower($subject.' '.$message);
        $tokens = collect(preg_split('/\W+/u', $query) ?: [])
            ->filter(fn (string $token) => mb_strlen($token) > 2)
            ->unique()
            ->values();

        $scored = [];

        foreach ($blocks as $block) {
            $block = trim($block);

            // Skip header/intro text; keep real Q/A entries only.
            if ($block === '' || ! Str::contains($block, 'Q:')) {
                continue;
            }

            $haystack = Str::lower($block);
            $score = 0;

            foreach ($tokens as $token) {
                if (str_contains($haystack, $token)) {
                    $score++;
                }
            }

            if ($score > 0) {
                $scored[] = ['score' => $score, 'text' => $block];
            }
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_values(array_map(
            fn (array $row) => $row['text'],
            array_slice($scored, 0, $limit)
        ));
    }
}
