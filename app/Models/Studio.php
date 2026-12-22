<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Studio extends Model
{
    use HasFactory;

    protected $fillable = ['cinema_id', 'name', 'seat_count'];

    public function cinema()
    {
        return $this->belongsTo(Cinema::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}
