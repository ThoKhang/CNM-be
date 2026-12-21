<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuKienWebhookStripe extends Model
{
    public const CHO_XU_LY = 'cho_xu_ly';

    public const DA_XU_LY = 'da_xu_ly';

    public const THAT_BAI = 'that_bai';

    public $timestamps = false;

    protected $table = 'su_kien_webhook_stripe';

    protected $primaryKey = 'ma_su_kien';

    protected $guarded = ['ma_su_kien'];

    protected function casts(): array
    {
        return [
            'du_lieu_su_kien' => 'array',
            'so_lan_xu_ly' => 'integer',
            'so_lan_yeu_cau_xu_ly_lai' => 'integer',
            'thoi_gian_tao_stripe' => 'datetime',
            'ngay_nhan' => 'datetime',
            'ngay_xu_ly' => 'datetime',
            'ngay_yeu_cau_xu_ly_lai' => 'datetime',
        ];
    }

    public function thanhToan(): BelongsTo
    {
        return $this->belongsTo(ThanhToan::class, 'ma_thanh_toan', 'ma_thanh_toan');
    }
}
