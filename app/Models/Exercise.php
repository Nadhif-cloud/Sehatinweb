<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercise extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'category',
        'difficulty',
        'level',
        'dampak',
        'fokus',
        'hindari_untuk',
        'duration_minutes',
        'calories_burned',
        'day_of_week',
        'plan_name',
        'plan_description',
        'sets',
        'reps',
        'description',
        'steps',
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'calories_burned' => 'integer',
            'day_of_week' => 'integer',
            'steps' => 'array',
            'hindari_untuk' => 'array',
        ];
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(UserFavorite::class);
    }
}
