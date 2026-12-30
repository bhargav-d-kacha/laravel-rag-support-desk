<?php

use App\Ai\Agents\DocumentAssistant;
use App\Http\Controllers\QuestionController;
use App\Models\Document;
use App\Models\User;
use Laravel\Ai\Embeddings;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->document = Document::factory()->for($this->user->team)->create();
    $this->document->chunks()->create(['position' => 0, 'page' => 1, 'content' => 'Parking is free.', 'embedding' => axis(0)]);
    $this->document->chunks()->create(['position' => 1, 'page' => 7, 'content' => 'Leave is 25 days.', 'embedding' => axis(1)]);
});

function ask(string $question, ?Document $document = null)
{
    return test()->postJson(route('documents.questions.store', $document ?? test()->document), compact('question'));
}

test('the answer is streamed and saved with only the matching passage', function () {
    Embeddings::fake([[axis(1)]]);
    DocumentAssistant::fake(['You get 25 days [1].']);

    $body = ask('How much leave do I get?')->assertOk()->streamedContent();

    expect($body)->toContain('"type":"sources"', '"type":"done"');

    DocumentAssistant::assertPrompted(fn ($prompt) => $prompt->contains('[1] (page 7)')
        && $prompt->contains('Leave is 25 days.')
        && ! $prompt->contains('Parking'));

    $saved = $this->document->questions()->sole();

    expect($saved->answer)->toBe('You get 25 days [1].')
        ->and($saved->sources)->toHaveCount(1)
        ->and($saved->sources[0]['page'])->toBe(7);
});

test('the model is not called when no passage is similar enough', function () {
    Embeddings::fake([[axis(5)]]);
    DocumentAssistant::fake()->preventStrayPrompts();

    ask('What is the capital of France?')->streamedContent();

    DocumentAssistant::assertNeverPrompted();
    expect($this->document->questions()->sole()->answer)->toBe(QuestionController::NOT_FOUND);
});

test('passages of other documents are never used', function () {
    $other = Document::factory()->for($this->user->team)->create();
    $other->chunks()->create(['position' => 0, 'page' => 1, 'content' => 'Secret', 'embedding' => axis(5)]);

    Embeddings::fake([[axis(5)]]);
    DocumentAssistant::fake()->preventStrayPrompts();

    expect(ask('Secret?')->streamedContent())->not->toContain('Secret');
});

test('a follow-up is also searched together with the previous question', function () {
    $this->document->questions()->create(['question' => 'How much leave?', 'answer' => '25 days', 'sources' => []]);

    Embeddings::fake([[axis(5), axis(1)]]);
    DocumentAssistant::fake(['Yes [1].']);

    ask('Is that paid?')->streamedContent();

    Embeddings::assertGenerated(fn ($prompt) => $prompt->contains("How much leave?\nIs that paid?"));
    expect($this->document->questions()->latest('id')->first()->answer)->toBe('Yes [1].');
});

test('a failure is reported to the reader and nothing is saved', function () {
    Embeddings::fake(fn () => throw new RuntimeException('secret detail'));

    $body = ask('Hello?')->streamedContent();

    expect($body)->toContain('"type":"error"')->not->toContain('secret detail')
        ->and($this->document->questions()->count())->toBe(0);
});

test('questions are refused for other users, unready documents and empty text', function () {
    ask('Hi?', Document::factory()->create())->assertNotFound();
    ask('Hi?', Document::factory()->for($this->user->team)->create(['status' => Document::PROCESSING]))->assertStatus(409);
    ask('')->assertUnprocessable();
});

test('questions are rate limited', function () {
    foreach (range(1, 10) as $ignored) {
        ask('')->assertUnprocessable();
    }

    ask('')->assertTooManyRequests();
});
