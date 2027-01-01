<?php

namespace App\Console\Commands;

use App\Jobs\EmbedDocument;
use App\Models\Document;
use App\Models\Team;
use App\Services\Retriever;
use App\Services\TextChunker;
use Closure;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Laravel\Ai\Exceptions\RateLimitedException;
use Throwable;

#[Signature('rag:evaluate
    {path=tests/fixtures/rag : Folder with knowledge-base.md and questions.json}
    {--min-hit-rate=90 : Fail when fewer questions, in percent, find their passage}')]
#[Description('Measure how often retrieval finds the right passage, using the real embedding model')]
class EvaluateRetrieval extends Command
{
    private const THRESHOLDS = [0.45, 0.5, 0.55, 0.6, 0.65, 0.7, 0.75, 0.8];

    private const BATCH = 22;

    public function handle(Retriever $retriever, TextChunker $chunker): int
    {
        $path = base_path($this->argument('path'));
        $chunks = $chunker->chunk([1 => File::get("{$path}/knowledge-base.md")]);

        /** @var list<array{subject: string, body: string, expected: string|null}> $questions */
        $questions = File::json("{$path}/questions.json", JSON_THROW_ON_ERROR);

        foreach ($questions as $question) {
            if ($question['expected'] !== null && ! $this->contains($chunks, $question['expected'])) {
                $this->components->error("No passage contains \"{$question['expected']}\".");

                return self::FAILURE;
            }
        }

        $threshold = (float) config('rag.min_similarity');
        $results = $this->retrieveAll($retriever, $chunks, $questions);

        $this->components->info(count($chunks).' passages, '.count($questions).' questions, top '.config('rag.top_k'));

        $this->table(
            ['Min. similarity', 'Hit rate', 'First result is right', 'Mean reciprocal rank', 'Passages per answer', 'Unanswerable with passages'],
            (new Collection([...self::THRESHOLDS, $threshold]))->unique()->sort()
                ->map(fn (float $value) => $this->row($results, $value, $value === $threshold))->all(),
        );

        $missed = $this->answerable($results)->filter(fn (array $result) => $this->rank($result, $threshold) === null);

        foreach ($missed as $result) {
            $this->components->warn("Missed: {$result['question']}");
        }

        return $this->hitRate($results, $threshold) * 100 >= (float) $this->option('min-hit-rate') ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Search a temporary knowledge base, which is rolled back afterwards.
     *
     * The similarity limit is lifted, so that every limit can be compared without asking the embedding model again.
     *
     * @param  list<array{position: int, page: int, content: string}>  $chunks
     * @param  list<array{subject: string, body: string, expected: string|null}>  $questions
     * @return Collection<int, array{question: string, expected: string|null, passages: list<array{number: int, document: string, page: int, content: string, similarity: float}>}>
     */
    private function retrieveAll(Retriever $retriever, array $chunks, array $questions): Collection
    {
        $threshold = config('rag.min_similarity');
        $cache = config('ai.caching.embeddings.cache');
        config(['rag.min_similarity' => 0.0, 'ai.caching.embeddings.cache' => true]);
        DB::beginTransaction();

        try {
            $team = Team::create(['name' => 'Retrieval evaluation']);
            $document = $team->documents()->create(['name' => 'knowledge-base.md', 'status' => Document::PROCESSING, 'page_count' => 1]);
            $document->chunks()->createMany($chunks);
            $this->withinQuota(fn () => EmbedDocument::dispatchSync($document));

            return (new Collection($questions))->chunk(self::BATCH)->flatMap(function (Collection $batch) use ($retriever, $team) {
                $batch = array_values($batch->all());
                $found = $this->withinQuota(fn () => $retriever->retrieveMany($team, array_map(
                    fn (array $question) => "{$question['subject']}: {$question['body']}",
                    $batch,
                )));

                return array_map(fn (array $question, array $passages) => [
                    'question' => "{$question['subject']}: {$question['body']}",
                    'expected' => $question['expected'],
                    'passages' => $passages,
                ], $batch, $found);
            })->values();
        } finally {
            DB::rollBack();
            config(['rag.min_similarity' => $threshold, 'ai.caching.embeddings.cache' => $cache]);
        }
    }

    /**
     * Gemini's free tier embeds 100 texts per minute, slightly less than a first run needs. Later runs use the cache.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function withinQuota(Closure $callback): mixed
    {
        return retry(2, $callback, function () {
            $this->components->info('Waiting a minute for the rate limit of the embedding model.');

            return 61_000;
        }, fn (Throwable $e) => $e instanceof RateLimitedException);
    }

    /**
     * @param  Collection<int, array{question: string, expected: string|null, passages: list<array{number: int, document: string, page: int, content: string, similarity: float}>}>  $results
     * @return list<string>
     */
    private function row(Collection $results, float $threshold, bool $isCurrent): array
    {
        $answerable = $this->answerable($results);
        $unanswerable = $results->whereNull('expected');
        $found = fn (array $result) => count(array_filter($result['passages'], fn (array $passage) => $passage['similarity'] >= $threshold));

        return [
            number_format($threshold, 2).($isCurrent ? ' (current)' : ''),
            number_format($this->hitRate($results, $threshold) * 100, 1).'%',
            number_format((float) $answerable->avg(fn (array $result) => $this->rank($result, $threshold) === 1 ? 100 : 0), 1).'%',
            number_format((float) $answerable->avg(fn (array $result) => 1 / ($this->rank($result, $threshold) ?? INF)), 3),
            number_format((float) $answerable->avg($found), 1),
            $unanswerable->filter(fn (array $result) => $found($result) > 0)->count().' of '.$unanswerable->count(),
        ];
    }

    /** @param  Collection<int, array{question: string, expected: string|null, passages: list<array{number: int, document: string, page: int, content: string, similarity: float}>}>  $results */
    private function hitRate(Collection $results, float $threshold): float
    {
        return (float) $this->answerable($results)->avg(fn (array $result) => $this->rank($result, $threshold) === null ? 0 : 1);
    }

    /**
     * @param  Collection<int, array{question: string, expected: string|null, passages: list<array{number: int, document: string, page: int, content: string, similarity: float}>}>  $results
     * @return Collection<int, array{question: string, expected: string|null, passages: list<array{number: int, document: string, page: int, content: string, similarity: float}>}>
     */
    private function answerable(Collection $results): Collection
    {
        return $results->whereNotNull('expected');
    }

    /**
     * Get the position of the first passage that contains the expected text.
     *
     * @param  array{question: string, expected: string|null, passages: list<array{number: int, document: string, page: int, content: string, similarity: float}>}  $result
     */
    private function rank(array $result, float $threshold): ?int
    {
        foreach ($result['passages'] as $passage) {
            if ($passage['similarity'] >= $threshold && str_contains($passage['content'], (string) $result['expected'])) {
                return $passage['number'];
            }
        }

        return null;
    }

    /** @param  list<array{position: int, page: int, content: string}>  $chunks */
    private function contains(array $chunks, string $text): bool
    {
        return array_any($chunks, fn (array $chunk) => str_contains($chunk['content'], $text));
    }
}
