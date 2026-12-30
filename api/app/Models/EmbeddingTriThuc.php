<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class EmbeddingTriThuc extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'embedding_tri_thuc';

    protected $hidden = ['vec', 'ma_luot', 'dau_noi_dung'];

    protected $casts = [
        'vec' => 'array',
        'so_chieu' => 'integer',
        'ngay_tao' => 'immutable_datetime',
        'ngay_cap_nhat' => 'immutable_datetime',
    ];

    public function chunk(): BelongsTo
    {
        return $this->belongsTo(DoanTriThuc::class, 'doan_tri_thuc_id');
    }
}
