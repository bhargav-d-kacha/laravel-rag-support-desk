<?php

use App\Jobs\EmbedDocument;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Embeddings;

beforeEach(function () {
    Embeddings::fake()->preventStrayEmbeddings(false);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('an uploaded text file is chunked, embedded and ready', function () {
    $this->post(route('documents.store'), [
        'file' => UploadedFile::fake()->createWithContent('notes.txt', str_repeat('The warranty lasts two years. ', 100)),
    ])->assertRedirect();

    $document = $this->user->team->documents()->sole();

    expect($document->status)->toBe(Document::READY)
        ->and($document->name)->toBe('notes.txt')
        ->and($document->chunks()->count())->toBeGreaterThan(1)
        ->and($document->chunks()->whereNull('embedding')->count())->toBe(0)
        ->and($document->chunks()->first()->embedding)->toHaveCount(768);
});

test('text is read from a pdf with its page number', function () {
    Queue::fake();

    $this->post(route('documents.store'), [
        'file' => new UploadedFile(base_path('tests/fixtures/handbook.pdf'), 'handbook.pdf', test: true),
    ])->assertRedirect();

    $document = $this->user->team->documents()->sole();

    expect($document->page_count)->toBe(2)
        ->and($document->chunks()->where('page', 2)->value('content'))->toContain('25 days');

    Queue::assertPushed(EmbedDocument::class);
});

test('a retry only embeds the passages that are still missing', function () {
    $document = Document::factory()->for($this->user->team)->create(['status' => Document::PROCESSING]);
    $document->chunks()->create(['position' => 0, 'page' => 1, 'content' => 'done', 'embedding' => array_fill(0, 768, 0.5)]);
    $document->chunks()->create(['position' => 1, 'page' => 1, 'content' => 'missing']);

    EmbedDocument::dispatchSync($document);

    Embeddings::assertGenerated(fn ($prompt) => $prompt->contains('missing') && ! $prompt->contains('done'));
    expect($document->fresh()->status)->toBe(Document::READY);
});

test('a document is marked as failed when embedding fails', function () {
    $document = Document::factory()->for($this->user->team)->create(['status' => Document::PROCESSING]);

    (new EmbedDocument($document))->failed(new RuntimeException);

    expect($document->fresh()->status)->toBe(Document::FAILED);
});

test('unusable files are rejected', function (UploadedFile $file) {
    $this->post(route('documents.store'), ['file' => $file])->assertSessionHasErrors('file');

    expect(Document::count())->toBe(0);
})->with([
    'wrong type' => fn () => UploadedFile::fake()->create('photo.png', 10, 'image/png'),
    'too large' => fn () => UploadedFile::fake()->create('big.pdf', 50000, 'application/pdf'),
    'no text' => fn () => UploadedFile::fake()->createWithContent('blank.txt', "  \n \n "),
    'damaged pdf' => fn () => UploadedFile::fake()->createWithContent('bad.pdf', "%PDF-1.4\nnot really a pdf"),
]);

test('the number of documents per team is limited', function () {
    config(['rag.max_documents' => 1]);
    Document::factory()->for($this->user->team)->create();

    $this->post(route('documents.store'), ['file' => UploadedFile::fake()->createWithContent('a.txt', 'text')])
        ->assertSessionHasErrors('file');
});

test('users only see and delete their own documents', function () {
    $mine = Document::factory()->for($this->user->team)->create();
    $theirs = Document::factory()->create();

    $this->get(route('documents.index'))->assertInertia(fn ($page) => $page
        ->component('documents/Index')->has('documents', 1)->where('documents.0.id', $mine->id));

    $mine->chunks()->create(['position' => 0, 'page' => 1, 'content' => 'Hello', 'embedding' => axis(1)]);
    $this->get(route('documents.show', $mine))->assertInertia(fn ($page) => $page
        ->where('passages.0.content', 'Hello')->has('passages.0.vector', 4));
    $this->get(route('documents.show', $theirs))->assertNotFound();
    $this->delete(route('documents.destroy', $theirs))->assertNotFound();
    $this->delete(route('documents.destroy', $mine))->assertRedirect(route('documents.index'));

    expect(Document::pluck('id')->all())->toBe([$theirs->id]);
});

test('guests are sent to the home page', function () {
    $document = Document::factory()->create();
    auth()->logout();

    $this->get(route('documents.show', $document))->assertRedirect(route('home'));
});
