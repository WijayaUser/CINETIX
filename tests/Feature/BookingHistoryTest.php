<?php

namespace Tests\Feature;

use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Schedule;
use App\Models\Snack;
use App\Models\Studio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BookingHistoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_booking_is_saved_and_reserved_seats_cannot_be_booked_twice(): void
    {
        $movie = Movie::create([
            'title' => 'Film riwayat uji',
            'synopsis' => 'Film untuk menguji penyimpanan pesanan.',
            'duration_minutes' => 100,
            'release_year' => 2026,
            'available_from' => now()->subDay()->toDateString(),
            'genre' => 'Drama',
            'age_rating' => '13+',
            'category' => 'Reguler',
        ]);
        $cinema = Cinema::create(['name' => 'Bioskop uji riwayat', 'address' => 'Pekanbaru']);
        $studio = Studio::create(['cinema_id' => $cinema->id, 'name' => 'Studio uji', 'seat_count' => 96]);
        $schedule = Schedule::create([
            'movie_id' => $movie->id,
            'studio_id' => $studio->id,
            'show_date' => now()->addDay()->toDateString(),
            'show_time' => '17:30',
            'price' => 35000,
        ]);
        $snack = Snack::create(['name' => 'Popcorn uji', 'price' => 5000, 'available' => true]);
        $payload = [
            'schedule_id' => $schedule->id,
            'customer_name' => 'Pelanggan Uji',
            'customer_email' => 'pelanggan@example.test',
            'seats' => ['A1'],
            'snacks' => [['id' => $snack->id, 'quantity' => 2]],
            'payment_method' => 'qris',
        ];

        $customer = \App\Models\User::factory()->create(['is_admin' => false]);
        $this->actingAs($customer);

        $this->postJson('/bookings', $payload)
            ->assertCreated()
            ->assertJsonPath('booking.status', 'Menunggu Pembayaran')
            ->assertJsonPath('booking.total', 45000);
        $this->assertDatabaseHas('bookings', ['customer_email' => 'pelanggan@example.test', 'user_id' => $customer->id]);
        $this->getJson('/my-bookings')->assertOk()->assertJsonCount(1);

        $this->postJson('/bookings', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('seats');
    }

    public function test_booking_is_blocked_before_the_movie_start_date(): void
    {
        $movie = Movie::create([
            'title' => 'Film belum tayang',
            'synopsis' => 'Film untuk menguji batas tanggal pemesanan.',
            'release_year' => 2026,
            'available_from' => now()->addDay()->toDateString(),
            'genre' => 'Drama',
            'age_rating' => '13+',
            'category' => 'Reguler',
        ]);
        $cinema = Cinema::create(['name' => 'Bioskop tanggal uji', 'address' => 'Pekanbaru']);
        $studio = Studio::create(['cinema_id' => $cinema->id, 'name' => 'Studio tanggal uji', 'seat_count' => 96]);
        $schedule = Schedule::create([
            'movie_id' => $movie->id,
            'studio_id' => $studio->id,
            'show_date' => now()->addDays(2)->toDateString(),
            'show_time' => '17:30',
            'price' => 35000,
        ]);

        $this->postJson('/bookings', [
            'schedule_id' => $schedule->id,
            'customer_name' => 'Pelanggan Uji',
            'seats' => ['A1'],
            'payment_method' => 'qris',
        ])->assertUnprocessable()->assertJsonValidationErrors('schedule_id');
    }
}
