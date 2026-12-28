<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TinNhanChat extends Model
{
    public const CREATED_AT = 'thoi_gian_gui';

    public const UPDATED_AT = null;

    protected $table = 'tin_nhan_chat';

    protected $primaryKey = 'ma_tin_nhan';

    protected $keyType = 'string';

    protected $fillable = ['ma_yeu_cau', 'nguoi_gui', 'noi_dung', 'trang_thai'];

    protected $casts = [
        'du_lieu_goi_y' => 'array',
        'nguon_trich_dan' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(PhienChat::class, 'ma_phien_chat');
    }
}
