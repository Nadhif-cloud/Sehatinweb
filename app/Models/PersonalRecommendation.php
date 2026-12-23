<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalRecommendation extends Model
{
    protected $fillable = [
        'user_id',
        'source',
        'model_used',
        'ringkasan',
        'latihan',
        'resep',
        'target_kalori',
        'catatan_keamanan',
        'profile_snapshot',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'latihan' => 'array',
            'resep' => 'array',
            'target_kalori' => 'integer',
            'profile_snapshot' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
