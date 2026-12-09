<?php

namespace App\Http\Controllers\Agent;

use App\Contracts\TicketAiService;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DraftReplyController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketAiService $ai): JsonResponse
    {
        $cacheKey = 'ticket-draft:'.$ticket->id;
        $ttl = (int) config('ai.draft_cache_ttl', 600);

        try {
            $draft = Cache::remember($cacheKey, $ttl, function () use ($ai, $ticket) {
                return $ai->draftReply($ticket);
            });

            $ticket->forceFill(['draft_reply' => $draft])->save();

            return response()->json([
                'draft' => $draft,
                'cached' => Cache::has($cacheKey),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Failed to generate draft reply.',
                'error' => $e->getMessage(),
            ], 502);
        }
    }

    public function stream(Request $request, Ticket $ticket, TicketAiService $ai): StreamedResponse
    {
        return response()->stream(function () use ($ai, $ticket) {
            try {
                $cacheKey = 'ticket-draft:'.$ticket->id;
                $ttl = (int) config('ai.draft_cache_ttl', 600);

                if (Cache::has($cacheKey)) {
                    $draft = (string) Cache::get($cacheKey);
                } else {
                    $draft = $ai->draftReply($ticket);
                    Cache::put($cacheKey, $draft, $ttl);
                }

                $ticket->forceFill(['draft_reply' => $draft])->save();

                $chunks = str_split($draft, 24);

                foreach ($chunks as $chunk) {
                    echo 'data: '.json_encode(['chunk' => $chunk], JSON_UNESCAPED_UNICODE)."\n\n";
                    ob_flush();
                    flush();
                    usleep(40_000);
                }

                echo "data: {\"done\":true}\n\n";
                ob_flush();
                flush();
            } catch (Throwable $e) {
                echo 'data: '.json_encode(['error' => $e->getMessage()])."\n\n";
                ob_flush();
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
