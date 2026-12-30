<?php

namespace App\Models;

use App\Enums\MessageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $ticket_id
 * @property int|null $user_id
 * @property bool $from_customer
 * @property bool $drafted_by_ai
 * @property MessageStatus $status
 * @property string $body
 * @property-read Ticket $ticket
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'from_customer', 'drafted_by_ai', 'status', 'body'])]
class TicketMessage extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'from_customer' => 'boolean',
            'drafted_by_ai' => 'boolean',
            'status' => MessageStatus::class,
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The knowledge base passages this reply is based on.
     *
     * @return BelongsToMany<DocumentChunk, $this>
     */
    public function citations(): BelongsToMany
    {
        return $this->belongsToMany(DocumentChunk::class, 'citations')->withPivot('similarity');
    }
}
