<?php

namespace App\Models;

use App\Enums\AiStatus;
use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $team_id
 * @property int|null $assignee_id
 * @property string $customer_name
 * @property string $customer_email
 * @property string $subject
 * @property TicketStatus $status
 * @property Priority $priority
 * @property Category|null $category
 * @property string|null $summary
 * @property AiStatus $ai_status
 * @property CarbonImmutable|null $ai_requested_at
 * @property CarbonImmutable $due_at
 * @property CarbonImmutable|null $escalated_at
 * @property CarbonImmutable|null $answered_at
 * @property CarbonImmutable $created_at
 * @property-read Team $team
 * @property-read User|null $assignee
 */
#[Fillable([
    'assignee_id', 'customer_name', 'customer_email', 'subject', 'status', 'priority', 'category', 'summary',
    'ai_status', 'ai_requested_at', 'due_at', 'escalated_at', 'answered_at',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => Priority::class,
            'category' => Category::class,
            'ai_status' => AiStatus::class,
            'ai_requested_at' => 'datetime',
            'due_at' => 'datetime',
            'escalated_at' => 'datetime',
            'answered_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }
}
