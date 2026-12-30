<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $document_id
 * @property string $question
 * @property string $answer
 * @property list<array{number: int, id: int, page: int, content: string, similarity: float}> $sources
 */
#[Fillable(['question', 'answer', 'sources'])]
class Question extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sources' => 'array'];
    }
}
