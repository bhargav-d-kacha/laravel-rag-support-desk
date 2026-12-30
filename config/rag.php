<?php

return [

    // Changing the embedding model or dimensions requires re-indexing every document.
    'embedding_model' => env('RAG_EMBEDDING_MODEL', 'gemini-embedding-2'),
    'dimensions' => 768,

    'chat_model' => env('RAG_CHAT_MODEL', 'gemini-3.1-flash-lite'),

    'chunk_size' => 1200,
    'chunk_overlap' => 200,

    // Passages sent to the model, and the cosine similarity a passage must reach to be sent.
    'top_k' => 6,
    'min_similarity' => (float) env('RAG_MIN_SIMILARITY', 0.55),

    // Previous question / answer pairs included for follow-up questions.
    'history' => 4,

    // Limits that keep a public demo's API usage under control.
    'max_upload_kb' => (int) env('RAG_MAX_UPLOAD_KB', 4096),
    'max_pages' => 200,
    'max_documents' => 20,

];
