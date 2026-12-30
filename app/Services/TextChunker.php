<?php

namespace App\Services;

class TextChunker
{
    public function __construct(protected int $size, protected int $overlap) {}

    /**
     * Split pages into overlapping passages that end on natural boundaries.
     *
     * Passages never span pages, so each one can be cited by page number.
     *
     * @param  array<int, string>  $pages
     * @return list<array{position: int, page: int, content: string}>
     */
    public function chunk(array $pages): array
    {
        $chunks = [];

        foreach ($pages as $page => $text) {
            foreach ($this->split($text) as $content) {
                $chunks[] = ['position' => count($chunks), 'page' => $page, 'content' => $content];
            }
        }

        return $chunks;
    }

    /** @return list<string> */
    protected function split(string $text): array
    {
        $chunks = [];
        $length = mb_strlen($text);
        $start = 0;

        while ($start < $length) {
            $window = mb_substr($text, $start, $this->size);
            $end = $start + $this->size >= $length ? $length : $start + $this->boundary($window);

            $content = trim(mb_substr($text, $start, $end - $start));

            if ($content !== '') {
                $chunks[] = $content;
            }

            if ($end >= $length) {
                break;
            }

            $start = $this->overlapStart($text, $start, $end);
        }

        return $chunks;
    }

    /**
     * Find the last paragraph, sentence, line or word break in the second half of the window.
     */
    protected function boundary(string $window): int
    {
        $length = mb_strlen($window);

        foreach (["\n\n", '. ', "\n", ' '] as $separator) {
            $position = mb_strrpos($window, $separator);

            if ($position !== false && $position >= $length / 2) {
                return $position + mb_strlen($separator);
            }
        }

        return $length;
    }

    /**
     * Step back from the end by the overlap, then forward to the start of a word.
     */
    protected function overlapStart(string $text, int $start, int $end): int
    {
        $from = max($start + 1, $end - $this->overlap);

        if (preg_match('/\s/u', mb_substr($text, $from, $end - $from), $match, PREG_OFFSET_CAPTURE)) {
            $before = substr(mb_substr($text, $from, $end - $from), 0, $match[0][1]);

            return $from + mb_strlen($before) + 1;
        }

        return $from;
    }
}
