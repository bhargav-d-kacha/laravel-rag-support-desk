<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keep a ticket's question, draft and sources in one row instead of four tables. This cannot be reversed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->text('question')->nullable()->after('customer_name');
            $table->text('reply')->nullable();
            $table->json('sources')->nullable();
            $table->index(['team_id', 'status']);
        });

        DB::table('tickets')->orderBy('id')->each(fn (stdClass $ticket) => $this->convert($ticket));

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['team_id', 'status', 'due_at']);
            $table->dropIndex(['status', 'due_at']);
            $table->dropConstrainedForeignId('assignee_id');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['customer_email', 'subject', 'ai_status', 'ai_requested_at', 'due_at', 'escalated_at']);
            $table->text('question')->nullable(false)->change();
            $table->string('priority', 20)->nullable()->change();
        });

        Schema::table('teams', fn (Blueprint $table) => $table->dropColumn('ai_credits'));

        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('citations');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('questions');
    }

    protected function convert(stdClass $ticket): void
    {
        $messages = DB::table('ticket_messages')->where('ticket_id', $ticket->id)->orderBy('id')->get();
        $reply = $messages->where('from_customer', false)->last();

        $sources = $reply === null ? [] : DB::table('citations')
            ->join('document_chunks', 'document_chunks.id', '=', 'citations.document_chunk_id')
            ->join('documents', 'documents.id', '=', 'document_chunks.document_id')
            ->where('ticket_message_id', $reply->id)
            ->orderByDesc('similarity')
            ->get(['documents.name as document', 'page', 'content', 'similarity'])
            ->map(fn (stdClass $source, int $index) => ['number' => $index + 1, ...(array) $source, 'used' => true])
            ->all();

        DB::table('tickets')->where('id', $ticket->id)->update([
            'question' => $messages->where('from_customer', true)->pluck('body')->prepend($ticket->subject)->implode("\n\n"),
            'reply' => $reply?->body,
            'sources' => json_encode($sources, JSON_THROW_ON_ERROR),
            'status' => match (true) {
                $ticket->status !== 'open' => 'answered',
                $reply !== null => 'drafted',
                default => 'no_answer',
            },
        ]);
    }
};
