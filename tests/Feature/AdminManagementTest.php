<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_update_and_delete_a_movie(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $movie = [
            'title' => 'Film uji admin',
            'synopsis' => 'Ringkasan film untuk menguji formulir admin.',
            'trailer_url' => 'https://www.youtube.com/watch?v=Way9Dexny3w',
            'duration_minutes' => 100,
            'release_year' => 2026,
            'available_from' => now()->toDateString(),
            'genre' => 'Drama',
            'rating' => 7.5,
            'age_rating' => '13+',
            'category' => 'Reguler',
        ];

        $created = $this->postJson('/admin/data/movies', $movie)
            ->assertCreated()
            ->assertJsonPath('record.title', 'Film uji admin')
            ->json('record');

        $this->putJson('/admin/data/movies/' . $created['id'], [...$movie, 'title' => 'Film hasil ubah'])
            ->assertOk()
            ->assertJsonPath('record.title', 'Film hasil ubah');

        $this->deleteJson('/admin/data/movies/' . $created['id'])->assertOk();
        $this->assertDatabaseMissing('movies', ['id' => $created['id']]);
    }

    public function test_admin_routes_require_an_admin_account(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->getJson('/admin/data/movies')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_sign_in_and_open_the_management_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Film');
    }

    public function test_regular_account_cannot_access_admin_data(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]));

        $this->get('/admin')->assertForbidden();
    }
}
