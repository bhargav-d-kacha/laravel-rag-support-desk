<?php

use App\Models\Team;
use Laravel\Ai\Embeddings;
use Laravel\Ai\Prompts\EmbeddingsPrompt;

/**
 * Passages lie on axis 0. Questions lie there too when they should find something, and on axis 1 when they should not.
 */
function fakeRetrieval(bool $findsAnswers): void
{
    Embeddings::fake(fn (EmbeddingsPrompt $prompt) => array_map(
        fn (string $input) => axis(str_starts_with($input, 'title:') || ($findsAnswers && ! str_contains($input, 'hiring')) ? 0 : 1),
        $prompt->inputs,
    ));
}

beforeEach(fn () => config(['rag.top_k' => 100]));

test('the evaluation passes when questions find their passage and leaves no data behind', function () {
    fakeRetrieval(findsAnswers: true);

    $this->artisan('rag:evaluate')
        ->expectsOutputToContain('100.0%')
        ->doesntExpectOutputToContain('Missed')
        ->assertSuccessful();

    expect(Team::count())->toBe(0);
});

test('the evaluation fails and names the questions that miss their passage', function () {
    fakeRetrieval(findsAnswers: false);

    $this->artisan('rag:evaluate')
        ->expectsOutputToContain('Missed: E34: My Aurora shows E34. What now?')
        ->assertFailed();
});
