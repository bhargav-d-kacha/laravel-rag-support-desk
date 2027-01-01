<?php

namespace App\Services;

use App\Models\Team;

class Retriever
{
    public function __construct(protected Embedder $embedder) {}

    /**
     * Find the passages of a team's documents that are closest in meaning to the question.
     *
     * @return list<array{number: int, document: string, page: int, content: string, similarity: float}>
     */
    public function retrieve(Team $team, string $question): array
    {
        return $this->retrieveMany($team, [$question])[0];
    }

    /**
     * Search for several questions with a single request to the embedding model.
     *
     * @param  list<string>  $questions
     * @return list<list<array{number: int, document: string, page: int, content: string, similarity: float}>>
     */
    public function retrieveMany(Team $team, array $questions): array
    {
        return array_map(fn (array $vector) => $this->closest($team, $vector), $this->embedder->questions($questions));
    }

    /**
     * @param  array<int, float>  $vector
     * @return list<array{number: int, document: string, page: int, content: string, similarity: float}>
     */
    protected function closest(Team $team, array $vector): array
    {
        return array_values($team->chunks()->toBase()
            ->select(['documents.name as document', 'page', 'content'])
            ->selectVectorDistance('embedding', $vector, 'distance')
            ->whereVectorSimilarTo('embedding', $vector, config('rag.min_similarity'))
            ->limit(config('rag.top_k'))
            ->get()
            ->values()
            ->map(fn (object $row, int $index) => [
                'number' => $index + 1,
                'document' => (string) $row->document,
                'page' => (int) $row->page,
                'content' => (string) $row->content,
                'similarity' => round(1 - (float) $row->distance, 3),
            ])
            ->all());
    }
}
