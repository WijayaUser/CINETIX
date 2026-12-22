import './bootstrap';

const views = {
    user: document.querySelector('#userView'),
    tickets: document.querySelector('#ticketsView'),
    cinemas: document.querySelector('#cinemasView'),
    seat: document.querySelector('#seatView'),
};

function showView(name) {
    Object.entries(views).forEach(([key, view]) => {
        view.classList.toggle('view-hidden', key !== name);
    });
    document.querySelectorAll('.nav-link').forEach((link) => {
        link.classList.toggle('active', link.dataset.view === name);
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

document.querySelectorAll('[data-view]').forEach((control) => {
    control.addEventListener('click', (event) => {
        event.preventDefault();
        showView(control.dataset.view);
    });
});

const movieCards = [...document.querySelectorAll('.movie-card')];

function applyMovieFilters() {
    const category = document.querySelector('.catalog-tabs .tab.active')?.dataset.categoryFilter || 'all';
    const genre = document.querySelector('#genreFilter').value;
    const age = document.querySelector('#ageFilter').value;
    const minimumRating = document.querySelector('#ratingFilter').value;
    let visibleCount = 0;

    movieCards.forEach((card) => {
        const categoryMatches = category === 'all' || card.dataset.category === category;
        const genreMatches = !genre || card.dataset.genre === genre;
        const ageMatches = !age || card.dataset.age === age;
        const ratingMatches = !minimumRating
            || (card.dataset.ratingValue !== '' && Number(card.dataset.ratingValue) >= Number(minimumRating));
        card.hidden = !(categoryMatches && genreMatches && ageMatches && ratingMatches);
        if (!card.hidden) visibleCount += 1;
    });

    document.querySelector('#movieFilterEmpty').hidden = movieCards.length === 0 || visibleCount > 0;
}

function applyTicketFilter() {
    const filter = document.querySelector('.ticket-tabs .tab.active')?.dataset.statusFilter || 'all';
    const rows = [...document.querySelectorAll('#ticketList .ticket-row')];
    let visibleCount = 0;

    rows.forEach((row) => {
        const matches = filter === 'all'
            || (filter === 'failed'
                ? ['Gagal', 'Kedaluwarsa'].includes(row.dataset.status)
                : filter === 'pending'
                    ? ['Menunggu Pembayaran', 'Menunggu Verifikasi Admin'].includes(row.dataset.status)
                    : row.dataset.status === filter);
        row.hidden = !matches;
        if (matches) visibleCount += 1;
    });

    const emptyMessage = document.querySelector('#ticketEmpty');
    emptyMessage.hidden = visibleCount > 0;
    if (rows.length > 0 && visibleCount === 0) {
        emptyMessage.textContent = emptyMessage.dataset.filterEmptyText;
    }
}

document.querySelectorAll('.cinema-card').forEach((card) => {
    card.addEventListener('click', () => {
        document.querySelectorAll('.cinema-card').forEach((item) => item.classList.remove('active'));
        card.classList.add('active');
    });
});

document.querySelectorAll('.tabs').forEach((group) => {
    group.querySelectorAll('.tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            group.querySelectorAll('.tab').forEach((item) => {
                item.classList.remove('active');
                if (item.hasAttribute('aria-selected')) item.setAttribute('aria-selected', 'false');
            });
            tab.classList.add('active');
            if (tab.hasAttribute('aria-selected')) tab.setAttribute('aria-selected', 'true');

            if (group.classList.contains('catalog-tabs')) applyMovieFilters();
            if (group.classList.contains('ticket-tabs')) applyTicketFilter();
        });
    });
});

['#genreFilter', '#ageFilter', '#ratingFilter'].forEach((selector) => {
    document.querySelector(selector).addEventListener('change', applyMovieFilters);
});

// Dropdown filter berbentuk kapsul. <select> asli tetap dipakai di belakang layar,
// jadi logika filter di atas tidak berubah.
const pillSelects = [];

function enhanceFilterSelect(select) {
    const wrapper = document.createElement('div');
    wrapper.className = 'pill-select';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'pill-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    const label = document.createElement('span');
    label.className = 'pill-select-label';
    trigger.append(label);
    trigger.insertAdjacentHTML('beforeend', '<svg class="pill-select-chevron" width="12" height="8" viewBox="0 0 12 8" aria-hidden="true"><path d="M1 1.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>');

    const menu = document.createElement('ul');
    menu.className = 'pill-select-menu';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-label', select.getAttribute('aria-label') || 'Filter');
    const items = [...select.options].map((option) => {
        const item = document.createElement('li');
        item.className = 'pill-select-option';
        item.setAttribute('role', 'option');
        item.tabIndex = -1;
        item.dataset.value = option.value;
        item.textContent = option.textContent;
        menu.append(item);
        return item;
    });

    select.before(wrapper);
    wrapper.append(trigger, menu, select);
    select.classList.add('is-enhanced');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    function sync() {
        label.textContent = select.selectedOptions[0]?.textContent ?? '';
        wrapper.classList.toggle('has-value', select.value !== '');
        trigger.setAttribute('aria-label', `${select.getAttribute('aria-label') || 'Filter'}: ${label.textContent}`);
        items.forEach((item) => item.setAttribute('aria-selected', String(item.dataset.value === select.value)));
    }

    function close(returnFocus = false) {
        menu.classList.remove('show');
        wrapper.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) trigger.focus({ preventScroll: true });
    }

    function open() {
        pillSelects.forEach((other) => { if (other !== close) other(); });
        const rect = trigger.getBoundingClientRect();
        menu.style.minWidth = `${Math.max(rect.width, 170)}px`;
        const left = Math.max(12, Math.min(rect.left, window.innerWidth - menu.offsetWidth - 12));
        menu.style.left = `${left}px`;
        menu.style.top = `${rect.bottom + 8}px`;
        menu.classList.add('show');
        wrapper.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');
        (items.find((item) => item.getAttribute('aria-selected') === 'true') || items[0]).focus({ preventScroll: true });
    }

    function choose(item) {
        select.value = item.dataset.value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        sync();
        close(true);
    }

    trigger.addEventListener('click', () => (wrapper.classList.contains('open') ? close() : open()));
    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            open();
        }
    });
    items.forEach((item) => item.addEventListener('click', () => choose(item)));
    menu.addEventListener('keydown', (event) => {
        const index = items.indexOf(document.activeElement);
        if (event.key === 'ArrowDown') { event.preventDefault(); items[Math.min(index + 1, items.length - 1)].focus({ preventScroll: true }); }
        else if (event.key === 'ArrowUp') { event.preventDefault(); items[Math.max(index - 1, 0)].focus({ preventScroll: true }); }
        else if (event.key === 'Home') { event.preventDefault(); items[0].focus(); }
        else if (event.key === 'End') { event.preventDefault(); items[items.length - 1].focus(); }
        else if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); if (index >= 0) choose(items[index]); }
        else if (event.key === 'Escape') { event.preventDefault(); close(true); }
        else if (event.key === 'Tab') close();
    });
    document.addEventListener('click', (event) => { if (!wrapper.contains(event.target)) close(); });
    window.addEventListener('resize', () => close());
    window.addEventListener('scroll', (event) => { if (!menu.contains(event.target)) close(); }, true);
    pillSelects.push(close);
    sync();
}

document.querySelectorAll('.filters select').forEach(enhanceFilterSelect);

const dialog = document.querySelector('#movieDialog');

function activeDateLabel() {
    const activeDate = document.querySelector('.date-row button.active');
    return activeDate?.dataset.dateLabel || '';
}

function updateSelectionSummary() {
    const selectedRow = document.querySelector('.schedule-row:not([hidden])');
    const selectedTime = selectedRow?.querySelector('.schedule-times button.selected');
    const summary = document.querySelector('#selectionSummary');
    const chooseSeatsButton = document.querySelector('#chooseSeatsButton');
    if (!selectedRow || !selectedTime) {
        summary.textContent = 'Pilih jadwal tayang.';
        chooseSeatsButton.disabled = true;
        chooseSeatsButton.textContent = 'Pilih jadwal dulu';
        return;
    }

    const availableFrom = selectedTime.dataset.availableFrom;
    if (!availableFrom) {
        summary.textContent = 'Tanggal mulai tayang film belum diatur.';
        chooseSeatsButton.disabled = true;
        chooseSeatsButton.textContent = 'Tanggal tayang belum diatur';
        return;
    }

    const now = new Date();
    const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    if (today < availableFrom) {
        const releaseDate = new Date(`${availableFrom}T00:00:00`).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
        summary.textContent = `Pemesanan dibuka pada ${releaseDate}.`;
        chooseSeatsButton.disabled = true;
        chooseSeatsButton.textContent = 'Belum mulai tayang';
        return;
    }

    const cinema = document.querySelector('.cinema-option.active');
    summary.textContent = `${cinema.dataset.cinemaName} · ${selectedTime.dataset.studio} · ${selectedTime.dataset.showTime} · ${activeDateLabel()}`;
    chooseSeatsButton.disabled = false;
    chooseSeatsButton.textContent = 'Pilih kursi';
}

function updateScheduleVisibility() {
    const movieId = dialog.dataset.movieId;
    const date = document.querySelector('.date-row button.active')?.dataset.date;
    const cinemaId = dialog.dataset.cinemaId;
    const slots = [...document.querySelectorAll('.schedule-times button')];
    slots.forEach((slot) => {
        const visible = slot.dataset.movieId === movieId && slot.dataset.showDate === date;
        slot.hidden = !visible;
        if (!visible) slot.classList.remove('selected');
    });

    let activeRowHasSlot = false;
    document.querySelectorAll('.schedule-row').forEach((row) => {
        const rowHasSlot = row.dataset.cinemaId === cinemaId && [...row.querySelectorAll('.schedule-times button')].some((slot) => !slot.hidden);
        row.hidden = !rowHasSlot;
        if (rowHasSlot) activeRowHasSlot = true;
    });

    if (activeRowHasSlot) {
        const firstSlot = document.querySelector('.schedule-row:not([hidden]) .schedule-times button:not([hidden])');
        if (firstSlot && !document.querySelector('.schedule-row:not([hidden]) .schedule-times button.selected')) {
            firstSlot.classList.add('selected');
        }
    }

    document.querySelector('#scheduleEmpty').hidden = activeRowHasSlot;
    updateSelectionSummary();
}

function cinemaHasSlot(cinemaId, movieId, date) {
    return [...document.querySelectorAll('.schedule-row')]
        .filter((row) => row.dataset.cinemaId === String(cinemaId))
        .some((row) => [...row.querySelectorAll('.schedule-times button')]
            .some((slot) => slot.dataset.movieId === String(movieId) && slot.dataset.showDate === date));
}

function setMovieSchedules(movieId) {
    const dates = [...document.querySelectorAll('.date-row button')];
    let firstDate = null;
    dates.forEach((button) => {
        const exists = [...document.querySelectorAll('.schedule-times button')]
            .some((slot) => slot.dataset.movieId === movieId && slot.dataset.showDate === button.dataset.date);
        button.hidden = !exists;
        button.classList.remove('active');
        if (exists && !firstDate) firstDate = button;
    });

    firstDate?.classList.add('active');
    const firstOption = [...document.querySelectorAll('.cinema-option')].find((option) =>
        [...document.querySelectorAll('.schedule-times button')].some((slot) =>
            slot.dataset.movieId === movieId
            && slot.dataset.showDate === firstDate?.dataset.date
            && slot.closest('.schedule-row')?.dataset.cinemaId === option.dataset.cinemaId
        )
    );
    const fallbackOption = document.querySelector('.cinema-option');
    if (firstOption || fallbackOption) selectCinema((firstOption || fallbackOption).dataset.cinemaId);
    else updateScheduleVisibility();
}

function selectCinema(cinemaName) {
    dialog.dataset.cinemaId = cinemaName;
    document.querySelectorAll('.cinema-option').forEach((option) => {
        option.classList.toggle('active', option.dataset.cinemaId === cinemaName);
    });
    updateScheduleVisibility();
}

document.querySelectorAll('.cinema-option').forEach((option) => {
    option.addEventListener('click', () => selectCinema(option.dataset.cinemaId));
});

function setPosterImage(container, path) {
    const image = container.querySelector('.poster-image');
    const title = container.querySelector('.poster-title');
    image.hidden = !path;
    if (path) {
        image.src = path;
    } else {
        image.removeAttribute('src');
    }
    if (title) title.hidden = Boolean(path);
    image.onerror = () => {
        image.hidden = true;
        if (title) title.hidden = false;
    };
}

document.querySelectorAll('.movie-card').forEach((card) => {
    setPosterImage(card.querySelector('.poster'), card.dataset.poster);
    card.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            card.click();
        }
    });
    card.addEventListener('click', () => {
        document.querySelector('#detailTitle').textContent = card.dataset.movie;
        document.querySelector('#detailMeta').textContent = card.dataset.meta;
        document.querySelector('#detailSynopsis').textContent = card.dataset.synopsis;
        document.querySelector('#detailAvailability').textContent = card.dataset.availableFrom
            ? `Mulai tayang ${new Date(`${card.dataset.availableFrom}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}`
            : 'Tanggal tayang belum diatur';
        dialog.dataset.movieId = card.dataset.id;
        document.querySelector('#detailAge').textContent = card.dataset.age;
        document.querySelector('#detailAge').classList.toggle('age-red', ['17+', '21+'].includes(card.dataset.age));
        document.querySelector('#detailRating').textContent =
            card.dataset.rating === '—' ? 'Belum ada rating' : `${card.dataset.rating} / 10`;

        const category = document.querySelector('#detailCategory');
        category.hidden = card.dataset.category !== 'Premier';
        category.textContent = card.dataset.category;

        const posterClass = [...card.querySelector('.poster').classList]
            .find((className) => className.startsWith('poster-'));
        const detailPoster = document.querySelector('.detail-poster');
        detailPoster.className = `detail-poster ${posterClass}`;
        setPosterImage(detailPoster, card.dataset.poster);

        const trailer = document.querySelector('#detailTrailer');
        trailer.title = `Trailer ${card.dataset.movie}`;
        const trailerId = card.dataset.trailer.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/))([\w-]{11})/)?.[1];
        if (trailerId) {
            trailer.src = `https://www.youtube-nocookie.com/embed/${trailerId}`;
        } else {
            trailer.removeAttribute('src');
        }
        setMovieSchedules(card.dataset.id);
        dialog.showModal();
    });
});

document.querySelector('.dialog-close').addEventListener('click', () => dialog.close());
dialog.addEventListener('close', () => document.querySelector('#detailTrailer').removeAttribute('src'));
dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
});

document.querySelectorAll('.schedule-times button').forEach((button) => {
    button.addEventListener('click', () => {
        if (button.hidden) return;
        button.closest('.schedule-times').querySelectorAll('button').forEach((item) => item.classList.remove('selected'));
        button.classList.add('selected');
        updateSelectionSummary();
    });
});

document.querySelectorAll('.date-row button').forEach((button) => {
    button.addEventListener('click', () => {
        if (button.hidden) return;
        button.parentElement.querySelectorAll('button').forEach((item) => item.classList.remove('active'));
        button.classList.add('active');

        const movieId = dialog.dataset.movieId;
        const date = button.dataset.date;
        if (!cinemaHasSlot(dialog.dataset.cinemaId, movieId, date)) {
            const alternative = [...document.querySelectorAll('.cinema-option')]
                .find((option) => cinemaHasSlot(option.dataset.cinemaId, movieId, date));
            if (alternative) {
                selectCinema(alternative.dataset.cinemaId);
                return;
            }
        }
        updateScheduleVisibility();
    });
});

const locationButton = document.querySelector('#locationButton');
const locationDialog = document.querySelector('#locationDialog');
const locationMessage = document.querySelector('#locationMessage');
const locationRetry = document.querySelector('#locationRetry');
const locationSecureLink = document.querySelector('#locationSecureLink');

function showLocationMessage(message, canRetry, showLocalLink) {
    locationMessage.textContent = message;
    locationRetry.hidden = !canRetry;
    locationSecureLink.hidden = !showLocalLink;
    if (!locationDialog.open) locationDialog.showModal();
}

function requestLocation() {
    if (!window.isSecureContext) {
        locationButton.textContent = 'Perlu HTTPS untuk lokasi';
        showLocationMessage(
            'Browser memblokir lokasi melalui alamat HTTP ini. Buka versi localhost, lalu pilih Gunakan lokasi dan izinkan akses saat browser meminta izin.',
            false,
            true
        );
        return;
    }

    if (!navigator.geolocation) {
        showLocationMessage('Browser ini tidak mendukung akses lokasi. Coba buka CineTix dengan browser lain.', false, false);
        return;
    }

    locationButton.textContent = 'Meminta izin lokasi...';
    navigator.geolocation.getCurrentPosition(
        () => {
            locationButton.textContent = 'Lokasi digunakan';
            locationDialog.close();
        },
        (error) => {
            if (error.code === error.PERMISSION_DENIED) {
                locationButton.textContent = 'Aktifkan izin lokasi';
                showLocationMessage(
                    'Akses lokasi diblokir. Klik ikon pengaturan di samping alamat situs, ubah izin Lokasi menjadi Izinkan, lalu pilih Coba lagi.',
                    true,
                    false
                );
                return;
            }

            locationButton.textContent = 'Coba lokasi lagi';
            showLocationMessage(
                'Lokasi belum berhasil didapat. Periksa GPS dan koneksi perangkat, lalu coba lagi.',
                true,
                false
            );
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
    );
}

locationButton?.addEventListener('click', requestLocation);
locationRetry?.addEventListener('click', requestLocation);
document.querySelector('#locationDialogClose')?.addEventListener('click', () => locationDialog.close());
document.querySelector('#locationDialogDismiss')?.addEventListener('click', () => locationDialog.close());
locationDialog?.addEventListener('click', (event) => {
    if (event.target === locationDialog) locationDialog.close();
});

const initialCinemaOption = document.querySelector('.cinema-option');
if (initialCinemaOption) selectCinema(initialCinemaOption.dataset.cinemaId);

document.querySelector('#chooseSeatsButton')?.addEventListener('click', () => {
    const selectedTime = document.querySelector('.schedule-row:not([hidden]) .schedule-times button.selected');
    if (!selectedTime) return;
    dialog.close();
    const selectedCinema = document.querySelector('.cinema-option.active');
    const selectedDate = document.querySelector('.date-row button.active');
    document.querySelector('#seatMovie').textContent = document.querySelector('#detailTitle').textContent;
    document.querySelector('#seatCinema').textContent = `${selectedCinema.dataset.cinemaName} · ${selectedTime.dataset.studio}`;
    document.querySelector('#seatSchedule').textContent = `${selectedDate.dataset.dateLabel} · ${selectedTime.dataset.showTime}`;
    const seatView = document.querySelector('#seatView');
    seatView.dataset.scheduleId = selectedTime.dataset.scheduleId;
    seatView.dataset.ticketPrice = selectedTime.dataset.price;
    seatView.dataset.bookingCreated = 'false';
    document.querySelector('#bookingMessage').hidden = true;
    resetPaymentBox();
    document.querySelectorAll('[id^="snackCount"]').forEach((count) => { count.textContent = '0'; });
    showView('seat');
    loadSeatAvailability(selectedTime.dataset.scheduleId);
});

const seatMap = document.querySelector('#seatMap');
const selectedSeatNames = new Set();

function formatRupiah(number) {
    return `Rp ${number.toLocaleString('id-ID')}`;
}

function updateSeatSummary() {
    const count = selectedSeatNames.size;
    const snacksTotal = [...document.querySelectorAll('.food-control[data-snack-price]')]
        .reduce((total, item) => {
            const snackId = item.querySelector('[data-snack]').dataset.snack;
            const quantity = Number(document.querySelector(`#snackCount${snackId}`).textContent);
            return total + quantity * Number(item.dataset.snackPrice);
        }, 0);
    const selectedText = count ? [...selectedSeatNames].sort().join(', ') : 'Belum ada';
    document.querySelector('#selectedSeats').textContent = selectedText;
    const ticketPrice = Number(document.querySelector('#seatView').dataset.ticketPrice || 0);
    document.querySelector('#ticketPrice').textContent = formatRupiah(count * ticketPrice);
    document.querySelector('#totalPrice').textContent = formatRupiah((count * ticketPrice) + snacksTotal);
    const payButton = document.querySelector('#payButton');
    const bookingCreated = document.querySelector('#seatView').dataset.bookingCreated === 'true';
    payButton.disabled = count === 0 || bookingCreated;
    payButton.textContent = bookingCreated ? 'Pesanan dibuat' : count === 0 ? 'Pilih kursi dulu' : 'Buat pesanan';
}

if (seatMap) {
    'ABCDEFGH'.split('').forEach((row) => {
        const rowElement = document.createElement('div');
        rowElement.className = 'seat-row';
        rowElement.innerHTML = `<span class="seat-row-label">${row}</span>`;
        for (let number = 1; number <= 12; number += 1) {
            const seatName = `${row}${number}`;
            const seat = document.createElement('button');
            seat.type = 'button';
            seat.className = 'seat-button';
            seat.textContent = number;
            seat.dataset.seat = seatName;
            seat.setAttribute('aria-label', `Kursi ${seatName}`);
            seat.addEventListener('click', () => {
                if (seat.classList.contains('selected')) {
                    seat.classList.remove('selected');
                    selectedSeatNames.delete(seatName);
                } else {
                    seat.classList.add('selected');
                    selectedSeatNames.add(seatName);
                }
                updateSeatSummary();
            });
            rowElement.appendChild(seat);
        }
        seatMap.appendChild(rowElement);
    });
}

function seatsUrl(scheduleId) {
    return document.querySelector('meta[name="schedule-seats-url"]').content.replace('__ID__', encodeURIComponent(scheduleId));
}

// Semua kursi tersedia, kecuali yang sudah dipesan lewat transaksi valid (data dari server).
async function loadSeatAvailability(scheduleId, { resetSelection = true } = {}) {
    if (!seatMap) return;
    if (resetSelection) selectedSeatNames.clear();
    seatMap.querySelectorAll('.seat-button').forEach((seat) => {
        seat.classList.remove('booked', 'selected');
        seat.disabled = false;
        seat.textContent = seat.dataset.seat.slice(1);
        seat.title = '';
        seat.setAttribute('aria-label', `Kursi ${seat.dataset.seat}`);
    });
    updateSeatSummary();

    let taken = [];
    try {
        const response = await fetch(seatsUrl(scheduleId), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error();
        taken = (await response.json()).taken ?? [];
    } catch (error) {
        showBookingMessage('Status kursi belum dapat dimuat. Kursi yang sudah dipesan tetap ditolak saat pesanan dibuat.', 'error');
    }

    // Abaikan hasil lama bila pengguna sudah pindah ke jadwal lain.
    if (document.querySelector('#seatView').dataset.scheduleId !== String(scheduleId)) return;

    taken.forEach((name) => {
        const seat = seatMap.querySelector(`[data-seat="${name}"]`);
        if (!seat) return;
        seat.classList.add('booked');
        seat.classList.remove('selected');
        seat.disabled = true;
        seat.textContent = '×';
        seat.title = 'Sudah Dipesan';
        seat.setAttribute('aria-label', `Kursi ${name} Sudah Dipesan`);
        selectedSeatNames.delete(name);
    });
    selectedSeatNames.forEach((name) => seatMap.querySelector(`[data-seat="${name}"]`)?.classList.add('selected'));
    updateSeatSummary();
}

document.querySelectorAll('[data-food]').forEach((button) => {
    button.addEventListener('click', () => {
        const countElement = document.querySelector(`#snackCount${button.dataset.snack}`);
        let count = Number(countElement.textContent);
        count = button.dataset.food === '+' ? count + 1 : Math.max(0, count - 1);
        countElement.textContent = String(count);
        updateSeatSummary();
    });
});

document.querySelector('#backToMovies')?.addEventListener('click', () => showView('user'));

// ---------- Hitung mundur pembayaran QRIS ----------
function formatCountdown(milliseconds) {
    const total = Math.max(0, Math.floor(milliseconds / 1000));
    return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
}

// Menghitung mundur ke waktu expires_at (dari server). Saat habis, onExpire dipanggil sekali.
function startCountdown(element, expiresAt, onExpire) {
    window.clearInterval(element._timer);
    const end = new Date(expiresAt).getTime();
    const tick = () => {
        const left = end - Date.now();
        element.textContent = formatCountdown(left);
        if (left <= 0) {
            window.clearInterval(element._timer);
            onExpire?.();
        }
    };
    tick();
    if (end - Date.now() > 0) element._timer = window.setInterval(tick, 1000);
}

function resetPaymentBox() {
    const box = document.querySelector('#paymentBox');
    if (!box) return;
    window.clearInterval(document.querySelector('#countdownText')._timer);
    box.hidden = true;
    box.classList.remove('expired');
    delete box.dataset.code;
}

function showPaymentBox(booking) {
    const box = document.querySelector('#paymentBox');
    const countdown = document.querySelector('#paymentCountdown');
    const timer = document.querySelector('#countdownText');
    resetPaymentBox();
    box.dataset.code = booking.booking_code;
    document.querySelector('#paymentCode').textContent = booking.booking_code;
    document.querySelector('#paymentTotal').textContent = formatRupiah(Number(booking.total));
    box.hidden = false;
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    if (!booking.expires_at) {
        // Tunai di loket: tanpa timer.
        countdown.hidden = true;
        document.querySelector('#paymentTitle').textContent = 'Menunggu verifikasi admin';
        document.querySelector('#paymentNote').textContent = 'Tunjukkan kode booking ini di loket. Admin akan memverifikasi pembayaran tunai kamu.';
        return;
    }

    // QRIS: ada batas waktu.
    countdown.hidden = false;
    document.querySelector('#paymentTitle').textContent = 'Selesaikan pembayaran QRIS';
    document.querySelector('#paymentNote').textContent = 'Bayar sebelum waktu habis. Kalau terlambat, pesanan kedaluwarsa dan kursi dilepas.';
    startCountdown(timer, booking.expires_at, () => {
        box.classList.add('expired');
        document.querySelector('#paymentTitle').textContent = 'Pesanan kedaluwarsa';
        document.querySelector('#paymentNote').textContent = 'Waktu pembayaran habis. Kursi sudah dilepas, silakan buat pesanan baru.';
        const seatView = document.querySelector('#seatView');
        if (seatView.dataset.scheduleId === String(booking.schedule_id)) {
            seatView.dataset.bookingCreated = 'false';
            loadSeatAvailability(booking.schedule_id);
        }
    });
}

function showBookingMessage(text, kind) {
    const element = document.querySelector('#bookingMessage');
    element.textContent = text;
    element.className = `message ${kind}`;
    element.hidden = false;
}

function showSiteToast(text) {
    const toast = document.createElement('div');
    toast.className = 'site-toast';
    toast.textContent = text;
    document.body.appendChild(toast);
    window.setTimeout(() => toast.remove(), 3500);
}

function addTicketHistory(booking) {
    const row = document.createElement('div');
    row.className = 'ticket-row';
    row.dataset.status = booking.status;
    row.dataset.code = booking.booking_code;
    const poster = document.createElement('div');
    poster.className = 'ticket-poster poster-dynamic';
    const details = document.createElement('div');
    const title = document.createElement('strong');
    title.textContent = booking.movie_title;
    const cinema = document.createElement('p');
    cinema.textContent = `${booking.cinema_name} · ${booking.studio_name} · ${String(booking.show_date).slice(0, 10)}`;
    const seats = document.createElement('p');
    seats.textContent = `${booking.seats} · ${String(booking.show_time).slice(0, 5)}`;
    details.append(title, cinema, seats);
    const code = document.createElement('span');
    code.className = 'code';
    code.textContent = booking.booking_code;
    const status = document.createElement('span');
    const statusClass = (value) => (value === 'Berhasil' ? 'success' : ['Gagal', 'Kedaluwarsa'].includes(value) ? 'failed' : 'waiting');
    status.className = `status ${statusClass(booking.status)}`;
    status.textContent = booking.status;
    if (booking.status === 'Menunggu Pembayaran' && booking.expires_at) {
        const timer = document.createElement('time');
        timer.className = 'status-timer';
        status.append(' · ', timer);
        startCountdown(timer, booking.expires_at, () => {
            row.dataset.status = 'Kedaluwarsa';
            status.className = `status ${statusClass('Kedaluwarsa')}`;
            status.textContent = 'Kedaluwarsa';
            applyTicketFilter();
        });
    }
    const total = document.createElement('strong');
    total.textContent = formatRupiah(Number(booking.total));
    const action = document.createElement('button');
    action.type = 'button';
    action.className = 'secondary';
    action.textContent = 'Lihat kode';
    action.addEventListener('click', () => showSiteToast(`Kode booking: ${booking.booking_code}`));
    row.append(poster, details, code, status, total, action);
    document.querySelector('#ticketList').prepend(row);
    applyTicketFilter();
}

document.querySelector('#payButton')?.addEventListener('click', async () => {
    const payButton = document.querySelector('#payButton');
    if (payButton.disabled) return;
    const customerName = document.querySelector('#customerName');
    if (!customerName.reportValidity()) return;

    const snacks = [...document.querySelectorAll('.food-control[data-snack-price]')]
        .map((item) => {
            const button = item.querySelector('[data-snack]');
            const quantity = Number(document.querySelector(`#snackCount${button.dataset.snack}`).textContent);
            return { id: Number(button.dataset.snack), quantity };
        })
        .filter((item) => item.quantity > 0);
    const payload = {
        schedule_id: Number(document.querySelector('#seatView').dataset.scheduleId),
        customer_name: customerName.value.trim(),
        customer_email: document.querySelector('#customerEmail').value.trim() || null,
        seats: [...selectedSeatNames],
        snacks,
        payment_method: document.querySelector('input[name="payment"]:checked').value,
    };

    payButton.disabled = true;
    payButton.textContent = 'Menyimpan pesanan...';
    try {
        const response = await fetch(document.querySelector('meta[name="bookings-url"]').content, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(payload),
        });
        const result = await response.json();
        if (!response.ok) {
            const errorText = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
            throw new Error(errorText || 'Pesanan belum tersimpan. Periksa pilihan lalu coba lagi.');
        }

        document.querySelector('#seatView').dataset.bookingCreated = 'true';
        showBookingMessage(`${result.message} Kode booking: ${result.booking.booking_code}.`, 'success');
        addTicketHistory(result.booking);
        showPaymentBox(result.booking);
        // Kursi yang baru dipesan langsung tampil "Sudah Dipesan".
        loadSeatAvailability(payload.schedule_id);
    } catch (error) {
        showBookingMessage(error.message, 'error');
        updateSeatSummary();
        // Kursi bisa saja baru diambil orang lain: muat ulang status kursi, pilihan lain dipertahankan.
        loadSeatAvailability(payload.schedule_id, { resetSelection: false });
    }
});

async function loadCustomerBookings() {
    const isCustomer = document.querySelector('meta[name="is-customer-authenticated"]').content === 'true';
    if (!isCustomer) return;

    try {
        const response = await fetch(document.querySelector('meta[name="my-bookings-url"]').content, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Riwayat tiket belum dapat dimuat. Muat ulang halaman untuk mencoba lagi.');

        const bookings = await response.json();
        bookings.forEach(addTicketHistory);
        applyTicketFilter();
    } catch (error) {
        showSiteToast(error.message);
    }
}

loadCustomerBookings();

