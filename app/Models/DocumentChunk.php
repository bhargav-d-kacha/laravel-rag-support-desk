<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $document_id
 * @property int $position
 * @property int $page
 * @property string $content
 * @property array<int, float>|null $embedding
 * @property-read Document $document
 */
#[Fillable(['position', 'page', 'content', 'embedding'])]
class DocumentChunk extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['embedding' => AsVector::class];
    }
}
