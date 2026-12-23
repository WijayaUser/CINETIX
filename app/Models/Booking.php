<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    public const PENDING_PAYMENT = 'Menunggu Pembayaran';      // QRIS, ada batas waktu
    public const PENDING_ADMIN = 'Menunggu Verifikasi Admin';  // Tunai di loket, tanpa timer
    public const PAID = 'Berhasil';
    public const FAILED = 'Gagal';
    public const EXPIRED = 'Kedaluwarsa';

    public const STATUSES = [self::PENDING_PAYMENT, self::PENDING_ADMIN, self::PAID, self::FAILED, self::EXPIRED];

    /** Status yang masih menahan kursi. Gagal dan Kedaluwarsa melepas kursi. */
    public const SEAT_HOLDING = [self::PENDING_PAYMENT, self::PENDING_ADMIN, self::PAID];

    public const QRIS_TIMEOUT_MINUTES = 15;
    public const CASH_DEADLINE_MINUTES = 30; // sebelum film mulai

    protected $fillable = [
        'booking_code',
        'user_id',
        'schedule_id',
        'customer_name',
        'customer_email',
        'movie_title',
        'cinema_name',
        'studio_name',
        'show_date',
        'show_time',
        'seats',
        'total',
        'status',
        'payment_method',
        'expires_at',
    ];

    protected $casts = ['expires_at' => 'datetime'];

    /**
     * Pesanan QRIS yang batas waktunya lewat otomatis menjadi Kedaluwarsa,
     * sehingga kursinya bisa dipesan lagi.
     */
    public static function expireOverdue(): int
    {
        return static::query()
            ->whereIn('status', [self::PENDING_PAYMENT, self::PENDING_ADMIN])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => self::EXPIRED]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
