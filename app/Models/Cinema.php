<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cinema extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'address', 'map_url', 'distance_km'];

    public function studios()
    {
        return $this->hasMany(Studio::class);
    }
}
