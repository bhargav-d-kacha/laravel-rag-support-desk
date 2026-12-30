<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\DocumentChunk;
use App\Services\Embedder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Throwable;

#[DeleteWhenMissingModels]
class EmbedDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 55;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public Document $document) {}

    /**
     * Only passages without an embedding are sent, so a retry continues where the last attempt stopped.
     */
    public function handle(Embedder $embedder): void
    {
        $this->document->chunks()->whereNull('embedding')->chunkById(50, function (Collection $chunks) use ($embedder) {
            $vectors = $embedder->passages(array_values($chunks->pluck('content')->all()));

            $chunks->values()->each(
                fn (DocumentChunk $chunk, int $index) => $chunk->update(['embedding' => $vectors[$index]])
            );
        });

        $this->document->update(['status' => Document::READY]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->document->update(['status' => Document::FAILED]);
    }
}
