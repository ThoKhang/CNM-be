<?php

return [
    'enabled' => filter_var(env('RAG_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'embed_provider' => env('RAG_EMBED_PROVIDER', 'gemini'),
    'gemini_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('RAG_GEMINI_MODEL', 'gemini-embedding-2'),
    // Trần tự đặt cho các tiến trình dùng chung MySQL. Không phải hạn mức do Google công bố.
    'embedding_rpm' => env('RAG_EMBED_RPM', 15),
    'embedding_rpd' => env('RAG_EMBED_RPD', env('RAG_EMBED_24H', 50)),
    'embedding_batch' => env('RAG_EMBED_BATCH', 5),
    'embedding_auto' => filter_var(env('RAG_EMBED_AUTO', false), FILTER_VALIDATE_BOOLEAN),
    // Giữ cấu hình của bộ thử OpenAI cũ tách biệt với Gemini.
    'key' => env('OPENAI_API_KEY'),
    'embed_model' => env('RAG_EMBED_MODEL', 'text-embedding-3-small'),
    'dimensions' => (int) env('RAG_DIMENSIONS', 1536),
    'answer_model' => env('RAG_ANSWER_MODEL', 'gemini-3.1-flash-lite'),
    'generation_enabled' => filter_var(env('RAG_GENERATE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'chat_enabled' => filter_var(env('RAG_CHAT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'generation_rpm' => env('RAG_GENERATE_RPM', 5),
    'generation_rpd' => env('RAG_GENERATE_RPD', 30),
    'top_k' => (int) env('RAG_TOP_K', 4),
    'max_input_chars' => (int) env('RAG_MAX_INPUT_CHARS', 1000),
    'server_budget_ms' => (int) env('RAG_SERVER_BUDGET_MS', 4500),
    'embed_cap_ms' => (int) env('RAG_EMBED_CAP_MS', 1800),
    'generate_cap_ms' => (int) env('RAG_GENERATE_CAP_MS', 2600),
];
