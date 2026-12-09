<?php

namespace App\Http\Controllers\Agent;

use App\Enums\AiStatus;
use App\Enums\SourceType;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketReplyRequest;
use App\Http\Requests\UpdateTicketClassificationRequest;
use App\Jobs\ClassifyTicketJob;
use App\Models\Ticket;
use App\Services\Ai\TicketSimilarityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = Ticket::query()
            ->with('assignedAgent:id,name')
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('subject', 'like', $term)
                        ->orWhere('message', 'like', $term)
                        ->orWhere('reference', 'like', $term);
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'by_category' => Ticket::query()
                ->selectRaw('category, COUNT(*) as total')
                ->whereNotNull('category')
                ->groupBy('category')
                ->pluck('total', 'category'),
            'reclassified' => Ticket::query()
                ->where(function ($q) {
                    $q->where('category_source', SourceType::Agent->value)
                        ->orWhere('priority_source', SourceType::Agent->value);
                })
                ->count(),
            'total_classified' => Ticket::query()->whereNotNull('category')->count(),
        ];

        return view('tickets.agent.index', [
            'tickets' => $tickets,
            'stats' => $stats,
            'categories' => TicketCategory::cases(),
            'priorities' => TicketPriority::cases(),
            'statuses' => TicketStatus::cases(),
            'filters' => $request->only(['category', 'priority', 'status', 'q']),
        ]);
    }

    public function show(Ticket $ticket, TicketSimilarityService $similarity): View
    {
        $ticket->load('assignedAgent:id,name');

        return view('tickets.agent.show', [
            'ticket' => $ticket,
            'categories' => TicketCategory::cases(),
            'priorities' => TicketPriority::cases(),
            'statuses' => TicketStatus::cases(),
            'similarTickets' => $similarity->similarTickets($ticket),
        ]);
    }

    public function updateClassification(UpdateTicketClassificationRequest $request, Ticket $ticket): RedirectResponse
    {
        $ticket->forceFill([
            'category' => $request->validated('category'),
            'priority' => $request->validated('priority'),
            'category_source' => SourceType::Agent,
            'priority_source' => SourceType::Agent,
            'status' => $ticket->status === TicketStatus::New ? TicketStatus::Open : $ticket->status,
        ])->save();

        return back()->with('success', 'Classification updated.');
    }

    public function updateStatus(Request $request, Ticket $ticket): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:'.implode(',', TicketStatus::values())],
        ]);

        $ticket->forceFill([
            'status' => $request->string('status'),
        ])->save();

        return back()->with('success', 'Status updated.');
    }

    public function storeReply(StoreTicketReplyRequest $request, Ticket $ticket): RedirectResponse
    {
        $ticket->forceFill([
            'reply' => $request->validated('reply'),
            'status' => TicketStatus::Resolved,
            'assigned_agent_id' => $request->user()->id,
            'replied_at' => now(),
        ])->save();

        return back()->with('success', 'Reply saved and ticket marked resolved.');
    }

    public function retryClassification(Ticket $ticket): RedirectResponse
    {
        $ticket->forceFill([
            'ai_status' => AiStatus::Pending,
            'ai_raw_response' => null,
        ])->save();

        ClassifyTicketJob::dispatch($ticket);

        return back()->with('success', 'Classification queued again.');
    }
}
