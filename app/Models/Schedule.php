<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    /** Status pesanan yang masih menahan kursi. */
    public const SEAT_HOLDING_STATUSES = Booking::SEAT_HOLDING;

    protected $fillable = ['movie_id', 'studio_id', 'show_date', 'show_time', 'price'];

    protected $casts = ['show_date' => 'date'];

    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Jadwal yang boleh tampil di halaman pemesanan: belum lewat, filmnya rilis
     * 2026, dan tanggal tayangnya tidak lebih awal dari tanggal mulai tayang film.
     */
    public function scopeBookable(Builder $query): Builder
    {
        return $query
            ->whereDate('schedules.show_date', '>=', now()->toDateString())
            ->whereHas('movie', fn (Builder $movie) => $movie
                ->where('release_year', 2026)
                ->where(fn (Builder $date) => $date
                    ->whereNull('movies.available_from')
                    ->orWhereColumn('movies.available_from', '<=', 'schedules.show_date')));
    }

    /**
     * Daftar kursi yang sedang terpakai pada jadwal ini (hanya pesanan valid).
     *
     * @return array<int, string>
     */
    public function takenSeats(): array
    {
        Booking::expireOverdue();

        return $this->bookings()
            ->whereIn('status', self::SEAT_HOLDING_STATUSES)
            ->pluck('seats')
            ->flatMap(fn (string $seats) => array_map('trim', explode(',', $seats)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
