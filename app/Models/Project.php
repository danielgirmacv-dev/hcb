<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function demands(): HasMany
    {
        return $this->hasMany(ProjectDemand::class);
    }

    public function nameMappings(): HasMany
    {
        return $this->hasMany(ProjectNameMapping::class);
    }
}
