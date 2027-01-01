<?php

namespace App\Actions;

use App\Jobs\EmbedDocument;
use App\Models\Document;
use App\Models\Team;
use App\Models\User;
use App\Services\TextChunker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class StartDemo
{
    public const SAMPLE = 'sample-terms-and-conditions.md';

    public function __construct(protected TextChunker $chunker) {}

    /**
     * Create a private workspace for a visitor, with a sample document to search.
     *
     * Every visitor gets an own team, so visitors never see or delete each other's data.
     */
    public function handle(): User
    {
        return DB::transaction(function () {
            $team = Team::create(['name' => 'Demo workspace']);

            $user = $team->users()->create([
                'name' => 'Guest',
                'email' => 'guest-'.Str::lower((string) Str::ulid()).'@example.com',
                'password' => Str::random(40),
            ]);

            $document = $team->documents()->create([
                'name' => self::SAMPLE,
                'status' => Document::PROCESSING,
                'page_count' => 1,
            ]);
            $document->chunks()->createMany($this->chunker->chunk([1 => File::get(base_path('docs/'.self::SAMPLE))]));

            EmbedDocument::dispatch($document)->afterCommit();

            return $user;
        });
    }
}
