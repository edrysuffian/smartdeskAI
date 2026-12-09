<?php

namespace App\Http\Controllers;

use App\Enums\AiStatus;
use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Jobs\ClassifyTicketJob;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicTicketController extends Controller
{
    public function create(): View
    {
        return view('tickets.public.create', [
            'categories' => TicketCategory::cases(),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = Ticket::query()->create([
            'reference' => Ticket::generateReference(),
            'customer_name' => $request->validated('customer_name'),
            'customer_email' => $request->validated('customer_email'),
            'subject' => $request->validated('subject'),
            'message' => $request->validated('message'),
            'category' => $request->validated('category'),
            'status' => TicketStatus::New,
            'ai_status' => AiStatus::Pending,
        ]);

        ClassifyTicketJob::dispatch($ticket);

        return redirect()
            ->route('tickets.submitted', $ticket)
            ->with('success', 'Your ticket has been submitted.');
    }

    public function submitted(Ticket $ticket): View
    {
        return view('tickets.public.submitted', compact('ticket'));
    }
}
