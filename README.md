# TIKETIN – Online Ticket Booking & Management System

Aplikasi pemesanan & pengelolaan tiket berbasis web sesuai **PRD TIKETIN v1.0**.
Dibangun dengan **CodeIgniter 4**, **PHP 8.2+**, **MySQL 8 / MariaDB**, **Bootstrap 5**.
Untuk uji cepat tanpa server database, cukup set `database.default.DBDriver = SQLite3` dan
`database.default.database = tiketin.db` di `.env` (semua query ditulis portabel MySQL/SQLite).

**Tampilan & alur ala aplikasi tiket bioskop (mobile-first)**: pilih kota → event *Sedang dijual /
Pre-sale / Segera* → jadwal per tanggal, venue & hall → **pilih kursi di denah** → ringkasan pesanan
dengan **kode promo** + hitung mundur → bayar (sandbox atau **Midtrans**) → **e-ticket QR dengan nomor
kursi**. Navigasi bawah: Beranda · Pesanan Saya · Promo · TIKETIN Saya. Ada juga halaman Venue,
Promo, pencarian, cara beli & FAQ.

Cakupan: seluruh modul MVP PRD (bagian 15.1) — Authentication, User Management, Event Management,
Ticket Management, Booking dengan reservasi stok, Payment + webhook, E-Ticket PDF + QR Code,
QR Validation (check-in), dan Reporting PDF/Excel.

---

## 1. Instalasi

Paket ini berisi **kode aplikasi** (`app/`, `public/`, `tests/`, `composer.json`, `env`).
Framework CodeIgniter 4 dan library diunduh oleh Composer.

```bash
# 1) Buat proyek CI4 baru
composer create-project codeigniter4/appstarter tiketin
cd tiketin

# 2) Salin (timpa) isi paket TIKETIN ke folder proyek
#    (app/, public/, tests/, composer.json, env, README.md, .gitignore)

# 3) Pasang dependensi (CI4, Dompdf, PhpSpreadsheet, php-qrcode)
composer update

# 4) Konfigurasi
cp env .env              # lalu sesuaikan database & tiketin.webhookSecret
php spark key:generate

# 5) Buat database lalu jalankan migration + seeder
mysql -u root -p -e "CREATE DATABASE tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php spark migrate
php spark db:seed TiketinSeeder

# 6) Jalankan
php spark serve          # buka http://localhost:8080
```

Ekstensi PHP yang dibutuhkan: `intl`, `mbstring`, `mysqli`, `gd`, `zip`, `xml`, `curl`.

### Akun demo (password: `password123`)

| Role | Email |
|---|---|
| Super Admin | admin@tiketin.test |
| Event Organizer | organizer@tiketin.test, organizer2@tiketin.test |
| Ticket Officer | officer@tiketin.test (sudah ditugaskan ke semua event contoh) |
| Customer | customer@tiketin.test |

### Konfigurasi filter (jika diperlukan)

Alias filter (`auth`, `guest`, `admin`, `manager`, `officer`, `customer`) dan CSRF global
didaftarkan otomatis melalui `app/Config/Registrar.php`. Jika muncul error
*"filter must have a matching alias"*, tambahkan secara manual ke `app/Config/Filters.php`:

```php
public array $aliases = [
    // ...alias bawaan...
    'auth'     => \App\Filters\AuthFilter::class,
    'guest'    => \App\Filters\GuestFilter::class,
    'admin'    => \App\Filters\AdminFilter::class,
    'manager'  => \App\Filters\ManagerFilter::class,
    'officer'  => \App\Filters\OfficerFilter::class,
    'customer' => \App\Filters\CustomerFilter::class,
];

public array $globals = [
    'before' => ['csrf' => ['except' => ['webhooks/*']]],
    'after'  => ['secureheaders'],
];
```

### Cron: booking kedaluwarsa (FR-034)

Booking pending juga otomatis di-expire saat halaman dibuka, tetapi untuk produksi jadwalkan:

```
* * * * * cd /var/www/tiketin && php spark bookings:expire >> /dev/null 2>&1
```

---

## 2. Alur Uji Cepat (sesuai UAT PRD 12.3)

1. Login sebagai **customer** → pilih kota (pojok kanan atas) → buka event (mis. film *Laut
   Bercerita*) → pilih tanggal & jam tayang → **pilih kursi** di denah → **Lanjut** → isi data pemesan.
   (Event tanpa kursi bernomor memakai pemilih jumlah tiket.)
2. Booking `Pending` + kursi/stok ditahan 15 menit. Masukkan kode promo (`TIKETBARU`, `WEEKEND25`,
   `LAUT15`, `QRIS10`) bila mau.
3. Pilih metode (VA/QRIS/e-wallet) → halaman **Sandbox Payment Gateway** →
   **Simulasikan Pembayaran Berhasil**. Sistem menerima webhook ber-signature → `Paid` →
   e-ticket + QR Code terbit.
4. Menu **Tiket Saya** → lihat QR / unduh PDF.
5. Login sebagai **officer** → **Scan QR** → pindai QR (kamera) atau tempel token QR manual →
   *Check-in berhasil*. Pindai lagi → *Tiket SUDAH DIGUNAKAN* (ditolak).
6. Biarkan booking lain lewat 15 menit → status `Expired`, stok kembali.
7. Login **admin** → **Laporan** → export PDF / Excel.

Metode **Transfer Bank** tidak memakai sandbox: admin/organizer memverifikasi di menu
**Pembayaran → Verifikasi Manual**.

---

### Mengelola katalog (Super Admin)

| Menu | Fungsi |
|---|---|
| **Kota** | Daftar kota di pemilih kota aplikasi. |
| **Venue & Hall** | Gedung + hall/studio dengan **denah kursi** (pratinjau langsung). |
| **Acara → Tambah Jadwal** | Buat banyak sesi sekaligus: venue + hall + rentang tanggal (opsional hari tertentu) + beberapa jam. Harga diisi **per zona kursi**; kategori tiket dibuat otomatis per jadwal. Organizer juga bisa menjadwalkan acaranya sendiri. |
| **Promo & Voucher** | Banner promo + kode diskon (persen/nominal, maks. potongan, min. transaksi, kuota, batas per pengguna, khusus acara tertentu). |

Format denah (satu baris per kelompok baris kursi):

```
# BARIS | ZONA | JUMLAH KURSI | LORONG SETELAH KURSI | KURSI DIBLOKIR (opsional)
A-C | VIP | 12 | 6
D-J | REG | 16 | 4,12 | 1,16
```

Kursi diberi label `A1…A12`. Kursi yang sudah dipesan dikunci oleh indeks unik
`booking_seats(schedule_id, seat_label)` sehingga tidak mungkin terjual dua kali. Denah hall tidak bisa
diubah bila menghapus kursi yang sudah dipesan untuk jadwal mendatang. Saat check-in, tiket berjadwal
hanya diterima pada tanggal sesinya dan petugas melihat nomor kursi & hall.

---

## 3. Pemetaan Fitur ke PRD

| PRD | Implementasi |
|---|---|
| FR-001..004 Auth, lupa/reset password | `AuthController`, throttling login, token reset di-hash SHA-256, berlaku 1 jam |
| FR-005..007 RBAC, kelola & aktif/nonaktif akun | `Filters/*Filter.php`, `Admin/UserController` |
| FR-008..017 Event | `Admin/EventController` (CRUD, poster, publikasi + persetujuan admin, arsip), `EventController` (daftar, cari, filter) |
| FR-018..025 Tiket | `Admin/TicketCategoryController` (harga, kuota, periode jual, maks/pesanan, aktif/nonaktif) |
| FR-026..035 Booking | `BookingService` — reservasi stok atomik, nomor booking unik, snapshot harga, batas bayar, expire |
| FR-036..044 Payment | `PaymentService` — percobaan pembayaran, webhook HMAC, validasi nominal, idempotensi, log, bukti transaksi PDF |
| FR-045..051 E-Ticket | `TicketService`, `QRCodeService`, `PdfService` — kode tiket unik, QR token acak 192-bit, PDF, email |
| FR-052..060 Validasi QR | `Officer/ValidationController` + `html5-qrcode`; check-in atomik, tolak tiket terpakai, catat petugas & waktu |
| FR-061..068 Laporan | `ReportService` — 7 laporan, filter periode/acara, PDF (Dompdf) & Excel (PhpSpreadsheet), dashboard Chart.js |
| NFR-002..006 Keamanan | `password_hash`, CSRF, validasi server, Query Builder/binding, `esc()` di semua view, upload nama acak + MIME |
| NFR-007 Transaksi DB | `transBegin/Commit/Rollback` + `SELECT ... FOR UPDATE` |
| NFR-015 Audit | `activity_logs` (helper `log_activity`), `payment_logs` |

### Aturan bisnis penting

* **Stok**: `Available = Quota − Reserved Qty − Sold Qty`. Reservasi memakai
  `UPDATE ... WHERE (quota - reserved_qty - sold_qty) >= qty`, sehingga dua pemesan bersamaan
  tidak dapat menyebabkan overselling. Saat Paid, kuantitas pindah reserved → sold.
* **Harga**: `Total = (Harga × Quantity) + Admin Fee − Discount` (admin fee di `.env`).
* **Check-in atomik**: `UPDATE e_tickets SET status='used' WHERE id=? AND status='valid'`.
* **Satu pembayaran sukses** per booking; pembayaran ganda dicatat untuk refund manual.

---

## 4. Webhook Payment Gateway

`POST /webhooks/payment` (tanpa sesi, dikecualikan dari CSRF).

Header: `X-Signature: hex(HMAC-SHA256(raw_body, tiketin.webhookSecret))`

```json
{
  "event_id": "evt_123",
  "payment_reference": "PAY-261203101500-A1B2C3",
  "status": "paid",
  "amount": 505000
}
```

Respons: `200 {"result":"paid"}`, `401 invalid_signature`, `404 payment_not_found`,
`422 amount_mismatch`, dsb. Callback dengan `event_id` yang sama diabaikan (`duplicate`).

Contoh uji dengan curl:

```bash
BODY='{"event_id":"evt_1","payment_reference":"PAY-...","status":"paid","amount":505000}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "SECRET_ANDA" | cut -d' ' -f2)
curl -X POST http://localhost:8080/webhooks/payment -H "X-Signature: $SIG" -d "$BODY"
```

### Midtrans (pembayaran sungguhan)

1. Daftar di Midtrans, ambil **Server Key** & **Client Key** (Sandbox dulu untuk uji).
2. Di `.env`: `tiketin.paymentGateway = 'midtrans'`, isi `tiketin.midtransServerKey`,
   `tiketin.midtransClientKey`, dan `tiketin.midtransProduction = true` saat live.
3. Di dashboard Midtrans → *Payment Notification URL*: `https://DOMAIN-ANDA/webhooks/midtrans`.

Pembeli diarahkan ke halaman Snap Midtrans (VA, QRIS, e-wallet). Notifikasi diverifikasi dengan
`signature_key = SHA512(order_id + status_code + gross_amount + ServerKey)`; `settlement`/`capture` →
lunas & e-ticket terbit, `expire` → kedaluwarsa, `cancel/deny/failure` → gagal. Metode *Transfer Bank*
tetap memakai verifikasi manual admin.

---

## 5. Struktur Kode

```
app/
├── Commands/ExpireBookings.php        # php spark bookings:expire
├── Config/Routes.php, Registrar.php, Tiketin.php
├── Controllers/
│   ├── HomeController, EventController, AuthController, ProfileController
│   ├── CustomerController, BookingController, PaymentController, ETicketController
│   ├── Admin/  Dashboard, Event, TicketCategory, Booking, Payment, ETicket,
│   │           CheckIn, Report, User, EventCategory, ActivityLog
│   └── Officer/ValidationController
├── Database/Migrations/…CreateTiketinTables.php   # 13 tabel + FK + index
├── Database/Seeds/TiketinSeeder.php
├── Filters/      RoleFilter (RBAC) + Auth/Guest/Admin/Manager/Officer/Customer
├── Helpers/tiketin_helper.php
├── Models/       13 model (satu per tabel)
├── Services/     BookingService, PaymentService, TicketService,
│                 QRCodeService, PdfService, ReportService
└── Views/        layouts, home, events, auth, customer, bookings, payment,
                  tickets, admin/*, officer, reports, emails
public/assets/    css/app.css (design system PRD 9.1), js/app.js, img/
tests/unit/BookingCalculationTest.php
```

Logika bisnis berada di **Service Layer**, bukan di Controller (PRD bagian 18).

---

## 6. Pengujian

```bash
vendor/bin/phpunit tests/unit
```

Menguji perhitungan total (contoh PRD Rp505.000), stok tersedia, periode penjualan,
dan keunikan kode booking/tiket/token QR.

---

## 7. Deployment (PRD 14)

* Document root web server → folder `public/`.
* `.env`: `CI_ENVIRONMENT = production`, `app.forceGlobalSecureRequests = true`, HTTPS wajib.
* Ganti `tiketin.webhookSecret` dengan string acak panjang; jangan commit `.env`.
* Folder `writable/` dan `public/uploads/posters/` harus dapat ditulis web server.
  `public/uploads/posters/.htaccess` mencegah eksekusi skrip (Apache; untuk Nginx tambahkan
  `location ~* ^/uploads/.*\.php$ { deny all; }`).
* Pasang cron `bookings:expire`, backup database terjadwal, dan monitoring log.
* Kamera pemindai QR di browser memerlukan HTTPS.

## Foto pada data contoh

- **Poster film & acara** adalah poster resmi dari **m.tix (Cinema XXI)** dan **Loket.com** (folder `public/uploads/real/`), dipakai hanya untuk demo lokal. Poster tersebut berhak cipta milik pemiliknya: **ganti dengan gambar sendiri/berlisensi sebelum aplikasi dipublikasikan atau repo dibuat publik.**
- Poster acara, banner promo, dan foto venue dibuat dari foto asli **Wikimedia Commons** berlisensi bebas (CC0, Public Domain, CC BY, CC BY-SA). Foto aslinya ada di `public/uploads/photos/`.
- Saat `db:seed`, `App\Libraries\PosterArt` menumpuk judul acara di atas foto (butuh ekstensi GD + FreeType dan font tebal sistem; bila tidak ada, otomatis kembali ke poster SVG).
- Atribusi lengkap ada di `public/uploads/photos/credits.json` dan ditampilkan di halaman **/kredit-foto** (tautan di footer). Jangan hapus halaman ini selama foto CC BY / CC BY-SA dipakai.
- Venue adalah tempat nyata. Acaranya fiktif, tidak berkaitan dengan orang atau acara yang tampak di foto.
