<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'production_entry_id',
        'block_size_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function productionEntry(): BelongsTo
    {
        return $this->belongsTo(ProductionEntry::class);
    }

    public function blockSize(): BelongsTo
    {
        return $this->belongsTo(BlockSize::class);
    }
}
