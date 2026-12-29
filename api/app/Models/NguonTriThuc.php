<?php

namespace App\Models;

use App\Services\Rag\GuideEvidence;
use Carbon\CarbonInterface;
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

        $public = array_diff_key($this->metadata, ['dau_tu_lieu' => true, 'tu_khoa' => true, 'doi_chieu_ky_thuat' => true]);
        if ($evidence = GuideEvidence::details($this->ma_nguon, $this->dau_noi_dung)) {
            $public['doi_chieu_ky_thuat'] = $evidence;
        }

        return $public;
    }

    public function withinEvidenceWindow(CarbonInterface $at): bool
    {
        return ! $this->het_hieu_luc?->lte($at)
            && GuideEvidence::permits($this->ma_nguon, $this->dau_noi_dung, $at);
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

    /** Dùng chung khi lấy ứng viên và khi xác nhận lại ngay trước khi trả kết quả. */
    public function scopeReadable(Builder $query, bool $preview): Builder
    {
        if (! $preview) {
            return $query->published();
        }

        return $query->whereNotExists(fn ($next) => $next->selectRaw('1')->from('nguon_tri_thuc as newer')
            ->whereColumn('newer.ma_nguon', 'nguon_tri_thuc.ma_nguon')
            ->whereColumn('newer.phien_ban', '>', 'nguon_tri_thuc.phien_ban'))
            ->where(fn ($q) => $q->where(fn ($draft) => $draft->whereNull('ngay_duyet')
                ->whereNull('nguoi_duyet')->where('dang_dung', false)->where('cong_khai', false))
                ->orWhere(fn ($active) => $active->published()))
            ->where(fn ($q) => $q->whereNull('het_hieu_luc')->orWhere('het_hieu_luc', '>', now()));
    }
}
