# CineTix - Pemesanan Tiket Bioskop Online Pekanbaru

## 1. Ringkasan Proyek
Penonton bioskop sering harus datang langsung ke lokasi untuk mengecek jadwal tayang dan membeli tiket, sehingga berisiko mengantre atau kehabisan kursi. CineTix adalah aplikasi web pemesanan tiket bioskop online yang mencakup 5 bioskop di Pekanbaru.

Target pengguna adalah penonton bioskop di Pekanbaru dan pengelola bioskop. Dengan CineTix, pengguna dapat melihat film dan jadwal serta memesan tiket dari satu tempat, sehingga lebih hemat waktu.

## 2. Kategori Studi Kasus
**A - Business & Enterprise Digitalization.**
CineTix mendigitalisasi proses bisnis penjualan tiket bioskop, dari informasi jadwal sampai pemesanan.

## 3. Fitur Utama
| Fitur | Peran Pengguna | Deskripsi |
|---|---|---|
| Daftar film | Pengunjung | Melihat film yang tersedia |
| Pilih bioskop dan jadwal | Pengunjung | Memilih bioskop, tanggal, dan jam tayang |
| Pilih kursi | Pengguna | Memilih kursi yang masih kosong |
| Pemesanan tiket | Pengguna | Membuat pesanan dan melihat rinciannya |
| Kelola data | Admin | Mengelola film, jadwal, dan pesanan |

## 4. Teknologi
- **Frontend:** HTML, CSS, JavaScript, Blade (Laravel)
- **Backend:** Laravel (PHP)
- **Sumber data:** Database MySQL berisi data simulasi
- **Hosting:** https://cinetixid.site.je

## 5. Alur Pengguna
| Tugas | Langkah | Hasil |
|---|---|---|
| Mencari film | Buka beranda, pilih film | Detail film tampil |
| Memilih jadwal | Pilih bioskop, tanggal, dan jam | Denah kursi tampil |
| Memesan tiket | Pilih kursi, konfirmasi pesanan | Rincian tiket tampil |

## 6. Cara Menjalankan
Versi online: buka https://cinetixid.site.je

Menjalankan lokal (butuh PHP, Composer, MySQL):

```bash
git clone https://github.com/WijayaUser/CINETIX.git
cd CINETIX
composer install
cp .env.example .env
php artisan key:generate
# atur koneksi database di file .env
php artisan migrate --seed
php artisan serve
```

## 7. Pengujian Fungsional
| Skenario | Hasil yang Diharapkan | Hasil Aktual | Status |
|---|---|---|---|
| Menu utama | Semua menu membuka halaman yang benar | Semua menu dapat dibuka | Berhasil |
| Fitur kunci: pesan tiket | Pesanan tersimpan dan rincian tampil | Pemesanan tiket dapat dilakukan | Berhasil |
| Navigasi keyboard | Tombol dan form bisa diakses dengan Tab dan Enter | Pencarian film dapat dilakukan dengan keyboard | Berhasil |
| Tampilan mobile | Layout rapi di layar HP | Semua fitur bisa digunakan, tetapi layout kurang rapi di layar HP | Berhasil dengan catatan |

## 8. Tautan Proyek
- **Website:** https://cinetixid.site.je
- **Repository:** https://github.com/WijayaUser/CINETIX
- **Video demo (maks. 3 menit):** https://youtu.be/ghx-autPac0
- **Ringkasan PDF (3-5 halaman):** https://drive.google.com/drive/folders/1dvWFv1E4hTbzmBlsBaxrpuAKeV9A5fYY

## 9. Akun Demo untuk Juri
Kredensial akun demo dikirim melalui jalur pengumpulan resmi, tidak dicantumkan di README publik.

## 10. Tim Pengembang
- Daffa Arkan Ramadhan
- Raditya Wijaya

## 11. Lisensi dan Atribusi
- **Lisensi:** MIT
- **Library/framework:** Laravel (MIT)
- **Poster film:** [The Movie Database (TMDB)](https://www.themoviedb.org/). This product uses TMDB and the TMDB APIs but is not endorsed, certified, or otherwise approved by TMDB.
