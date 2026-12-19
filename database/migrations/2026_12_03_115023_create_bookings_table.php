<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code')->unique();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('movie_title');
            $table->string('cinema_name');
            $table->string('studio_name');
            $table->date('show_date');
            $table->time('show_time');
            $table->string('seats');
            $table->unsignedInteger('total');
            $table->enum('status', ['Menunggu bayar', 'Berhasil', 'Gagal', 'Kedaluwarsa'])->default('Menunggu bayar');
            $table->enum('payment_method', ['QRIS', 'Tunai di loket']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
