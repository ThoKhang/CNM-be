<?php

return [
    'enabled' => filter_var(env('RAG_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'embed_provider' => env('RAG_EMBED_PROVIDER', 'gemini'),
    'gemini_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('RAG_GEMINI_MODEL', 'gemini-embedding-2'),
    // Giữ cấu hình của bộ thử OpenAI cũ tách biệt với Gemini.
    'key' => env('OPENAI_API_KEY'),
    'embed_model' => env('RAG_EMBED_MODEL', 'text-embedding-3-small'),
    'dimensions' => (int) env('RAG_DIMENSIONS', 1536),
    'answer_model' => env('RAG_ANSWER_MODEL', 'gpt-4.1-mini'),
    'top_k' => (int) env('RAG_TOP_K', 4),
    'max_input_chars' => (int) env('RAG_MAX_INPUT_CHARS', 1000),
    'server_budget_ms' => (int) env('RAG_SERVER_BUDGET_MS', 4500),
    'embed_cap_ms' => (int) env('RAG_EMBED_CAP_MS', 900),
    'generate_cap_ms' => (int) env('RAG_GENERATE_CAP_MS', 2600),
];
