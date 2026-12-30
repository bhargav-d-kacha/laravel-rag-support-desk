<?php

namespace App\Services;

use Laravel\Ai\Embeddings;

class Embedder
{
    /**
     * @param  list<string>  $passages
     * @return list<array<int, float>>
     */
    public function passages(array $passages): array
    {
        return $this->embed(array_map(fn (string $text) => "title: none | text: {$text}", $passages));
    }

    /**
     * @param  list<string>  $questions
     * @return list<array<int, float>>
     */
    public function questions(array $questions): array
    {
        return $this->embed(array_map(fn (string $text) => "task: question answering | query: {$text}", $questions));
    }

    /**
     * @param  list<string>  $inputs
     * @return list<array<int, float>>
     */
    protected function embed(array $inputs): array
    {
        return array_values(Embeddings::for($inputs)
            ->dimensions(config('rag.dimensions'))
            ->generate(model: config('rag.embedding_model'))
            ->embeddings);
    }
}
