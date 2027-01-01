<?php

namespace App\Http\Controllers;

use App\Actions\StartDemo;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Jobs\AnswerTicket;
use App\Models\Document;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $documents = $request->user()->team->documents()
            ->where('status', Document::READY)
            ->latest('id')
            ->pluck('name');

        return Inertia::render('Dashboard', [
            'documents' => $documents,
            'hasSample' => $documents->contains(StartDemo::SAMPLE),
            'tickets' => $request->user()->team->tickets()
                ->latest('id')
                ->limit(50)
                ->get(['id', 'customer_name', 'question', 'summary', 'status', 'priority', 'created_at']),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $request->user()->team->tickets()->create([
            ...$request->validated(),
            'status' => TicketStatus::Working,
        ]);

        $this->askAi($ticket);

        return to_route('tickets.show', $ticket);
    }

    public function show(Ticket $ticket): Response
    {
        return Inertia::render('tickets/Show', [
            'ticket' => $ticket->makeHidden('team_id'),
            'canRetry' => $ticket->canBeRetried(),
        ]);
    }

    /**
     * Search and draft again, for example after a missing document was uploaded.
     */
    public function retry(Ticket $ticket): RedirectResponse
    {
        if ($ticket->canBeRetried()) {
            $ticket->update(['status' => TicketStatus::Working, 'reply' => null, 'sources' => null]);
            $ticket->touch();

            $this->askAi($ticket);
        }

        return back();
    }

    /**
     * Approve the reply. Nothing is final until a person has done this.
     */
    public function approve(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'max:5000']]);

        // The status is checked and changed in one statement, so a double click approves once.
        $approved = Ticket::whereKey($ticket->id)
            ->whereIn('status', [TicketStatus::Drafted, TicketStatus::NoAnswer, TicketStatus::Failed])
            ->update(['status' => TicketStatus::Answered, 'reply' => $data['reply'], 'answered_at' => now()]);

        Inertia::flash('toast', $approved === 1
            ? ['type' => 'success', 'message' => __('Reply approved.')]
            : ['type' => 'error', 'message' => __('This ticket can no longer be changed.')]);

        return back();
    }

    /**
     * Without a queue worker the job runs here. An AI failure is then reported and shown on the ticket, not as an error page.
     */
    protected function askAi(Ticket $ticket): void
    {
        rescue(function () use ($ticket) {
            AnswerTicket::dispatch($ticket);
        });
    }
}
