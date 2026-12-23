<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'role', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function bmiHistories(): HasMany
    {
        return $this->hasMany(BmiHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function calorieHistories(): HasMany
    {
        return $this->hasMany(CalorieHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(UserFavorite::class)->latest();
    }

    public function waterLogs(): HasMany
    {
        return $this->hasMany(WaterLog::class)->orderByDesc('log_date');
    }

    public function workoutSessions(): HasMany
    {
        return $this->hasMany(WorkoutSession::class)->orderByDesc('completed_at');
    }

    public function personalizationProfile(): HasOne
    {
        return $this->hasOne(UserPersonalizationProfile::class);
    }

    public function personalRecommendations(): HasMany
    {
        return $this->hasMany(PersonalRecommendation::class)->orderByDesc('generated_at')->orderByDesc('id');
    }

    public function latestPersonalRecommendation(): HasOne
    {
        return $this->hasOne(PersonalRecommendation::class)->latestOfMany('id');
    }
}
