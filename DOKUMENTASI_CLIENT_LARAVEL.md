# Dokumentasi Sistem & Panduan Teknis Pengguna
## **Te_Nang Coffee & Eatery — Coffee Shop POS & Management System (Laravel Edition)**

Dokumen ini disusun sebagai panduan resmi bagi klien untuk memahami seluruh fitur, akun akses login, pembagian hak akses pengguna (*User Role*), arsitektur teknis, serta alur operasional sistem **Te_Nang Coffee & Eatery**.

---

## 1. Gambaran Umum Sistem

**Te_Nang Coffee & Eatery POS & Management System** adalah aplikasi kasir (*Point of Sale*) dan manajemen operasional coffee shop berbasis web yang dibangun menggunakan **Laravel 13 (PHP 8.3+)** dan **Laravel Reverb (WebSocket Realtime)**. Sistem ini dirancang untuk mempercepat transaksi di kasir, mengotomatisasi alur pesanan dari meja ke dapur secara *realtime*, memantau shift kasir, serta menyajikan laporan keuangan secara akurat.

---

## 2. Daftar Akun Login Sistem

Pilihan akun cepat pada halaman login telah dinonaktifkan demi keamanan operasional. Silakan gunakan kredensial berikut untuk masuk melalui halaman `/login`:

| Peran (Role) | Nama Akun | Email Login | Password | Akses Utama |
| :--- | :--- | :--- | :--- | :--- |
| **Owner (Admin)** | Owner Te_Nang | `owner@tenangcoffee.com` | `TenangOwner#2026` | Akses penuh seluruh sistem & laporan |
| **Kasir** | Kasir Te_Nang | `kasir@tenangcoffee.com` | `TenangKasir#2026` | POS Kasir, Shift Kasir & Kitchen Display |
| **Dapur (Kitchen)** | Dapur Te_Nang | `dapur@tenangcoffee.com` | `TenangDapur#2026` | Kitchen Display System (KDS) |
| **Pelayan (Waiter)** | Pelayan Te_Nang | `pelayan@tenangcoffee.com` | `TenangPelayan#2026` | Dashboard Pelayan & Konfirmasi Meja |

> **Penting (Keamanan):** Setelah sistem aktif digunakan, **Owner** tetap disarankan untuk mengganti password secara berkala atau menambah akun baru masing-masing karyawan melalui menu **User Management** (`/dashboard/users`).

---

## 3. Daftar Fitur Lengkap

### A. Owner Dashboard (`/dashboard`)
- **Ringkasan Omzet:** Menampilkan total pendapatan hari ini dan pendapatan bulanan secara *realtime*.
- **Monitoring Meja:** Melihat tingkat keterisian meja yang sedang aktif.
- **Grafik Pendapatan Mingguan:** Visualisasi tren penjualan harian (Chart.js).
- **Menu Terlaris:** Menampilkan daftar produk paling laris (Minuman & Makanan).

### B. Point of Sale / Kasir (`/dashboard/pos`)
- **Pencarian & Filter Kategori:** Cari menu dengan cepat berdasarkan nama, kategori, atau scan barcode.
- **Catatan Item, Diskon & Pajak/Service:** Mendukung catatan per item, diskon persentase, perhitungan pajak, serta biaya layanan (*service charge*).
- **Manajemen Shift Kasir (*Cashflow Tracking*):** Fitur **Buka Shift** dan **Tutup Shift** kasir untuk mencatat modal awal, total transaksi tunai/non-tunai, dan selisih kas per shift.
- **Keamanan Transaksi (*Idempotency & Rollback*):** Mencegah transaksi ganda akibat koneksi lambat serta mendukung pembatalan/rollback pesanan oleh kasir/owner yang berwenang.
- **Dukungan Barcode Scanner & Cetak Struk:** Mendukung *barcode scanner* fisik dan cetak struk thermal langsung dari browser.

### C. Kitchen Display System / KDS (`/dashboard/kds`)
- **Update Realtime (Laravel Reverb):** Pesanan baru dari kasir atau QR meja langsung muncul di layar dapur melalui WebSocket tanpa perlu *refresh* halaman.
- **Notifikasi Suara Otomatis:** Sistem membunyikan lonceng peringatan saat pesanan baru masuk.
- **Pelacakan Status Pesanan:** `Baru` → `Dimasak` → `Siap Disajikan` → `Selesai`.

### D. Dashboard Pelayan / Waiter (`/dashboard/waiter`)
- **Notifikasi Panggilan Meja:** Menerima sinyal *realtime* ketika pelanggan menekan tombol **"Panggil Pelayan"** dari QR meja.
- **Konfirmasi Pembayaran Meja:** Memverifikasi pesanan QR yang belum dibayar dan meneruskannya ke antrean dapur.

### E. QR Self-Ordering Pelanggan (`/order/{table_id}`)
- Pelanggan cukup memindai QR Code di meja menggunakan kamera HP (tanpa perlu login atau instal aplikasi) untuk melihat menu, memesan langsung, atau memanggil pelayan.

### F. Manajemen Meja & QR Code (`/dashboard/tables`)
- Mengelola daftar meja, status (`Tersedia`, `Terisi`, `Dipesan`), serta membuat dan mencetak QR Code unik per meja.

### G. Manajemen Produk & Kategori (`/dashboard/products`)
- Tambah, edit, dan hapus menu, kategori, harga, stok, kode barcode, status aktif, serta unggah gambar produk.

### H. Laporan Keuangan & Ekspor Data (`/dashboard/reports`)
- Pencatatan pengeluaran operasional (`operational`, `ingredients`, `salary`).
- Perhitungan **Laporan Laba Rugi Bersih** otomatis.
- **Ekspor Laporan:** Unduh laporan ke format **Excel (`.xlsx`)** dan **PDF (`.pdf`)**.

### I. User & Role Management (`/dashboard/users`)
- Owner dapat menambah, mengedit, dan menghapus akun karyawan beserta hak akses (*role*) masing-masing.

---

## 4. Penjelasan Teknis User (Hak Akses / RBAC)

Sistem menerapkan **Role-Based Access Control (RBAC)** melalui middleware `role` di sisi server Laravel:

| Role | Label Sistem | Rute / Halaman yang Diizinkan | Tugas & Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| `owner` | **Owner (Admin)** | Semua halaman (`/dashboard`, `/pos`, `/kds`, `/waiter`, `/tables`, `/products`, `/reports`, `/users`) | Mengelola master data, memantau shift & laporan keuangan, serta mengontrol penuh seluruh operasional. |
| `cashier` | **Kasir** | `/dashboard/pos`, `/dashboard/kds` | Membuka/menutup shift kasir, melayani pembayaran, cetak struk, rollback transaksi jika perlu, dan memantau KDS. |
| `kitchen` | **Dapur (Kitchen)** | `/dashboard/kds` | Memantau pesanan masuk secara *realtime* dan mengubah status pengerjaan menu. |
| `waiter` | **Pelayan** | `/dashboard/waiter` | Merespons panggilan meja dari pelanggan QR dan mengonfirmasi pembayaran meja. |
| *Guest* | Pelanggan (Tanpa Login) | `/order/{table_id}` | Scan QR meja, pilih menu, kirim pesanan, atau panggil pelayan. |

---

## 5. Spesifikasi Teknis & Alur Kerja Sistem

- **Backend & Framework:** Laravel 13 (PHP 8.3+), Eloquent ORM, Session Authentication terenkripsi, CSRF Protection, dan Rate Limiting (`throttle:login`, `throttle:api`, `throttle:public-order`).
- **Realtime Engine:** Laravel Reverb (WebSocket Server) + Laravel Echo / Pusher JS.
- **Frontend:** Blade Templates, TailwindCSS v4, Alpine.js, Chart.js, jsPDF, SheetJS (XLSX), QRCode.
- **Database:** SQLite (`database/database.sqlite`) — ringan, portabel, dan siap digunakan langsung (juga kompatibel dimigrasikan ke MySQL/PostgreSQL).

### Alur Kerja *End-to-End*
1. **Pesanan Masuk:** Dari **POS Kasir** (langsung lunas & masuk KDS) atau dari **QR Meja** (masuk Dashboard Pelayan → konfirmasi bayar → masuk KDS).
2. **Proses Dapur:** **KDS** menerima event *realtime* via Laravel Reverb dan membunyikan notifikasi suara.
3. **Laporan & Shift:** Setiap transaksi tercatat otomatis pada shift kasir yang aktif dan masuk ke laporan keuangan Owner.

---

## 6. Panduan Singkat Instalasi & Penggunaan Database Terpisah

Jika memindahkan proyek ke server/VPS atau komputer lain:
1. Ekstrak file arsip `.rar` proyek Laravel.
2. Jalankan `composer install` dan `npm install && npm run build` (jika folder `vendor`/`node_modules` tidak disertakan).
3. Salin `.env.example` menjadi `.env`, lalu jalankan `php artisan key:generate`.
4. Letakkan file database `database_tenang_coffee.sqlite` ke dalam folder `database/database.sqlite` (atau import `database_tenang_coffee.sql` jika menggunakan SQLite/DB tool).
5. Jalankan server aplikasi:
   - Web server: `php artisan serve`
   - WebSocket Realtime: `php artisan reverb:start`
