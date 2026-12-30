<?php

use App\Enums\TicketStatus;
use App\Models\IdempotencyKey;
use App\Models\Team;
use App\Models\Ticket;
use Illuminate\Support\Facades\Schedule;

Schedule::command('tickets:escalate')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('tickets:recover-stuck')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('model:prune', ['--model' => [IdempotencyKey::class]])->daily()->onOneServer();
Schedule::command('horizon:snapshot')->everyFiveMinutes()->onOneServer();

Schedule::call(fn () => Ticket::where('status', TicketStatus::Answered)
    ->where('answered_at', '<', now()->subDays(config('resolvedesk.close_answered_after_days')))
    ->update(['status' => TicketStatus::Closed])
)->name('tickets:close-answered')->hourly()->onOneServer();

Schedule::call(fn () => Team::query()->update(['ai_credits' => config('resolvedesk.monthly_ai_credits')])
)->name('teams:reset-ai-credits')->monthly()->onOneServer();
