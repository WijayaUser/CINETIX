<?php

namespace Tests\Feature;

use App\Models\Movie;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MovieCatalogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_catalog_only_displays_2026_releases(): void
    {
        Movie::create([
            'title' => 'Film Katalog Tahun 2026',
            'synopsis' => 'Film rilisan 2026 untuk pengujian katalog.',
            'release_year' => 2026,
            'genre' => 'Drama',
            'age_rating' => '13+',
            'category' => 'Reguler',
        ]);
        Movie::create([
            'title' => 'Film Katalog Tahun 2025',
            'synopsis' => 'Film rilisan 2025 untuk pengujian katalog.',
            'release_year' => 2025,
            'genre' => 'Drama',
            'age_rating' => '13+',
            'category' => 'Reguler',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Film Katalog Tahun 2026')
            ->assertDontSee('Film Katalog Tahun 2025');
    }
}
