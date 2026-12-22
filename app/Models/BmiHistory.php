<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BmiHistory extends Model
{
    protected $fillable = [
        'user_id',
        'weight',
        'height',
        'bmi_value',
        'category',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'height' => 'float',
            'bmi_value' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
