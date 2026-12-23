<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\Snack;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        $isQris = $data['payment_method'] === 'qris';

        $booking = DB::transaction(function () use ($data, $isQris) {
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

            $takenSeats = array_values(array_intersect($data['seats'], $schedule->takenSeats()));
            if ($takenSeats) {
                throw ValidationException::withMessages([
                    'seats' => 'Kursi ' . implode(', ', $takenSeats) . ' baru saja dipesan. Pilih kursi lain.',
                ]);
            }

            // Jam tayang ditulis dalam WIB, sedangkan aplikasi menyimpan waktu dalam UTC.
            $cashDeadline = Carbon::parse($schedule->show_date->format('Y-m-d') . ' ' . $schedule->show_time, 'Asia/Jakarta')
                ->subMinutes(Booking::CASH_DEADLINE_MINUTES)
                ->setTimezone(config('app.timezone'));

            if (!$isQris && now()->gte($cashDeadline)) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Bayar tunai ditutup 30 menit sebelum film mulai. Pilih QRIS atau beli langsung di loket.',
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
                // QRIS: status Menunggu Pembayaran + batas waktu 15 menit.
                // Tunai: langsung Menunggu Verifikasi Admin, tanpa timer.
                'status' => $isQris ? Booking::PENDING_PAYMENT : Booking::PENDING_ADMIN,
                'payment_method' => $isQris ? 'QRIS' : 'Tunai di loket',
                'expires_at' => $isQris ? now()->addMinutes(Booking::QRIS_TIMEOUT_MINUTES) : $cashDeadline,
            ]);
        });

        return response()->json([
            'message' => $isQris
                ? 'Pesanan dibuat. Selesaikan pembayaran QRIS sebelum waktu habis.'
                : 'Pesanan dibuat. Bayar di loket paling lambat 30 menit sebelum film mulai.',
            'booking' => $booking,
        ], 201);
    }

    public function seats(Schedule $schedule)
    {
        return response()->json([
            'schedule_id' => $schedule->id,
            'taken' => $schedule->takenSeats(),
        ]);
    }

    public function history(Request $request)
    {
        Booking::expireOverdue();

        return $request->user()
            ->bookings()
            ->latest()
            ->get();
    }
}
