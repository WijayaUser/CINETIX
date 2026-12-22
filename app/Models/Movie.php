<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'poster_path',
        'synopsis',
        'trailer_url',
        'duration_minutes',
        'release_year',
        'available_from',
        'genre',
        'rating',
        'age_rating',
        'category',
    ];

    protected $casts = ['available_from' => 'date'];

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}
