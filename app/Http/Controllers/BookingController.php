<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Snack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'seats' => ['required', 'array', 'min:1'],
            'seats.*' => ['required', 'string', 'regex:/^[A-H](?:[1-9]|1[0-2])$/', 'distinct'],
            'payment_method' => ['required', 'in:qris,cash'],
            'snacks' => ['nullable', 'array'],
            'snacks.*.id' => ['required', 'integer', 'distinct', 'exists:snacks,id'],
            'snacks.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $booking = DB::transaction(function () use ($data) {
            $schedule = Schedule::query()
                ->with(['movie', 'studio.cinema'])
                ->lockForUpdate()
                ->findOrFail($data['schedule_id']);

            if ($schedule->show_date->lt(today())) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Jadwal ini sudah lewat. Pilih jadwal tayang yang masih tersedia.',
                ]);
            }

            if (!$schedule->movie->available_from) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Tanggal mulai tayang film belum diatur. Hubungi admin untuk memperbarui jadwal.',
                ]);
            }

            if (today()->lt($schedule->movie->available_from)) {
                throw ValidationException::withMessages([
                    'schedule_id' => 'Pemesanan film ini baru dibuka pada ' . $schedule->movie->available_from->locale('id')->translatedFormat('d F Y') . '.',
                ]);
            }

            $reservedSeats = Booking::query()
                ->where('schedule_id', $schedule->id)
                ->whereIn('status', ['Menunggu bayar', 'Berhasil'])
                ->pluck('seats')
                ->flatMap(fn (string $seats) => explode(', ', $seats))
                ->all();
            $takenSeats = array_values(array_intersect($data['seats'], $reservedSeats));
            if ($takenSeats) {
                throw ValidationException::withMessages([
                    'seats' => 'Kursi ' . implode(', ', $takenSeats) . ' baru saja dipesan. Pilih kursi lain.',
                ]);
            }

            $snackTotal = 0;
            foreach ($data['snacks'] ?? [] as $selection) {
                $snack = Snack::query()->where('available', true)->find($selection['id']);
                if (!$snack) {
                    throw ValidationException::withMessages([
                        'snacks' => 'Salah satu cemilan sudah tidak tersedia. Perbarui pilihan cemilan.',
                    ]);
                }
                $snackTotal += $snack->price * $selection['quantity'];
            }

            do {
                $code = 'CTX-' . Str::upper(Str::random(8));
            } while (Booking::where('booking_code', $code)->exists());

            return Booking::create([
                'booking_code' => $code,
                'user_id' => auth()->user() && !auth()->user()->is_admin ? auth()->id() : null,
                'schedule_id' => $schedule->id,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'movie_title' => $schedule->movie->title,
                'cinema_name' => $schedule->studio->cinema->name,
                'studio_name' => $schedule->studio->name,
                'show_date' => $schedule->show_date,
                'show_time' => $schedule->show_time,
                'seats' => implode(', ', $data['seats']),
                'total' => ($schedule->price * count($data['seats'])) + $snackTotal,
                'status' => 'Menunggu bayar',
                'payment_method' => $data['payment_method'] === 'qris' ? 'QRIS' : 'Tunai di loket',
            ]);
        });

        return response()->json([
            'message' => 'Pesanan berhasil dibuat dan masih menunggu pembayaran; pesanan belum lunas.',
            'booking' => $booking,
        ], 201);
    }

    public function history(Request $request)
    {
        return $request->user()
            ->bookings()
            ->latest()
            ->get();
    }
}
