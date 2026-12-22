<?php

namespace App\Http\Controllers;

use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Schedule;
use App\Models\Snack;

class HomeController extends Controller
{
    public function index()
    {
        $movies = Movie::query()
            ->where('release_year', 2026)
            ->orderBy('title')
            ->get();

        $cinemas = Cinema::query()
            ->with('studios')
            ->orderByRaw('distance_km IS NULL')
            ->orderBy('distance_km')
            ->orderBy('name')
            ->get();

        // Satu baris jadwal = satu film + satu studio + satu tanggal + satu jam.
        // unique('id') menjaga agar tidak ada jadwal ganda di tampilan.
        $schedules = Schedule::query()
            ->with(['movie', 'studio.cinema'])
            ->bookable()
            ->orderBy('show_date')
            ->orderBy('show_time')
            ->get()
            ->unique('id')
            ->values();

        return view('welcome', [
            'movies' => $movies,
            'cinemas' => $cinemas,
            'schedules' => $schedules,
            'schedulesByMovie' => $schedules->groupBy('movie_id'),
            'snacks' => Snack::query()->where('available', true)->orderBy('name')->get(),
        ]);
    }
}
