<?php

namespace App\Http\Controllers;

use App\Exceptions\UnreadableDocument;
use App\Http\Requests\StoreDocumentRequest;
use App\Jobs\EmbedDocument;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Services\TextChunker;
use App\Services\TextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('documents/Index', [
            'documents' => $request->user()->team->documents()->latest('id')->get(['id', 'name', 'status', 'page_count', 'created_at']),
            'maxUploadKb' => StoreDocumentRequest::maxKilobytes(),
        ]);
    }

    public function store(StoreDocumentRequest $request, TextExtractor $extractor, TextChunker $chunker): RedirectResponse
    {
        $file = $request->file('file');

        try {
            $pages = $extractor->extract($file);
        } catch (UnreadableDocument $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $document = DB::transaction(function () use ($request, $file, $pages, $chunker) {
            $document = $request->user()->team->documents()->create([
                'name' => Str::limit($file->getClientOriginalName(), 200),
                'status' => Document::PROCESSING,
                'page_count' => count($pages),
            ]);

            foreach (array_chunk($chunker->chunk($pages), 200) as $chunks) {
                $document->chunks()->insert(array_map(
                    fn (array $chunk) => ['document_id' => $document->id, ...$chunk],
                    $chunks,
                ));
            }

            return $document;
        });

        EmbedDocument::dispatch($document);

        return to_route('documents.show', $document);
    }

    public function show(Document $document): Response
    {
        return Inertia::render('documents/Show', [
            'document' => $document->only(['id', 'name', 'status', 'page_count']),
            'dimensions' => config('rag.dimensions'),
            'passages' => $document->chunks()->orderBy('position')->limit(100)->get()->map(fn (DocumentChunk $chunk) => [
                ...$chunk->only(['id', 'page', 'content']),
                'vector' => $chunk->embedding === null ? null : array_slice($chunk->embedding, 0, 4),
            ]),
        ]);
    }

    public function destroy(Document $document): RedirectResponse
    {
        $document->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document deleted.')]);

        return to_route('documents.index');
    }
}
