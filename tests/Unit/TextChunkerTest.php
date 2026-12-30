<?php

use App\Services\TextChunker;

test('short pages become one chunk each and keep their page number', function () {
    expect((new TextChunker(100, 20))->chunk([1 => 'First page.', 2 => '', 3 => 'Third page.']))->toBe([
        ['position' => 0, 'page' => 1, 'content' => 'First page.'],
        ['position' => 1, 'page' => 3, 'content' => 'Third page.'],
    ]);
});

test('long text is split within the size limit without losing words', function () {
    $words = array_map(fn (int $n) => "wörd{$n}", range(1, 500));
    $chunks = array_column((new TextChunker(200, 40))->chunk([1 => implode(' ', $words)]), 'content');

    expect(max(array_map(mb_strlen(...), $chunks)))->toBeLessThanOrEqual(200)
        ->and(array_values(array_unique(explode(' ', implode(' ', $chunks)))))->toBe($words);
});

test('neighbouring chunks overlap', function () {
    $chunks = array_column((new TextChunker(200, 40))->chunk([1 => implode(' ', range(1000, 1200))]), 'content');

    expect(array_intersect(explode(' ', $chunks[0]), explode(' ', $chunks[1])))->not->toBeEmpty();
});

test('text without any spaces is still split', function () {
    $chunks = (new TextChunker(100, 20))->chunk([1 => str_repeat('x', 1000)]);

    expect(count($chunks))->toBeGreaterThan(9)->toBeLessThan(20);
});

test('chunks prefer to end at a sentence', function () {
    $chunks = (new TextChunker(100, 10))->chunk([1 => str_repeat('a', 70).'. '.str_repeat('b', 70)]);

    expect($chunks[0]['content'])->toBe(str_repeat('a', 70).'.');
});
