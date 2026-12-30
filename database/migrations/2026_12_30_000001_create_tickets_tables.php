<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('subject');
            $table->string('status', 20);
            $table->string('priority', 20);
            $table->string('category', 20)->nullable();
            $table->string('summary', 500)->nullable();
            $table->string('ai_status', 20);
            $table->timestamp('ai_requested_at')->nullable();
            $table->timestamp('due_at');
            $table->timestamp('escalated_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'status', 'due_at']);
            $table->index(['status', 'due_at']);
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('from_customer');
            $table->boolean('drafted_by_ai')->default(false);
            $table->string('status', 20);
            $table->text('body');
            $table->timestamps();

            $table->index(['status', 'updated_at']);
        });

        Schema::create('citations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_chunk_id')->constrained()->cascadeOnDelete();
            $table->float('similarity');

            $table->unique(['ticket_message_id', 'document_chunk_id']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->char('request_hash', 64);
            $table->timestamp('created_at')->index();

            // The guarantee behind idempotent requests: only one of several simultaneous requests can insert the key.
            $table->unique(['team_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('citations');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
    }
};
