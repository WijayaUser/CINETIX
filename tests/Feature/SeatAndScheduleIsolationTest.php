<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Schedule;
use App\Models\Studio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SeatAndScheduleIsolationTest extends TestCase
{
    use DatabaseTransactions;

    private function movie(string $title): Movie
    {
        return Movie::create([
            'title' => $title,
            'synopsis' => 'Film uji.',
            'release_year' => 2026,
            'available_from' => now()->subDay()->toDateString(),
            'genre' => 'Drama',
            'age_rating' => '13+',
            'category' => 'Reguler',
        ]);
    }

    private function schedule(Movie $movie, Studio $studio, string $time): Schedule
    {
        return Schedule::create([
            'movie_id' => $movie->id,
            'studio_id' => $studio->id,
            'show_date' => now()->addDay()->toDateString(),
            'show_time' => $time,
            'price' => 40000,
        ]);
    }

    private function booking(Schedule $schedule, string $seats, string $status): Booking
    {
        return Booking::create([
            'booking_code' => 'CTX-' . strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'schedule_id' => $schedule->id,
            'customer_name' => 'Pelanggan Uji',
            'movie_title' => $schedule->movie->title,
            'cinema_name' => 'Bioskop uji',
            'studio_name' => 'Studio uji',
            'show_date' => $schedule->show_date,
            'show_time' => $schedule->show_time,
            'seats' => $seats,
            'total' => 40000,
            'status' => $status,
            'payment_method' => 'QRIS',
        ]);
    }

    public function test_seat_endpoint_lists_only_seats_held_by_valid_bookings_of_that_schedule(): void
    {
        $studio = Studio::create([
            'cinema_id' => Cinema::create(['name' => 'Bioskop kursi uji', 'address' => 'Pekanbaru'])->id,
            'name' => 'Studio kursi uji',
            'seat_count' => 96,
        ]);
        $movie = $this->movie('Film kursi uji');
        $schedule = $this->schedule($movie, $studio, '10:00');
        $otherSchedule = $this->schedule($movie, $studio, '13:00');

        $this->booking($schedule, 'A1, A2', 'Menunggu Pembayaran');
        $this->booking($schedule, 'B3', 'Berhasil');
        $this->booking($schedule, 'C4', 'Gagal');
        $this->booking($schedule, 'D5', 'Kedaluwarsa');
        $this->booking($otherSchedule, 'E6', 'Berhasil');

        $taken = $this->getJson(route('schedules.seats', $schedule))
            ->assertOk()
            ->json('taken');

        sort($taken);
        $this->assertSame(['A1', 'A2', 'B3'], $taken);
    }

    public function test_seat_endpoint_returns_empty_list_when_nothing_is_booked(): void
    {
        $studio = Studio::create([
            'cinema_id' => Cinema::create(['name' => 'Bioskop kosong uji', 'address' => 'Pekanbaru'])->id,
            'name' => 'Studio kosong uji',
            'seat_count' => 96,
        ]);
        $schedule = $this->schedule($this->movie('Film kosong uji'), $studio, '10:00');

        $this->getJson(route('schedules.seats', $schedule))->assertOk()->assertExactJson([
            'schedule_id' => $schedule->id,
            'taken' => [],
        ]);
    }

    public function test_expired_booking_releases_its_seat_for_a_new_booking(): void
    {
        $studio = Studio::create([
            'cinema_id' => Cinema::create(['name' => 'Bioskop lepas uji', 'address' => 'Pekanbaru'])->id,
            'name' => 'Studio lepas uji',
            'seat_count' => 96,
        ]);
        $schedule = $this->schedule($this->movie('Film lepas uji'), $studio, '10:00');
        $booking = $this->booking($schedule, 'A1', 'Menunggu Pembayaran');
        $payload = [
            'schedule_id' => $schedule->id,
            'customer_name' => 'Pelanggan Uji',
            'seats' => ['A1'],
            'payment_method' => 'qris',
        ];

        $this->postJson('/bookings', $payload)->assertUnprocessable()->assertJsonValidationErrors('seats');

        $booking->update(['status' => 'Kedaluwarsa']);

        $this->postJson('/bookings', $payload)->assertCreated();
    }

    public function test_home_page_ties_every_showtime_to_its_own_movie(): void
    {
        $studio = Studio::create([
            'cinema_id' => Cinema::create(['name' => 'Bioskop isolasi uji', 'address' => 'Pekanbaru'])->id,
            'name' => 'Studio isolasi uji',
            'seat_count' => 96,
        ]);
        $movieA = $this->movie('Film A isolasi');
        $movieB = $this->movie('Film B isolasi');
        $scheduleA = $this->schedule($movieA, $studio, '10:00');
        $scheduleB = $this->schedule($movieB, $studio, '13:00');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString(
            'data-schedule-id="' . $scheduleA->id . '" data-movie-id="' . $movieA->id . '"',
            $html
        );
        $this->assertStringContainsString(
            'data-schedule-id="' . $scheduleB->id . '" data-movie-id="' . $movieB->id . '"',
            $html
        );
        $this->assertSame(1, substr_count($html, 'data-schedule-id="' . $scheduleA->id . '"'));
        $this->assertSame(1, substr_count($html, 'data-schedule-id="' . $scheduleB->id . '"'));
    }
}
