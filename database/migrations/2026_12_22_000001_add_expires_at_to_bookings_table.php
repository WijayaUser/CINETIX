<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom status dulu bertipe ENUM (MySQL). Diubah jadi VARCHAR supaya status baru bisa dipakai.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE bookings MODIFY status VARCHAR(40) NOT NULL DEFAULT 'Menunggu Pembayaran'");
        }

        Schema::table('bookings', function (Blueprint $table) {
            // Batas waktu bayar. Hanya diisi untuk pesanan QRIS (waktu pesan + 15 menit).
            $table->dateTime('expires_at')->nullable()->after('payment_method');
        });

        DB::table('bookings')->where('status', 'Menunggu bayar')->update(['status' => 'Menunggu Pembayaran']);
    }

    public function down(): void
    {
        DB::table('bookings')->where('status', 'Menunggu Pembayaran')->update(['status' => 'Menunggu bayar']);
        DB::table('bookings')->where('status', 'Menunggu Verifikasi Admin')->update(['status' => 'Menunggu bayar']);

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });
    }
};
