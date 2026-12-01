<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'production_date',
        'cement_used',
        'cement_type',
        'class_type',
        'manpower',
        'mixing_ratio',
        'remarks_reason',
        'remarks_note',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'production_date' => 'date',
        'cement_used' => 'decimal:2',
        'manpower' => 'integer',
    ];

    public function productionLines(): HasMany
    {
        return $this->hasMany(ProductionLine::class);
    }

    public function lines(): HasMany
    {
        return $this->productionLines();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Day total calculated from production lines (not stored).
     */
    public function getDayTotalAttribute(): int
    {
        if ($this->relationLoaded('productionLines')) {
            return (int) $this->productionLines->sum('quantity');
        }

        return (int) $this->productionLines()->sum('quantity');
    }

    /**
     * Get quantity for a specific block size.
     */
    public function quantityForSize(int $size): int
    {
        $line = $this->relationLoaded('productionLines')
            ? $this->productionLines->first(fn ($l) => $l->blockSize?->size === $size)
            : $this->productionLines()->whereHas('blockSize', fn ($q) => $q->where('size', $size))->first();

        return (int) ($line?->quantity ?? 0);
    }
}
