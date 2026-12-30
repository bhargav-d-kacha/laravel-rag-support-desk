<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Team;
use Illuminate\Support\Collection;

class Retriever
{
    public function __construct(protected Embedder $embedder) {}

    /**
     * Find the passages of a document, or of a team's whole knowledge base, that are most similar to the question.
     *
     * Text such as "why is that?" has little meaning alone, so it is also searched together with its context.
     *
     * @return list<array{number: int, id: int, page: int, content: string, similarity: float}>
     */
    public function retrieve(Document|Team $scope, string $question, ?string $context = null): array
    {
        return $this->retrieveMany($scope, [['question' => $question, 'context' => $context]])[0];
    }

    /**
     * Answer several searches with a single request to the embedding model.
     *
     * @param  list<array{question: string, context: string|null}>  $searches
     * @return list<list<array{number: int, id: int, page: int, content: string, similarity: float}>>
     */
    public function retrieveMany(Document|Team $scope, array $searches): array
    {
        if ($searches === []) {
            return [];
        }

        $queries = array_map(fn (array $search) => $search['context'] === null
            ? [$search['question']]
            : [$search['question'], "{$search['context']}\n{$search['question']}"], $searches);

        $vectors = $this->embedder->questions(array_merge(...$queries));

        return array_map(function (array $texts) use ($scope, &$vectors) {
            return $this->closest($scope, array_splice($vectors, 0, count($texts)));
        }, $queries);
    }

    /**
     * @param  list<array<int, float>>  $vectors
     * @return list<array{number: int, id: int, page: int, content: string, similarity: float}>
     */
    protected function closest(Document|Team $scope, array $vectors): array
    {
        return array_values((new Collection($vectors))
            ->flatMap(fn (array $vector) => $this->search($scope, $vector))
            ->sortByDesc('similarity')
            ->unique('id')
            ->take(config('rag.top_k'))
            ->values()
            ->map(fn (array $match, int $index) => [
                'number' => $index + 1,
                'id' => $match['id'],
                'page' => $match['page'],
                'content' => $match['content'],
                'similarity' => round($match['similarity'], 3),
            ])
            ->all());
    }

    /**
     * @param  array<int, float>  $vector
     * @return list<array{id: int, page: int, content: string, similarity: float}>
     */
    protected function search(Document|Team $scope, array $vector): array
    {
        return array_values($scope->chunks()->toBase()
            ->select(['document_chunks.id', 'page', 'content'])
            ->selectVectorDistance('embedding', $vector, 'distance')
            ->whereVectorSimilarTo('embedding', $vector, config('rag.min_similarity'))
            ->limit(config('rag.top_k'))
            ->get()
            ->map(fn (object $row) => [
                'id' => (int) $row->id,
                'page' => (int) $row->page,
                'content' => (string) $row->content,
                'similarity' => 1 - (float) $row->distance,
            ])
            ->all());
    }
}
