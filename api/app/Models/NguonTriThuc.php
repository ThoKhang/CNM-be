<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NguonTriThuc extends Model
{
    public $timestamps = false;

    protected $table = 'nguon_tri_thuc';

    protected $casts = [
        'cong_khai' => 'boolean',
        'dang_dung' => 'boolean',
        'du_lieu_co' => 'array',
        'metadata' => 'array',
        'ngay_duyet' => 'datetime',
        'het_hieu_luc' => 'datetime',
    ];

    public function chunks(): HasMany
    {
        return $this->hasMany(DoanTriThuc::class, 'nguon_id')->orderBy('thu_tu');
    }

    public function publicMetadata(): ?array
    {
        if (! is_array($this->metadata)) {
            return null;
        }

        return array_diff_key($this->metadata, ['dau_tu_lieu' => true, 'tu_khoa' => true]);
    }

    public function needsChartReference(): bool
    {
        return $this->loai === 'bang_co' && ($this->metadata['xac_minh'] ?? null) !== 'da_doi_chieu';
    }

    public function scopePublished(Builder $query): Builder
    {
        $now = now();

        return $query->where('cong_khai', true)->where('dang_dung', true)
            ->whereNotNull('nguoi_duyet')->where('ngay_duyet', '<=', $now)
            ->where(fn (Builder $q) => $q->whereNull('het_hieu_luc')->orWhere('het_hieu_luc', '>', $now));
    }
}
