<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_can_register_and_sign_in(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk pelanggan');
        $this->get('/register')->assertOk()->assertSee('Buat akun pelanggan');

        $this->post('/register', [
            'name' => 'Pelanggan CineTix',
            'email' => 'pelanggan-cinetix@example.test',
            'password' => 'kata-sandi-aman',
            'password_confirmation' => 'kata-sandi-aman',
        ])->assertRedirect(route('home'));

        $customer = User::where('email', 'pelanggan-cinetix@example.test')->firstOrFail();
        $this->assertFalse($customer->is_admin);
        $this->assertAuthenticatedAs($customer);

        auth()->logout();
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'kata-sandi-aman',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_guest_must_sign_in_to_view_persistent_booking_history(): void
    {
        $this->get('/my-bookings')->assertRedirect(route('login'));
    }
}
