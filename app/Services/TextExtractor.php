<?php

namespace App\Services;

use App\Exceptions\UnreadableDocument;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser;
use Throwable;

class TextExtractor
{
    /**
     * Get the text of each page, keyed by page number.
     *
     * @return array<int, string>
     *
     * @throws UnreadableDocument
     */
    public function extract(UploadedFile $file): array
    {
        $pages = $file->getMimeType() === 'application/pdf'
            ? $this->pdfPages($file)
            : [1 => $file->getContent()];

        $pages = array_map(fn (string $text) => $this->clean($text), $pages);

        if (implode('', $pages) === '') {
            throw new UnreadableDocument('No text was found in this file. Scanned documents are not supported.');
        }

        return $pages;
    }

    /** @return array<int, string> */
    protected function pdfPages(UploadedFile $file): array
    {
        try {
            $pages = (new Parser)->parseContent($file->getContent())->getPages();
        } catch (Throwable $e) {
            throw new UnreadableDocument('This PDF could not be read. It may be damaged or password protected.', previous: $e);
        }

        if (count($pages) > config('rag.max_pages')) {
            throw new UnreadableDocument('This PDF has more than '.config('rag.max_pages').' pages.');
        }

        $text = [];

        foreach (array_values($pages) as $index => $page) {
            try {
                $text[$index + 1] = $page->getText();
            } catch (Throwable $e) {
                throw new UnreadableDocument('Page '.($index + 1).' of this PDF could not be read.', previous: $e);
            }
        }

        return $text;
    }

    protected function clean(string $text): string
    {
        $text = str_replace("\0", '', mb_scrub($text, 'UTF-8'));
        $text = preg_replace(['/\r\n?/', '/[^\S\n]+/u', '/ ?\n ?/', '/\n{3,}/'], ["\n", ' ', "\n", "\n\n"], $text) ?? '';

        return trim($text);
    }
}
