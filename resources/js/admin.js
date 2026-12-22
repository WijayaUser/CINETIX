import './bootstrap';

const resourceDefinitions = {
    movies: {
        title: 'Film',
        columns: [['title', 'Judul'], ['genre', 'Genre'], ['available_from', 'Mulai tayang'], ['age_rating', 'Usia'], ['category', 'Kategori'], ['rating', 'Rating'], ['poster_path', 'Poster']],
        fields: [
            ['title', 'Judul film', 'text', true],
            ['poster', 'Poster (JPG, PNG, atau WebP)', 'file', false],
            ['synopsis', 'Sinopsis', 'textarea', true],
            ['trailer_url', 'Tautan trailer', 'url', false],
            ['duration_minutes', 'Durasi (menit)', 'number', false],
            ['release_year', 'Tahun', 'number', true],
            ['available_from', 'Tanggal mulai tayang', 'date', true],
            ['genre', 'Genre', 'text', true],
            ['rating', 'Rating (0–10)', 'number', false],
            ['age_rating', 'Batas usia', 'select', true, [['SU', 'SU'], ['13+', '13+'], ['17+', '17+'], ['21+', '21+']]],
            ['category', 'Kategori', 'select', true, [['Reguler', 'Reguler'], ['Premier', 'Premier']]],
        ],
    },
    cinemas: {
        title: 'Bioskop',
        columns: [['name', 'Nama'], ['address', 'Alamat'], ['distance_km', 'Jarak (km)'], ['map_url', 'Tautan peta']],
        fields: [['name', 'Nama bioskop', 'text', true], ['address', 'Alamat', 'text', true], ['distance_km', 'Jarak (km)', 'number', false], ['map_url', 'Tautan Google Maps', 'url', false]],
    },
    studios: {
        title: 'Studio',
        columns: [['cinema_name', 'Bioskop'], ['name', 'Nama studio'], ['seat_count', 'Jumlah kursi']],
        fields: [['cinema_id', 'Bioskop', 'reference:cinemas', true], ['name', 'Nama studio', 'text', true], ['seat_count', 'Jumlah kursi', 'number', true]],
    },
    schedules: {
        title: 'Jadwal dan harga',
        columns: [['movie_title', 'Film'], ['cinema_name', 'Bioskop'], ['studio_name', 'Studio'], ['show_date', 'Tanggal'], ['show_time', 'Jam'], ['price', 'Harga']],
        fields: [['movie_id', 'Film', 'reference:movies', true], ['studio_id', 'Studio', 'reference:studios', true], ['show_date', 'Tanggal tayang', 'date', true], ['show_time', 'Jam tayang', 'time', true], ['price', 'Harga tiket (Rp)', 'number', true]],
    },
    snacks: {
        title: 'Cemilan dan minuman',
        columns: [['name', 'Nama'], ['price', 'Harga'], ['available', 'Tersedia'], ['photo_path', 'Foto']],
        fields: [['name', 'Nama menu', 'text', true], ['photo', 'Foto menu', 'file', false], ['price', 'Harga (Rp)', 'number', true], ['available', 'Status', 'select', true, [['1', 'Tersedia'], ['0', 'Tidak tersedia']]]],
    },
    bookings: {
        title: 'Pemesanan',
        columns: [['booking_code', 'Kode booking'], ['customer_name', 'Pelanggan'], ['movie_title', 'Film'], ['show_date', 'Tanggal'], ['status', 'Status'], ['total', 'Total']],
        fields: [
            ['booking_code', 'Kode booking', 'text', true],
            ['customer_name', 'Nama pelanggan', 'text', true],
            ['customer_email', 'Email pelanggan', 'email', false],
            ['movie_title', 'Film', 'text', true],
            ['cinema_name', 'Bioskop', 'text', true],
            ['studio_name', 'Studio', 'text', true],
            ['show_date', 'Tanggal tayang', 'date', true],
            ['show_time', 'Jam tayang', 'time', true],
            ['seats', 'Kursi', 'text', true],
            ['total', 'Total (Rp)', 'number', true],
            ['status', 'Status', 'select', true, [['Menunggu Pembayaran', 'Menunggu Pembayaran'], ['Menunggu Verifikasi Admin', 'Menunggu Verifikasi Admin'], ['Berhasil', 'Berhasil'], ['Gagal', 'Gagal'], ['Kedaluwarsa', 'Kedaluwarsa']]],
            ['payment_method', 'Cara bayar', 'select', true, [['QRIS', 'QRIS'], ['Tunai di loket', 'Tunai di loket']]],
        ],
    },
};

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const adminBaseUrl = document.querySelector('meta[name="admin-base-url"]').content.replace(/\/$/, '');
const message = document.querySelector('#adminMessage');
const dashboard = document.querySelector('#dashboardSection');
const reports = document.querySelector('#reportsSection');
const resourceSection = document.querySelector('#resourceSection');
const tableHead = document.querySelector('#tableHead');
const tableBody = document.querySelector('#tableBody');
const form = document.querySelector('#recordForm');
let activeResource = null;
let records = [];
let editingId = null;
let deletingRecord = null;

function showMessage(text, kind = 'success') {
    message.textContent = text;
    message.className = `message ${kind}`;
    message.hidden = false;
}

async function request(url, options = {}) {
    const path = url.replace(/^\/admin\/?/, '');
    const response = await fetch(`${adminBaseUrl}/${path}`, {
        credentials: 'same-origin',
        ...options,
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            ...(options.headers || {}),
        },
    });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
        const detail = payload.errors ? Object.values(payload.errors).flat().join(' ') : payload.message;
        throw new Error(detail || `Permintaan gagal (${response.status}).`);
    }
    return payload;
}

function setSection(section, resource = null) {
    dashboard.hidden = section !== 'dashboard';
    reports.hidden = section !== 'reports';
    resourceSection.hidden = section !== 'resource';
    document.querySelectorAll('.sidebar nav button').forEach((button) => {
        button.classList.toggle('active', button.dataset.resource === resource || button.dataset.section === section);
    });
    if (section === 'dashboard') {
        document.querySelector('#pageTitle').textContent = 'Dashboard';
        loadStats();
    } else if (section === 'reports') {
        document.querySelector('#pageTitle').textContent = 'Laporan';
        loadReports();
    } else {
        activeResource = resource;
        document.querySelector('#pageTitle').textContent = resourceDefinitions[resource].title;
        closeEditor();
        loadRecords();
    }
    message.hidden = true;
}

async function loadStats() {
    try {
        const data = await request('/admin/stats');
        const cards = [
            ['Film', data.movies],
            ['Bioskop', data.cinemas],
            ['Jadwal tayang', data.schedules],
            ['Pesanan belum dibayar', data.unpaid],
        ];
        document.querySelector('#statsGrid').replaceChildren(...cards.map(([label, value]) => statCard(label, value)));
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

function statCard(label, value) {
    const card = document.createElement('article');
    const title = document.createElement('p');
    const number = document.createElement('strong');
    title.textContent = label;
    number.textContent = value;
    card.append(title, number);
    return card;
}

async function loadReports() {
    try {
        const [stats, bookings] = await Promise.all([request('/admin/stats'), request('/admin/data/bookings')]);
        const cards = [
            ['Pendapatan tiket berhasil', `Rp ${Number(stats.paid_total).toLocaleString('id-ID')}`],
            ['Total pemesanan', stats.bookings],
            ['Belum dibayar', stats.unpaid],
            ['Jadwal tayang', stats.schedules],
        ];
        document.querySelector('#reportStats').replaceChildren(...cards.map(([label, value]) => statCard(label, value)));
        const body = document.querySelector('#reportBookings');
        body.replaceChildren();
        bookings.forEach((booking) => {
            const row = document.createElement('tr');
            [booking.booking_code, booking.customer_name, booking.movie_title, booking.status, `Rp ${Number(booking.total).toLocaleString('id-ID')}`]
                .forEach((value) => {
                    const cell = document.createElement('td');
                    cell.textContent = value;
                    row.append(cell);
                });
            body.append(row);
        });
        if (!bookings.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 5;
            cell.textContent = 'Belum ada riwayat pemesanan.';
            row.append(cell);
            body.append(row);
        }
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

async function loadRecords() {
    try {
        records = await request(`/admin/data/${activeResource}`);
        renderTable();
    } catch (error) {
        showMessage(error.message, 'error');
    }
}

function renderTable() {
    const definition = resourceDefinitions[activeResource];
    const header = document.createElement('tr');
    definition.columns.forEach(([, label]) => {
        const cell = document.createElement('th');
        cell.textContent = label;
        header.append(cell);
    });
    const actions = document.createElement('th');
    actions.textContent = 'Aksi';
    header.append(actions);
    tableHead.replaceChildren(header);
    tableBody.replaceChildren();
    const query = document.querySelector('#recordSearch').value.trim().toLocaleLowerCase('id');
    const visibleRecords = records.filter((record) => Object.values(record).some((value) => String(value ?? '').toLocaleLowerCase('id').includes(query)));
    visibleRecords.forEach((record) => {
        const row = document.createElement('tr');
        definition.columns.forEach(([key]) => {
            const cell = document.createElement('td');
            const value = record[key];
            if (['poster_path', 'photo_path'].includes(key) && value) {
                const image = document.createElement('img');
                image.src = value;
                image.alt = '';
                image.className = 'admin-thumb';
                cell.append(image);
            } else if (key === 'available') {
                cell.textContent = value ? 'Tersedia' : 'Tidak tersedia';
            } else {
                cell.textContent = value == null
                    ? '—'
                    : ['show_date', 'available_from'].includes(key)
                        ? String(value).slice(0, 10)
                        : ['show_time'].includes(key)
                            ? String(value).slice(0, 5)
                            : value;
            }
            row.append(cell);
        });
        const actionCell = document.createElement('td');
        const edit = document.createElement('button');
        edit.className = 'secondary';
        edit.type = 'button';
        edit.textContent = 'Ubah';
        edit.addEventListener('click', () => openEditor(record));
        const remove = document.createElement('button');
        remove.className = 'danger-button';
        remove.type = 'button';
        remove.textContent = 'Hapus';
        remove.addEventListener('click', () => openDeleteConfirm(record));
        actionCell.append(edit, remove);
        row.append(actionCell);
        tableBody.append(row);
    });
    document.querySelector('#emptyRecords').hidden = visibleRecords.length > 0;
}

function closeEditor() {
    document.querySelector('#editorPanel').hidden = true;
    document.querySelector('#deleteConfirm').hidden = true;
    form.reset();
    editingId = null;
}

async function openEditor(record = null) {
    editingId = record?.id ?? null;
    const definition = resourceDefinitions[activeResource];
    const fields = document.querySelector('#formFields');
    fields.replaceChildren();
    for (const [name, label, type, required, choices] of definition.fields) {
        const wrapper = document.createElement('label');
        wrapper.className = type === 'textarea' ? 'admin-field admin-field-wide' : 'admin-field';
        const caption = document.createElement('span');
        caption.textContent = label;
        const control = await createInput(name, type, required, choices);
        if (record && type !== 'file') {
            const value = record[name] ?? '';
            control.value = type === 'date' ? String(value).slice(0, 10)
                : type === 'time' ? String(value).slice(0, 5)
                    : value;
            if (type === 'select' && name === 'available') control.value = record.available ? '1' : '0';
        }
        if (record?.[name === 'poster' ? 'poster_path' : name === 'photo' ? 'photo_path' : name]) {
            const existing = document.createElement('small');
            existing.textContent = `Saat ini: ${record[name === 'poster' ? 'poster_path' : 'photo_path']}`;
            wrapper.append(caption, control, existing);
        } else {
            wrapper.append(caption, control);
        }
        fields.append(wrapper);
    }
    document.querySelector('#editorTitle').textContent = record ? 'Ubah data' : 'Tambah data';
    document.querySelector('#editorPanel').hidden = false;
    document.querySelector('#deleteConfirm').hidden = true;
    document.querySelector('#editorPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function createInput(name, type, required, choices) {
    let input;
    if (type === 'textarea') {
        input = document.createElement('textarea');
        input.rows = 4;
    } else if (type === 'select') {
        input = document.createElement('select');
        choices.forEach(([value, label]) => input.add(new Option(label, value)));
    } else if (type.startsWith('reference:')) {
        input = document.createElement('select');
        const resource = type.split(':')[1];
        const options = await request(`/admin/data/${resource}`);
        input.add(new Option('Pilih data', ''));
        options.forEach((item) => input.add(new Option(`${item.name || item.title} (ID ${item.id})`, item.id)));
    } else {
        input = document.createElement('input');
        input.type = type;
        if (type === 'file') input.accept = 'image/jpeg,image/png,image/webp';
        if (type === 'number') input.step = name === 'rating' ? '0.1' : '1';
    }
    input.name = name;
    input.required = required;
    input.className = 'admin-input';
    return input;
}

function openDeleteConfirm(record) {
    deletingRecord = record;
    document.querySelector('#deleteText').textContent = `Hapus data "${record.title || record.name || record.booking_code}"?`;
    document.querySelector('#deleteConfirm').hidden = false;
    document.querySelector('#editorPanel').hidden = true;
}

document.querySelectorAll('[data-resource]').forEach((button) => {
    button.addEventListener('click', () => setSection('resource', button.dataset.resource));
});
document.querySelectorAll('[data-section]').forEach((button) => {
    button.addEventListener('click', () => setSection(button.dataset.section));
});
document.querySelector('#addRecord').addEventListener('click', () => openEditor());
document.querySelector('#cancelEdit').addEventListener('click', closeEditor);
document.querySelector('#recordSearch').addEventListener('input', renderTable);
document.querySelector('#cancelDelete').addEventListener('click', () => {
    deletingRecord = null;
    document.querySelector('#deleteConfirm').hidden = true;
});

document.querySelector('#confirmDelete').addEventListener('click', async () => {
    if (!deletingRecord) return;
    try {
        await request(`/admin/data/${activeResource}/${deletingRecord.id}`, { method: 'DELETE' });
        showMessage('Data berhasil dihapus.');
        deletingRecord = null;
        document.querySelector('#deleteConfirm').hidden = true;
        await loadRecords();
    } catch (error) {
        showMessage(error.message, 'error');
    }
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const data = new FormData(form);
    for (const [key, value] of [...data.entries()]) {
        if (value === '') data.delete(key);
    }
    if (editingId) data.append('_method', 'PUT');
    try {
        const url = `/admin/data/${activeResource}${editingId ? `/${editingId}` : ''}`;
        const result = await request(url, { method: 'POST', body: data });
        showMessage(result.message);
        closeEditor();
        await loadRecords();
    } catch (error) {
        showMessage(error.message, 'error');
    }
});

document.querySelector('#dashboardSection').addEventListener('click', (event) => {
    if (event.target.closest('button')) return;
});

setSection('dashboard');
