<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\ClaimTicket;
use App\Actions\Tickets\ReceiveMessage;
use App\Actions\Tickets\SendReply;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Models\DocumentChunk;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $team = $request->user()->team;
        $status = TicketStatus::tryFrom((string) $request->query('status')) ?? TicketStatus::Open;

        return Inertia::render('Dashboard', [
            'status' => $status,
            'counts' => $team->tickets()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'overdue' => $team->tickets()->where('status', TicketStatus::Open)->where('due_at', '<', now())->count(),
            'aiCredits' => $team->ai_credits,
            'tickets' => $team->tickets()
                ->with('assignee:id,name')
                ->where('status', $status)
                ->orderBy('due_at', $status === TicketStatus::Open ? 'asc' : 'desc')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tickets/Create');
    }

    public function store(StoreTicketRequest $request, ReceiveMessage $receive): RedirectResponse
    {
        return to_route('tickets.show', $receive->open($request->user()->team, $request->ticket()));
    }

    public function show(Ticket $ticket): Response
    {
        return Inertia::render('tickets/Show', [
            'ticket' => $ticket->load('assignee:id,name'),
            'messages' => $ticket->messages()
                ->with(['user:id,name', 'citations.document:id,name'])
                ->oldest('id')
                ->get()
                ->map(fn (TicketMessage $message) => [
                    ...$message->only(['id', 'from_customer', 'drafted_by_ai', 'status', 'body', 'created_at']),
                    'author' => $message->user?->name,
                    'citations' => $message->citations->map(fn (DocumentChunk $chunk) => [
                        'id' => $chunk->id,
                        'document' => $chunk->document->name,
                        'page' => $chunk->page,
                        'content' => $chunk->content,
                    ]),
                ]),
        ]);
    }

    public function claim(Request $request, Ticket $ticket, ClaimTicket $claim): RedirectResponse
    {
        $claim->handle($ticket, $request->user());

        return back();
    }

    public function release(Request $request, Ticket $ticket, ClaimTicket $claim): RedirectResponse
    {
        $claim->release($ticket, $request->user());

        return back();
    }

    public function reply(Request $request, Ticket $ticket, SendReply $send): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'last_message_id' => ['required', 'integer'],
        ]);

        $send->handle($ticket, $request->user(), $data['body'], (int) $data['last_message_id']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reply sent.')]);

        return back();
    }
}
