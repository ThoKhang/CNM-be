<?php

namespace App\Services\Rag;

use RuntimeException;

/** Chỉ chứa lý do an toàn để hiển thị, không kèm dữ liệu yêu cầu hay phản hồi thô. */
final class EmbeddingException extends RuntimeException {}
