<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'category',
        'kategori_diet',
        'alergen',
        'description',
        'prep_time_minutes',
        'calories',
        'protein_g',
        'carbs_g',
        'fat_g',
        'ingredients',
        'instructions',
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'prep_time_minutes' => 'integer',
            'calories' => 'integer',
            'protein_g' => 'integer',
            'carbs_g' => 'integer',
            'fat_g' => 'integer',
            'ingredients' => 'array',
            'instructions' => 'array',
            'kategori_diet' => 'array',
            'alergen' => 'array',
        ];
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(UserFavorite::class);
    }
}
