<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $ticket_id
 * @property string $key
 * @property string $request_hash
 * @property-read Ticket $ticket
 */
#[Fillable(['team_id', 'ticket_id', 'key', 'request_hash'])]
class IdempotencyKey extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return $this->newQuery()->where('created_at', '<', now()->subDays(config('resolvedesk.keep_idempotency_keys_days')));
    }
}
