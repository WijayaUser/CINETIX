<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="bookings-url" content="{{ route('bookings.store') }}">
    <meta name="my-bookings-url" content="{{ route('bookings.history') }}">
    <meta name="schedule-seats-url" content="{{ route('schedules.seats', ['schedule' => '__ID__']) }}">
    <meta name="is-customer-authenticated" content="{{ auth()->check() && !auth()->user()->is_admin ? 'true' : 'false' }}">
    <title>CineTix — Pemesanan Tiket Bioskop</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="topbar">
        <a class="brand" href="#" aria-label="CineTix"><span>Cine</span><strong>Tix</strong></a>
        <nav class="main-nav" aria-label="Navigasi utama">
            <button class="nav-link active" data-view="user">Film</button>
            <button class="nav-link" data-view="cinemas">Bioskop</button>
            <button class="nav-link" data-view="tickets">Tiket saya</button>
        </nav>
        <div class="account">
            @auth
                <span class="username">{{ auth()->user()->name }}</span>
                <span class="avatar" aria-label="Avatar {{ auth()->user()->name }}">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
                <form method="post" action="{{ auth()->user()->is_admin ? route('admin.logout') : route('logout') }}">@csrf<button class="account-logout" type="submit">Keluar</button></form>
            @else
                <a class="secondary account-login" href="{{ route('login') }}">Masuk</a>
            @endauth
            <a class="admin-link" href="{{ route('admin.login') }}">Masuk admin</a>
        </div>
    </header>

    <main id="userView" class="user-view">
        <div class="page-shell">
            <section class="catalog">
                <div class="catalog-toolbar">
                    <div class="tabs catalog-tabs" role="tablist">
                        <button type="button" class="tab active" role="tab" aria-selected="true" data-category-filter="all">Semua film</button>
                        <button type="button" class="tab" role="tab" aria-selected="false" data-category-filter="Premier">Premier</button>
                        <button type="button" class="tab" role="tab" aria-selected="false" data-category-filter="Reguler">Reguler</button>
                    </div>
                    <div class="filters">
                        <select id="genreFilter" aria-label="Genre">
                            <option value="">Semua genre</option>
                            @foreach ($movies->pluck('genre')->unique()->sort() as $genre)
                                <option value="{{ $genre }}">{{ $genre }}</option>
                            @endforeach
                        </select>
                        <select id="ageFilter" aria-label="Batas usia">
                            <option value="">Semua usia</option>
                            @foreach ($movies->pluck('age_rating')->unique()->sort() as $ageRating)
                                <option value="{{ $ageRating }}">{{ $ageRating }}</option>
                            @endforeach
                        </select>
                        <select id="ratingFilter" aria-label="Rating minimum">
                            <option value="">Rating 0–10</option>
                            <option value="8">8 ke atas</option>
                            <option value="7">7 ke atas</option>
                        </select>
                    </div>
                </div>

                <div class="movie-grid">
                    @forelse ($movies as $movie)
                        @php
                            $hours = $movie->duration_minutes ? intdiv($movie->duration_minutes, 60) : 0;
                            $minutes = $movie->duration_minutes ? $movie->duration_minutes % 60 : null;
                            $duration = $minutes !== null ? ($hours ? $hours . 'j ' : '') . $minutes . 'm' : 'durasi belum diumumkan';
                            $ratingLabel = $movie->rating === null ? '—' : number_format((float) $movie->rating, 1, ',', '');
                            $startingPrice = optional($schedulesByMovie->get($movie->id))->min('price');
                        @endphp
                        <article class="movie-card" tabindex="0" role="button" data-id="{{ $movie->id }}" data-movie="{{ $movie->title }}" data-poster="{{ $movie->poster_path }}" data-trailer="{{ $movie->trailer_url }}" data-rating="{{ $ratingLabel }}" data-rating-value="{{ $movie->rating ?? '' }}" data-age="{{ $movie->age_rating }}" data-genre="{{ $movie->genre }}" data-meta="{{ $movie->genre }} · {{ $duration }} · {{ $movie->release_year }}" data-category="{{ $movie->category }}" data-synopsis="{{ $movie->synopsis }}" data-available-from="{{ optional($movie->available_from)->format('Y-m-d') }}">
                            <div class="poster poster-dynamic">
                                <img class="poster-image" alt="" hidden>
                                <span class="rating">{{ $ratingLabel }}</span>
                                <span class="age {{ in_array($movie->age_rating, ['17+', '21+'], true) ? 'age-red' : '' }}">{{ $movie->age_rating }}</span>
                                <span class="poster-title">{{ $movie->title }}</span>
                            </div>
                            <div class="movie-info">
                                <h2>{{ $movie->title }}</h2>
                                <p class="meta-line">
                                    @if ($movie->category === 'Premier')<span class="premier-badge">Premier</span>@endif
                                    <span>{{ $movie->genre }}</span>
                                    <span>{{ $minutes !== null ? $duration : 'Durasi segera' }}</span>
                                </p>
                                <p class="price-line">{!! $startingPrice !== null ? 'Mulai <strong>Rp ' . number_format($startingPrice, 0, ',', '.') . '</strong>' : 'Harga belum tersedia' !!}</p>
                                <p class="availability-label">{{ $movie->available_from ? 'Tayang ' . $movie->available_from->locale('id')->translatedFormat('d M Y') : 'Tanggal tayang belum diatur' }}</p>
                            </div>
                        </article>
                    @empty
                        <p class="admin-empty-inline">Tidak ada film yang tersedia. Admin dapat menambahkan film dari halaman kelola admin.</p>
                    @endforelse
                </div>
                <p id="movieFilterEmpty" class="admin-empty-inline" hidden>Tidak ada film yang cocok dengan filter ini.</p>
            </section>
        </div>
    </main>

    <main id="ticketsView" class="view-hidden">
        <div class="page-shell">
            <h1 class="page-title">Tiket saya</h1>
            <div class="tabs ticket-tabs">
                <button type="button" class="tab active" data-status-filter="all">Semua</button>
                <button type="button" class="tab" data-status-filter="Berhasil">Berhasil</button>
                <button type="button" class="tab" data-status-filter="pending">Menunggu</button>
                <button type="button" class="tab" data-status-filter="failed">Gagal atau kedaluwarsa</button>
            </div>
            <div id="ticketList"></div>
            <p class="admin-empty-inline" id="ticketEmpty" data-filter-empty-text="Tidak ada tiket dengan status ini.">{{ auth()->check() && !auth()->user()->is_admin ? 'Belum ada riwayat tiket.' : 'Masuk atau daftar untuk menyimpan dan melihat riwayat tiket.' }}</p>
        </div>
    </main>

    <main id="cinemasView" class="view-hidden">
        <div class="page-shell">
            <h1 class="page-title">Bioskop di Pekanbaru</h1>
            <div class="cinema-grid">
                @forelse ($cinemas as $cinema)
                    <article><h2>{{ $cinema->name }}</h2><p>{{ $cinema->address }}</p><span>{{ $cinema->distance_km !== null ? number_format((float) $cinema->distance_km, 1, ',', '.') . ' km' : 'Jarak belum diatur' }} · {{ $cinema->studios->count() }} studio</span><a class="secondary map-link" href="{{ $cinema->map_url ?: 'https://www.google.com/maps/search/?api=1&query=' . urlencode($cinema->name . ' Pekanbaru') }}" target="_blank" rel="noopener noreferrer">Buka peta</a></article>
                @empty
                    <p class="admin-empty-inline">Belum ada data bioskop.</p>
                @endforelse
            </div>
        </div>
    </main>

    <main id="seatView" class="view-hidden">
        <div class="page-shell seat-shell">
            <div class="seat-heading">
                <button class="text-button" id="backToMovies">← Kembali ke film</button>
                <h1>Pilih kursi</h1>
            </div>
            <div class="seat-layout">
                <section class="seat-panel">
                    <div class="screen">Layar studio</div>
                    <div class="seat-scroll">
                        <div class="seat-map" id="seatMap" aria-label="Denah kursi"></div>
                    </div>
                    <div class="seat-legend">
                        <span><i class="seat-demo available"></i>Tersedia</span>
                        <span><i class="seat-demo selected"></i>Dipilih</span>
                        <span><i class="seat-demo booked">×</i>Sudah Dipesan</span>
                    </div>
                </section>
                <aside class="booking-summary">
                    <h2>Ringkasan pesanan</h2>
                    <p><strong id="seatMovie">Avengers: Doomsday</strong></p>
                    <p id="seatCinema">Mall SKA · Studio 4</p>
                    <p id="seatSchedule">Kamis, 3 Desember · 19.20</p>
                    <div class="summary-line"><span>Kursi terpilih</span><strong id="selectedSeats">Belum ada</strong></div>
                    <div class="summary-line"><span>Tiket</span><strong id="ticketPrice">Rp 0</strong></div>
                    <label class="booking-customer-field">Nama pemesan<input id="customerName" type="text" maxlength="255" autocomplete="name" value="{{ auth()->check() && !auth()->user()->is_admin ? auth()->user()->name : '' }}" required></label>
                    <label class="booking-customer-field">Email pemesan (opsional)<input id="customerEmail" type="email" maxlength="255" autocomplete="email" value="{{ auth()->check() && !auth()->user()->is_admin ? auth()->user()->email : '' }}"></label>
                    @forelse ($snacks as $snack)
                        <div class="food-control" data-snack-price="{{ $snack->price }}">
                            <span>{{ $snack->name }} · Rp {{ number_format($snack->price, 0, ',', '.') }}</span>
                            <div><button type="button" data-food="-" data-snack="{{ $snack->id }}" aria-label="Kurangi {{ $snack->name }}">−</button><strong id="snackCount{{ $snack->id }}">0</strong><button type="button" data-food="+" data-snack="{{ $snack->id }}" aria-label="Tambah {{ $snack->name }}">+</button></div>
                        </div>
                    @empty
                        <p class="meta">Belum ada cemilan atau minuman yang tersedia.</p>
                    @endforelse
                    <div class="summary-total"><span>Total</span><strong id="totalPrice">Rp 0</strong></div>
                    <fieldset class="payment-options">
                        <legend>Cara bayar</legend>
                        <label><input type="radio" name="payment" value="qris" checked>QRIS · bayar dalam 15 menit</label>
                        <label><input type="radio" name="payment" value="cash">Tunai di loket · verifikasi admin</label>
                    </fieldset>
                    <p class="message info payment-notice">QRIS: bayar sebelum waktu habis, kalau terlambat pesanan kedaluwarsa. Tunai: pesanan menunggu verifikasi admin tanpa batas waktu.</p>
                    <button class="primary full-width" id="payButton" disabled>Pilih kursi dulu</button>
                    <div class="message error" id="bookingMessage" hidden></div>
                    <div class="payment-box" id="paymentBox" hidden>
                        <p class="payment-box-title" id="paymentTitle"></p>
                        <p class="payment-box-meta">Kode booking <strong id="paymentCode"></strong> · <strong id="paymentTotal"></strong></p>
                        <div class="countdown" id="paymentCountdown" hidden>
                            <span>Sisa waktu bayar</span>
                            <time id="countdownText">15:00</time>
                        </div>
                        <p class="payment-box-note" id="paymentNote"></p>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <dialog id="movieDialog" class="movie-dialog">
        <button class="dialog-close" aria-label="Tutup">×</button>
        <div class="detail-layout">
            <div class="detail-poster poster-avengers"><img class="poster-image" id="detailPosterImage" alt="" hidden></div>
            <div class="detail-info">
                <div class="detail-badges"><span class="age" id="detailAge">13+</span><span class="rating" id="detailRating">— / 10</span><span class="premier" id="detailCategory">Premier</span></div>
                <h1 id="detailTitle">Avengers: Doomsday</h1>
                <p class="meta" id="detailMeta">Aksi · Durasi belum diumumkan · 2026</p>
                <p class="meta" id="detailAvailability"></p>
                <p class="synopsis" id="detailSynopsis">Para pahlawan menghadapi ancaman baru yang menguji kerja sama mereka.</p>
                <div class="trailer"><iframe id="detailTrailer" title="Trailer film" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
            </div>
        </div>
        <section class="schedule">
            <div class="schedule-heading">
                <h2>Pilih tanggal dan bioskop</h2>
                <button class="text-button" id="locationButton">Gunakan lokasi</button>
            </div>
            <div class="date-row">
                @foreach ($schedules->pluck('show_date')->unique()->sort() as $scheduleDate)
                    @php
                        $date = \Illuminate\Support\Carbon::parse($scheduleDate)->locale('id');
                        $dayLabel = $date->translatedFormat('l');
                        $dateLabel = $date->translatedFormat('l, d M');
                    @endphp
                    <button type="button" data-date="{{ $date->format('Y-m-d') }}" data-date-label="{{ $dateLabel }}">
                        <span>{{ $dayLabel }}</span><strong>{{ $date->translatedFormat('d M') }}</strong><small>{{ $date->isWeekend() ? 'Weekend' : 'Normal' }}</small>
                    </button>
                @endforeach
            </div>
            <h3 class="cinema-options-heading">Pilih mall</h3>
            <div class="cinema-options" role="group" aria-label="Pilih mall">
                @foreach ($cinemas as $cinema)
                    <button type="button" class="cinema-option" data-cinema-id="{{ $cinema->id }}" data-cinema-name="{{ $cinema->name }}">
                        <strong>{{ $cinema->name }}</strong><span>{{ $cinema->distance_km !== null ? number_format((float) $cinema->distance_km, 1, ',', '.') . ' km · ' : '' }}{{ $cinema->studios->count() }} studio</span>
                    </button>
                @endforeach
            </div>
            @foreach ($cinemas as $cinema)
                @php
                    $cinemaSchedules = $schedules->filter(fn ($schedule) => $schedule->studio && (int) $schedule->studio->cinema_id === (int) $cinema->id);
                @endphp
                <div class="schedule-row" data-cinema-id="{{ $cinema->id }}" hidden>
                    <div><strong>{{ $cinema->name }}</strong><a class="text-button map-link" href="{{ $cinema->map_url ?: 'https://www.google.com/maps/search/?api=1&query=' . urlencode($cinema->name . ' Pekanbaru') }}" target="_blank" rel="noopener noreferrer">Buka peta</a></div>
                    <div class="schedule-times">
                        @foreach ($cinemaSchedules as $schedule)
                            <button type="button" data-schedule-id="{{ $schedule->id }}" data-movie-id="{{ $schedule->movie_id }}" data-show-date="{{ $schedule->show_date->format('Y-m-d') }}" data-available-from="{{ optional($schedule->movie->available_from)->format('Y-m-d') }}" data-show-time="{{ substr($schedule->show_time, 0, 5) }}" data-studio="{{ $schedule->studio->name }}" data-price="{{ $schedule->price }}">
                                {{ substr($schedule->show_time, 0, 5) }}<small>Rp {{ number_format($schedule->price, 0, ',', '.') }}</small>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <p class="message info" id="scheduleEmpty" hidden>Belum ada jadwal untuk film dan tanggal ini. Admin dapat menambahkannya dari menu Jadwal dan harga.</p>
            <div class="schedule-actions">
                <span id="selectionSummary">Pilih jadwal tayang.</span>
                <button class="primary" id="chooseSeatsButton" disabled>Pilih jadwal dulu</button>
            </div>
        </section>
    </dialog>
    <dialog id="locationDialog" class="location-dialog" aria-labelledby="locationDialogTitle" aria-describedby="locationMessage">
        <button type="button" class="dialog-close" id="locationDialogClose" aria-label="Tutup">×</button>
        <h2 id="locationDialogTitle">Aktifkan lokasi</h2>
        <p id="locationMessage"></p>
        <div class="location-dialog-actions">
            <button type="button" class="secondary" id="locationDialogDismiss">Tutup</button>
            <button type="button" class="primary" id="locationRetry">Coba lagi</button>
            <a class="secondary location-open-link" id="locationSecureLink" href="http://localhost:8080/CINETIX.ID/public/" target="_blank" rel="noopener noreferrer" hidden>Buka versi localhost</a>
        </div>
    </dialog>
</body>
</html>
