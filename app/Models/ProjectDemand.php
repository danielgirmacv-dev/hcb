<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDemand extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'block_size_id',
        'quantity',
        'period_start',
        'period_end',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'period_start' => 'date',
        'period_end' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function blockSize(): BelongsTo
    {
        return $this->belongsTo(BlockSize::class);
    }
}
