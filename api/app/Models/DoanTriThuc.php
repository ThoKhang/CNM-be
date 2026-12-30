<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DoanTriThuc extends Model
{
    public $timestamps = false;

    protected $table = 'doan_tri_thuc';

    protected $hidden = ['vec'];

    protected $casts = ['vec' => 'array'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(NguonTriThuc::class, 'nguon_id');
    }

    public function embeddings(): HasMany
    {
        return $this->hasMany(EmbeddingTriThuc::class, 'doan_tri_thuc_id');
    }
}
