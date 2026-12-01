<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlockSize extends Model
{
    use HasFactory;

    protected $fillable = [
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function productionLines(): HasMany
    {
        return $this->hasMany(ProductionLine::class);
    }

    public function deliveryLines(): HasMany
    {
        return $this->hasMany(DeliveryLine::class);
    }

    public function projectDemands(): HasMany
    {
        return $this->hasMany(ProjectDemand::class);
    }
}
