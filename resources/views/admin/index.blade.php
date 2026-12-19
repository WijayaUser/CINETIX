<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="admin-base-url" content="{{ url('/admin') }}">
    <title>Admin CineTix</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body>
    <div class="admin-workspace">
        <aside class="sidebar">
            <a class="brand" href="{{ url('/') }}"><span>Cine</span><strong>Tix</strong></a>
            <nav aria-label="Menu admin">
                <button class="active" data-section="dashboard">Dashboard</button>
                <button data-resource="movies">Film</button>
                <button data-resource="cinemas">Bioskop</button>
                <button data-resource="studios">Studio</button>
                <button data-resource="schedules">Jadwal dan harga</button>
                <button data-resource="snacks">Cemilan dan minuman</button>
                <button data-resource="bookings">Pemesanan</button>
                <button data-section="reports">Laporan</button>
            </nav>
        </aside>
        <main class="admin-content">
            <header class="admin-heading">
                <div><h1 id="pageTitle">Dashboard</h1><p>Kelola katalog dan transaksi CineTix.</p></div>
                <div class="admin-top-actions">
                    <a class="secondary" href="{{ url('/') }}">Lihat situs</a>
                    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="secondary" type="submit">Keluar</button></form>
                </div>
            </header>
            <div class="message" id="adminMessage" role="status" hidden></div>
            <section id="dashboardSection">
                <div class="stat-grid" id="statsGrid"></div>
                <article class="panel">
                    <h2>Mulai mengelola</h2>
                    <p class="meta">Tambahkan bioskop, studio, jadwal, film, dan menu. Data baru akan tersimpan di database MySQL.</p>
                </article>
            </section>
            <section id="reportsSection" hidden>
                <div class="stat-grid" id="reportStats"></div>
                <article class="panel">
                    <h2>Riwayat pemesanan</h2>
                    <div class="admin-table-wrap"><table><thead><tr><th>Kode</th><th>Pelanggan</th><th>Film</th><th>Status</th><th>Total</th></tr></thead><tbody id="reportBookings"></tbody></table></div>
                </article>
            </section>
            <section id="resourceSection" hidden>
                <div class="admin-resource-toolbar">
                    <input id="recordSearch" type="search" placeholder="Cari data">
                    <button class="primary" id="addRecord" type="button">Tambah data</button>
                </div>
                <div class="admin-table-wrap">
                    <table><thead id="tableHead"></thead><tbody id="tableBody"></tbody></table>
                    <p class="admin-empty-inline" id="emptyRecords" hidden>Belum ada data. Tambahkan data baru untuk mulai.</p>
                </div>
                <section class="panel admin-editor" id="editorPanel" hidden>
                    <h2 id="editorTitle">Tambah data</h2>
                    <form id="recordForm" enctype="multipart/form-data">
                        <div class="admin-form-grid" id="formFields"></div>
                        <div class="admin-form-actions">
                            <button class="primary" type="submit">Simpan</button>
                            <button class="secondary" id="cancelEdit" type="button">Batal</button>
                        </div>
                    </form>
                </section>
                <section class="admin-delete-confirm" id="deleteConfirm" hidden>
                    <p id="deleteText">Hapus data ini?</p>
                    <button class="danger-button" id="confirmDelete" type="button">Hapus</button>
                    <button class="secondary" id="cancelDelete" type="button">Batal</button>
                </section>
            </section>
        </main>
    </div>
</body>
</html>
