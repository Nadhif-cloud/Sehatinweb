<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalorieHistory extends Model
{
    protected $fillable = [
        'user_id',
        'age',
        'gender',
        'weight_kg',
        'height_cm',
        'activity_level',
        'bmr',
        'tdee',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'weight_kg' => 'float',
            'height_cm' => 'float',
            'activity_level' => 'float',
            'bmr' => 'integer',
            'tdee' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
