<?php

namespace App\Models;

use App\Enums\Category;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property string $customer_name
 * @property string $question
 * @property TicketStatus $status
 * @property Priority|null $priority
 * @property Category|null $category
 * @property string|null $summary
 * @property string|null $reply
 * @property list<array{number: int, document: string, page: int, content: string, similarity: float, used: bool}>|null $sources
 * @property CarbonImmutable|null $answered_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Team $team
 */
#[Fillable(['customer_name', 'question', 'status', 'priority', 'category', 'summary', 'reply', 'sources', 'answered_at'])]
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
            'sources' => 'array',
            'answered_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Whether the AI may be asked again. Work that takes longer than five minutes is treated as lost.
     */
    public function canBeRetried(): bool
    {
        return match ($this->status) {
            TicketStatus::Answered => false,
            TicketStatus::Working => $this->updated_at->isBefore(now()->subMinutes(5)),
            default => true,
        };
    }
}
