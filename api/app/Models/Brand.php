<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['ten_thuong_hieu', 'duong_dan_tinh', 'quoc_gia', 'logo_url', 'trang_thai_hien_thi'])]
class Brand extends Model
{
    public $timestamps = false;

    protected $table = 'thuong_hieu';

    protected $primaryKey = 'ma_thuong_hieu';

    protected $keyType = 'string';

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'ma_thuong_hieu');
    }

    protected function casts(): array
    {
        return [
            'trang_thai_hien_thi' => 'boolean',
        ];
    }
}
