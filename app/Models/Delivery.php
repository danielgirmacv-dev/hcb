<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'delivery_date',
        'project_id',
        'mtv_no',
        'vehicle_plate',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'delivery_date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function deliveryLines(): HasMany
    {
        return $this->hasMany(DeliveryLine::class);
    }

    public function lines(): HasMany
    {
        return $this->deliveryLines();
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
     * Total blocks delivered in this delivery (not stored).
     */
    public function getTotalDeliveredAttribute(): int
    {
        if ($this->relationLoaded('deliveryLines')) {
            return (int) $this->deliveryLines->sum('quantity');
        }

        return (int) $this->deliveryLines()->sum('quantity');
    }

    /**
     * Get quantity delivered for a specific block size.
     */
    public function quantityForSize(int $size): int
    {
        $line = $this->relationLoaded('deliveryLines')
            ? $this->deliveryLines->first(fn ($l) => $l->blockSize?->size === $size)
            : $this->deliveryLines()->whereHas('blockSize', fn ($q) => $q->where('size', $size))->first();

        return (int) ($line?->quantity ?? 0);
    }
}
