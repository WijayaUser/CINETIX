<?php

namespace Database\Seeders;

use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Schedule;
use App\Models\Studio;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $movies = [
            [
                'title' => 'Avengers: Doomsday',
                'poster_path' => '/posters/7f9b3138-a3b4-4d90-89ba-2d5e03a1980b.jpg',
                'synopsis' => 'Para pahlawan dari berbagai penjuru harus menyatukan kekuatan saat ancaman baru membahayakan masa depan dunia.',
                'trailer_url' => 'https://www.youtube.com/watch?v=Wb8Tq_HD4E8',
                'duration_minutes' => null,
                'release_year' => 2026,
                'available_from' => '2026-12-18',
                'genre' => 'Aksi',
                'rating' => null,
                'age_rating' => '13+',
                'category' => 'Premier',
                'showings' => [[1, '11:15'], [3, '16:40'], [6, '20:30']],
            ],
            [
                'title' => 'The Super Mario Galaxy Movie',
                'poster_path' => null,
                'synopsis' => 'Mario dan teman-temannya menjelajahi berbagai dunia di galaksi untuk menghadapi ancaman baru.',
                'trailer_url' => null,
                'duration_minutes' => null,
                'release_year' => 2026,
                'available_from' => '2026-04-03',
                'genre' => 'Animasi',
                'rating' => null,
                'age_rating' => 'SU',
                'category' => 'Reguler',
                'showings' => [[1, '09:45'], [2, '13:20'], [5, '18:50']],
            ],
            [
                'title' => 'Project Hail Mary',
                'poster_path' => null,
                'synopsis' => 'Seorang astronaut terbangun jauh dari Bumi dan berusaha memecahkan misi yang menentukan nasib umat manusia.',
                'trailer_url' => null,
                'duration_minutes' => null,
                'release_year' => 2026,
                'available_from' => '2026-03-20',
                'genre' => 'Fiksi ilmiah',
                'rating' => null,
                'age_rating' => '13+',
                'category' => 'Reguler',
                'showings' => [[2, '10:30'], [4, '15:45'], [6, '21:00']],
            ],
            [
                'title' => 'Toy Story 5',
                'poster_path' => null,
                'synopsis' => 'Woody, Buzz, dan kawan-kawan beradaptasi ketika teknologi mengubah cara anak-anak bermain.',
                'trailer_url' => null,
                'duration_minutes' => null,
                'release_year' => 2026,
                'available_from' => '2026-06-19',
                'genre' => 'Animasi',
                'rating' => null,
                'age_rating' => 'SU',
                'category' => 'Reguler',
                'showings' => [[1, '12:30'], [4, '17:20'], [7, '19:45']],
            ],
            [
                'title' => 'The Odyssey',
                'poster_path' => null,
                'synopsis' => 'Odysseus menempuh perjalanan panjang untuk pulang setelah perang, melewati berbagai bahaya di laut.',
                'trailer_url' => null,
                'duration_minutes' => null,
                'release_year' => 2026,
                'available_from' => '2026-07-17',
                'genre' => 'Petualangan',
                'rating' => null,
                'age_rating' => '13+',
                'category' => 'Reguler',
                'showings' => [[3, '09:30'], [5, '14:50'], [7, '20:15']],
            ],
            [
                'title' => 'Spider-Man: Brand New Day',
                'poster_path' => null,
                'synopsis' => 'Peter Parker mencoba menata hidup baru sambil kembali menghadapi tantangan sebagai pelindung kota.',
                'trailer_url' => null,
                'duration_minutes' => null,
                'release_year' => 2026,
                'available_from' => '2026-07-31',
                'genre' => 'Aksi',
                'rating' => null,
                'age_rating' => '13+',
                'category' => 'Reguler',
                'showings' => [[2, '11:45'], [5, '16:15'], [7, '21:15']],
            ],
        ];

        $seededMovies = [];
        foreach ($movies as $movieData) {
            $showings = $movieData['showings'];
            unset($movieData['showings']);
            $seededMovies[] = [
                'movie' => Movie::updateOrCreate(['title' => $movieData['title']], $movieData),
                'showings' => $showings,
            ];
        }

        $cinemas = [
            ['name' => 'Mall SKA', 'address' => 'Jl. Soekarno-Hatta, Pekanbaru', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Mall%20SKA%20Pekanbaru', 'distance_km' => 1.2],
            ['name' => 'Living World', 'address' => 'Jl. Lintas Sumatera, Pekanbaru', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Living%20World%20Pekanbaru', 'distance_km' => 2.8],
            ['name' => 'Mall Ciputra', 'address' => 'Jl. Riau, Pekanbaru', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Mall%20Ciputra%20Pekanbaru', 'distance_km' => 3.4],
            ['name' => 'Transmart', 'address' => 'Jl. Jendral Sudirman, Pekanbaru', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Transmart%20Pekanbaru', 'distance_km' => 4.1],
            ['name' => 'Pekanbaru Exchange', 'address' => 'Jl. Ahmad Yani, Pekanbaru', 'map_url' => 'https://www.google.com/maps/search/?api=1&query=Pekanbaru%20Exchange', 'distance_km' => 5.6],
        ];

        foreach ($cinemas as $cinema) {
            $record = Cinema::firstOrCreate(['name' => $cinema['name']], $cinema);
            if ($record->distance_km === null) {
                $record->update(['distance_km' => $cinema['distance_km']]);
            }
        }

        $mallSka = Cinema::query()->where('name', 'Mall SKA')->firstOrFail();
        foreach ($seededMovies as $index => $seededMovie) {
            $movie = $seededMovie['movie'];
            $studio = Studio::firstOrCreate(
                ['cinema_id' => $mallSka->id, 'name' => 'Studio ' . ($index + 1)],
                ['seat_count' => 96],
            );

            foreach ($seededMovie['showings'] as [$daysFromToday, $showTime]) {
                Schedule::firstOrCreate(
                    [
                        'studio_id' => $studio->id,
                        'show_date' => now()->startOfDay()->addDays($daysFromToday)->toDateString(),
                        'show_time' => $showTime,
                    ],
                    ['movie_id' => $movie->id, 'price' => $movie->category === 'Premier' ? 55000 : 40000],
                );
            }
        }
    }
}
