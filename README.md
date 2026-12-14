# Helpdesk IT

Aplikasi tiket helpdesk IT untuk kantor. Karyawan melaporkan kendala (komputer, printer, jaringan, akun), admin membagi tiket ke teknisi, teknisi mengerjakan sesuai batas waktu SLA, dan pelapor mengonfirmasi apakah masalahnya benar-benar beres.

Dibuat dengan **Laravel 13**, **PHP 8.4**, **Tailwind CSS 4**, dan **72 tes otomatis**.

![Dashboard admin](docs/screenshots/02-dashboard-admin.png)

## Fitur

**Karyawan**
- Membuat tiket dengan kategori, prioritas, lokasi, dan lampiran (foto/PDF, maks. 2 MB)
- Memantau status tiket dan membalas pertanyaan teknisi
- Mengonfirmasi tiket yang sudah selesai, atau membukanya kembali dengan alasan

**Teknisi**
- Antrean tiket pribadi, diurutkan dari batas waktu terdekat
- Mengubah status, menulis komentar, dan **catatan internal** yang tidak terlihat oleh pelapor
- Menaikkan atau menurunkan prioritas (batas waktu dihitung ulang otomatis)

**Admin**
- Dashboard: tiket terbuka, belum ditugaskan, melewati SLA, kepatuhan SLA, rata-rata waktu penyelesaian, tiket per kategori, dan beban kerja tiap teknisi
- Menugaskan atau memindahkan tiket. Teknisi dengan tiket aktif paling sedikit ditampilkan paling atas
- Mengelola akun (tanpa pendaftaran mandiri) dan kategori

**Sistem**
- Batas waktu SLA per prioritas, dicek terjadwal setiap 15 menit; peringatan dikirim satu kali per tiket
- Notifikasi email dan in-app lewat antrean (queue), ditambah notifikasi opsional ke grup **Telegram** tim IT
- Riwayat lengkap setiap tiket (audit trail): siapa mengubah apa dan kapan
- Tampilan responsif, nyaman di HP

## Tangkapan layar

| Teknisi | Karyawan (HP) |
|---|---|
| ![Dashboard teknisi](docs/screenshots/05-dashboard-teknisi.png) | ![Dashboard karyawan di HP](docs/screenshots/09-mobile-karyawan.png) |

| Detail tiket (admin) | Konfirmasi oleh pelapor |
|---|---|
| ![Detail tiket](docs/screenshots/04-detail-tiket-admin.png) | ![Konfirmasi pelapor](docs/screenshots/08-konfirmasi-pelapor.png) |

Tangkapan layar lain ada di [docs/screenshots](docs/screenshots).

## Alur status tiket

```mermaid
stateDiagram-v2
    [*] --> Baru: karyawan membuat tiket
    Baru --> Ditugaskan: admin menugaskan teknisi
    Baru --> Ditutup: admin (duplikat / tidak valid)
    Ditugaskan --> Diproses
    Ditugaskan --> MenungguPengguna
    Ditugaskan --> Selesai
    Diproses --> MenungguPengguna: teknisi butuh info
    MenungguPengguna --> Diproses: pelapor membalas (otomatis)
    Diproses --> Selesai: teknisi
    MenungguPengguna --> Selesai
    Selesai --> Ditutup: pelapor mengonfirmasi
    Selesai --> Diproses: pelapor membuka kembali (wajib alasan)
    Ditutup --> [*]
```

Siapa boleh melakukan apa:

| Peran | Yang boleh dilakukan |
|---|---|
| Karyawan | Hanya tiket miliknya. Menutup atau membuka kembali tiket yang berstatus *Selesai* |
| Teknisi | Hanya tiket yang ditugaskan kepadanya. Semua perpindahan status kecuali *Ditutup* |
| Admin | Semua tiket dan semua perpindahan status yang valid |

## SLA

| Prioritas | Contoh | Batas waktu |
|---|---|---|
| Kritis | Internet kantor mati, PC kasir mati | 4 jam |
| Tinggi | Satu orang tidak bisa bekerja | 8 jam |
| Sedang | Pekerjaan terganggu, masih bisa jalan | 24 jam |
| Rendah | Permintaan, tidak mendesak | 72 jam |

Batas waktu dihitung sejak tiket dibuat. Tiket dianggap **tepat waktu** jika ditandai *Selesai* sebelum batas waktu.

## Teknologi dan desain kode

- **Laravel 13** (PHP 8.4), Blade, **Tailwind CSS 4**, Vite. Hampir tanpa JavaScript.
- Basis data **SQLite** untuk pengembangan; MySQL/MariaDB/PostgreSQL untuk produksi.
- `app/Services/TicketWorkflow.php` adalah satu-satunya pintu untuk mengubah tiket. Aturan perpindahan status, pencatatan riwayat, dan pengiriman notifikasi ada di satu tempat, sehingga controller tetap tipis.
- Hak akses memakai **Policy** (`TicketPolicy`, `TicketAttachmentPolicy`) dan Gate `admin`.
- Status, prioritas, dan peran berupa **Enum PHP** (`app/Enums`), lengkap dengan label, warna, dan aturan transisi.
- Notifikasi (`app/Notifications`) dikirim lewat antrean. Telegram dikirim oleh job terpisah dengan retry, sehingga kegagalan Telegram tidak menggagalkan pembuatan tiket.
- `Model::shouldBeStrict()` aktif di luar produksi untuk menangkap query N+1.

**Keamanan**
- Login dibatasi 5 percobaan per menit per email + IP. Akun nonaktif ditolak, dan sesi yang sedang berjalan langsung diputus.
- Lampiran disimpan di disk privat dan hanya bisa diunduh lewat rute yang dicek hak aksesnya. Tipe file dicek dari isinya, bukan hanya ekstensi.
- Lampiran pada catatan internal tidak bisa diunduh oleh pelapor.
- Admin tidak bisa menonaktifkan akun atau menurunkan peran dirinya sendiri.

## Menjalankan di komputer sendiri

Butuh PHP 8.3+, Composer, dan Node.js 20+.

```bash
git clone https://github.com/ryfkimahardika29-source/helpdesk-it.git
cd helpdesk-it
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
composer run dev
```

Buka http://localhost:8000. `composer run dev` menjalankan web server, queue worker (untuk notifikasi), dan Vite sekaligus. Untuk menjalankan pengecekan SLA terjadwal secara lokal, jalankan juga `php artisan schedule:work`.

### Akun demo

Seeder membuat data 30 hari terakhir yang realistis: 46 tiket, ratusan entri riwayat, dan komentar. Data dibuat dengan menjalankan alur kerja aplikasi yang sebenarnya, sehingga riwayat, waktu SLA, dan notifikasi selalu konsisten. Semua kata sandi: `password`.

| Peran | Email |
|---|---|
| Admin | admin@helpdesk.test |
| Teknisi | budi@helpdesk.test, andi@helpdesk.test, dewi@helpdesk.test |
| Karyawan | siti@helpdesk.test, agus@helpdesk.test, maya@helpdesk.test, dan lainnya |

Saat `APP_DEMO=true`, halaman login menampilkan tombol untuk masuk dengan akun demo, dan akun-akun di atas dikunci: kata sandi, peran, dan statusnya tidak bisa diubah, supaya tombol demo selalu berfungsi untuk pengunjung berikutnya.

### Notifikasi Telegram (opsional)

1. Buat bot lewat @BotFather dan simpan token-nya.
2. Masukkan bot ke grup tim IT, lalu ambil `chat_id` grup tersebut.
3. Isi di `.env`:

```env
TELEGRAM_BOT_TOKEN=123456:ABC...
TELEGRAM_CHAT_ID=-100123456789
```

Grup akan menerima pesan saat ada tiket baru, tiket ditugaskan, dan tiket melewati SLA. Jika kosong, fitur ini mati dengan sendirinya.

## Tes

```bash
php artisan test
```

72 tes (268 assertion) mencakup login dan rate limit, hak akses per peran, setiap aturan perpindahan status, catatan internal, keamanan lampiran, perhitungan SLA dan dashboard, notifikasi Telegram (dengan HTTP palsu), manajemen pengguna, seeder demo, serta mode demo. Tes juga berjalan otomatis di GitHub Actions setiap kali ada push, bersama pengecekan image Docker (lihat bagian berikut).

## Deploy ke produksi

1. Isi `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_DEMO=false`, koneksi database, dan SMTP email.
2. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`.
3. Isi kategori bawaan: `php artisan db:seed --class=CategorySeeder`.
4. Buat admin pertama: `php artisan helpdesk:create-admin`.
5. Jalankan queue worker (misalnya lewat Supervisor): `php artisan queue:work`.
6. Tambahkan cron: `* * * * * php /path/ke/helpdesk-it/artisan schedule:run >> /dev/null 2>&1`.

### Demo online di Render

Repo ini sudah berisi semua yang dibutuhkan untuk demo di [Render](https://render.com): `Dockerfile` (FrankenPHP + PHP 8.4), `docker/start.sh`, dan blueprint `render.yaml`. Di Render pilih **New → Blueprint**, hubungkan repo ini, lalu Render membangun dan menjalankannya sendiri. Catatan: walau memakai paket gratis, Render meminta verifikasi kartu (penahanan sementara $1).

Image ini dibangun dan diuji di GitHub Actions setiap kali ada push: container dinyalakan dalam mode demo, lalu dicek bahwa `/up`, halaman login, aset Vite, dan login admin sampai ke dashboard berjalan.

Cara kerja demonya:

- Data demo diisi **sekali saat image dibangun** (`php artisan demo:snapshot`).
- Setiap container menyala, dan setiap 2 jam, `php artisan demo:reset` memulihkan salinan itu lalu **menggeser semua waktunya ke sekarang**. Hasilnya sama seperti seeder dijalankan ulang, tetapi selesai dalam kurang dari 1 detik, bukan sekitar 10 detik. Ini penting karena CPU paket gratis kecil dan layanan "tidur" setelah 15 menit tanpa pengunjung.
- Lampiran yang diunggah pengunjung ikut dihapus saat reset. Email hanya ditulis ke log, tidak benar-benar dikirim.
- `APP_KEY` dibuat otomatis tiap container menyala, jadi tidak ada rahasia yang perlu disimpan di Render.

Image yang sama bisa dipakai untuk server sungguhan: set `APP_DEMO=false`, `APP_KEY` tetap, dan database MySQL/PostgreSQL. Saat menyala, container lalu menjalankan `migrate --force`, bukan reset demo.

## Struktur penting

```
app/
├── Enums/            Role, TicketStatus (aturan transisi), TicketPriority (SLA)
├── Services/         TicketWorkflow (inti aturan bisnis), TelegramNotifier
├── Policies/         TicketPolicy, TicketAttachmentPolicy
├── Notifications/    Email + in-app untuk setiap kejadian tiket
├── Console/Commands/ tickets:check-sla, helpdesk:create-admin, demo:snapshot, demo:reset
└── Http/Controllers/ Controller tipis, satu tugas per controller
database/seeders/     DemoSeeder: simulasi 30 hari pemakaian
tests/                Feature dan Unit test
docker/               Caddyfile, php.ini, dan skrip start untuk container
```
