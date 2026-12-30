<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tickets\ReceiveMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function store(StoreTicketRequest $request, ReceiveMessage $receive): JsonResponse
    {
        $ticket = $receive->open($request->user()->team, $request->ticket(), $this->idempotencyKey($request));

        return $this->respond($ticket);
    }

    public function reply(Request $request, Ticket $ticket, ReceiveMessage $receive): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        return $this->respond($receive->reply($ticket, $data['body'], $this->idempotencyKey($request)));
    }

    protected function idempotencyKey(Request $request): string
    {
        $key = (string) $request->header('Idempotency-Key');

        abort_if($key === '' || strlen($key) > 100, 400, 'Send an Idempotency-Key header of 1 to 100 characters.');

        return $key;
    }

    protected function respond(Ticket $ticket): JsonResponse
    {
        return response()->json(['data' => $ticket->only(['id', 'subject', 'status', 'created_at'])], 201);
    }
}
