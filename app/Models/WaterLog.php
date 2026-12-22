<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterLog extends Model
{
    protected $fillable = [
        'user_id',
        'log_date',
        'glasses',
        'target_glasses',
    ];

    protected function casts(): array
    {
        return [
            'glasses' => 'integer',
            'target_glasses' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
