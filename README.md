# lelang.kita — Platform Lelang Daring Realtime

Platform lelang daring berbasis **Laravel 12 + Vue 3** dengan komunikasi realtime menggunakan **Laravel Reverb (WebSocket)**. Dibangun sebagai proyek UAS Pemrograman Berbasis Web — Universitas Primakara 2024/2025.

---

## Anggota Kelompok

| NIM | Nama |
|-----|------|
| _(2401010010)_ | _(I MADE DODI JULIANA PUTRA)_ |
| _(2401010017)_ | _(RIFQI MAULANA ALI)_ |
| _(2401010032)_ | _(DHYOTA NAYAKA)_ |

---

## ERD / Skema Basis Data

```
users
  id, name, email, password, created_at, updated_at

auctions
  id
  user_id       → users.id (penjual)
  winner_id     → users.id (nullable, pemenang)
  title
  description
  image_path    (nullable, disimpan di storage/public/auctions/)
  starting_price
  bid_increment
  current_price
  start_time    (nullable — null = langsung aktif)
  end_time
  status        ENUM: scheduled | active | ended
  created_at, updated_at

bids
  id
  auction_id  → auctions.id
  user_id     → users.id (penawar)
  amount
  created_at, updated_at
```

**Relasi:**
- `users` 1→N `auctions` (seorang user bisa membuat banyak lelang)
- `users` 1→N `bids` (seorang user bisa mengajukan banyak tawaran)
- `auctions` 1→N `bids` (satu lelang memiliki banyak tawaran)
- `auctions` N→1 `users` (winner_id, nullable)

---

## Stack Teknologi

**Backend:** Laravel 12, PHP 8.2+, MySQL 8, Laravel Sanctum, Laravel Reverb, Queue (database), Scheduler

**Frontend:** Vue 3 (Composition API), Vite, Vue Router, Pinia, Laravel Echo, pusher-js, Axios, Tailwind CSS v4

---

## Prasyarat

- PHP >= 8.2 dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`
- Composer >= 2
- MySQL 8
- Node.js >= 18 + npm
- Git

---

## Instalasi & Konfigurasi

### 1. Clone Repository

```bash
git clone <URL_REPO>
cd UASLelang
```

### 2. Setup Backend

```bash
cd backend

# Install dependencies
composer install

# Salin file env
cp .env.example .env   # atau edit langsung file .env yang sudah ada

# Generate app key
php artisan key:generate
```

### 3. Konfigurasi `.env` Backend

Edit `backend/.env` — pastikan semua variabel berikut sudah terisi:

```env
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel          # sesuaikan nama database Anda
DB_USERNAME=root
DB_PASSWORD=                 # sesuaikan password MySQL Anda

BROADCAST_CONNECTION=reverb
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database

REVERB_APP_ID=1
REVERB_APP_KEY=u53qtjx8nhs3jgvhhh18
REVERB_APP_SECRET=lelang_reverb_secret
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

### 4. Setup Database & Storage

```bash
# Buat database MySQL terlebih dahulu:
# CREATE DATABASE laravel;

# Jalankan migrasi + seeder
php artisan migrate --seed

# Buat symlink storage (untuk foto barang)
php artisan storage:link
```

### 5. Setup Frontend

```bash
cd ../frontend

# Install dependencies
npm install
```

---

## Menjalankan Aplikasi

Buka **4 terminal** secara bersamaan:

### Terminal 1 — Laravel API Server
```bash
cd backend
php artisan serve
# Berjalan di: http://127.0.0.1:8000
```

### Terminal 2 — Laravel Reverb (WebSocket Server)
```bash
cd backend
php artisan reverb:start
# Berjalan di: ws://127.0.0.1:8080
```

### Terminal 3 — Queue Worker (untuk broadcasting & job)
```bash
cd backend
php artisan queue:work
```

### Terminal 4 — Scheduler (untuk penutupan lelang otomatis)
```bash
cd backend
php artisan schedule:work
```

### Terminal 5 — Frontend Dev Server
```bash
cd frontend
npm run dev
# Berjalan di: http://localhost:5173
```

---

## Akun Demo (hasil seeder)

| Peran | Email | Password |
|-------|-------|----------|
| Penjual | `penjual@demo.com` | `password` |
| Penawar | `penawar@demo.com` | `password` |

---

## Fitur yang Diimplementasikan

### Autentikasi (4.1)
- [x] Registrasi, login, logout — Laravel Sanctum (token)
- [x] Setiap user bisa berperan sebagai penjual dan/atau penawar
- [x] Endpoint sensitif dilindungi middleware `auth:sanctum`

### Manajemen Lelang — Penjual (4.2)
- [x] Membuat lelang: judul, deskripsi, **foto barang**, harga awal, kelipatan bid, waktu mulai, waktu berakhir
- [x] Edit & hapus lelang hanya saat `status = scheduled` (belum dimulai)
- [x] Status otomatis: `scheduled → active → ended` dikelola scheduler
- [x] Halaman "Lelang Saya" menampilkan listing + riwayat penawaran user

### Penawaran — Bidder (4.3)
- [x] Validasi server: tawaran ≥ harga saat ini + kelipatan minimum
- [x] Validasi server: penawar tidak boleh menawar lelang milik sendiri
- [x] Validasi server: hanya diterima saat status `active` & dalam rentang waktu
- [x] Validasi server: ditolak setelah lelang berakhir
- [x] DB transaction + `lockForUpdate` untuk mencegah race condition

### Realtime / WebSocket (4.4)
- [x] Laravel Reverb sebagai WebSocket server
- [x] `BidPlaced` — broadcast ke semua viewer di kanal lelang saat ada tawaran baru
- [x] `OutbidNotification` — notifikasi ke penawar yang dikalahkan via kanal privat personal
- [x] `AuctionEnded` — broadcast ke semua viewer saat lelang berakhir otomatis
- [x] `WinnerDeclared` — notifikasi ke pemenang via kanal privat personal
- [x] Otorisasi kanal privat di `routes/channels.php`
- [x] Hitung mundur waktu lelang konsisten (setInterval tiap detik)

---

## Struktur Kanal Broadcasting

```php
// Kanal privat per lelang (semua viewer yang login berlangganan)
Broadcast::channel('auction.{auctionId}', fn($user) => true);

// Kanal privat personal (notifikasi outbid & pemenang)
Broadcast::channel('App.Models.User.{id}', fn($user, $id) => (int)$user->id === (int)$id);
```

---

## REST API Endpoints

| Method | Endpoint | Auth | Keterangan |
|--------|----------|------|------------|
| POST | `/api/register` | — | Registrasi |
| POST | `/api/login` | — | Login |
| POST | `/api/logout` | ✓ | Logout |
| GET | `/api/me` | ✓ | Data user saat ini |
| GET | `/api/auctions` | — | Daftar semua lelang |
| GET | `/api/auctions/{id}` | — | Detail lelang |
| POST | `/api/auctions` | ✓ | Buat lelang (multipart) |
| PUT | `/api/auctions/{id}` | ✓ | Update lelang (JSON) |
| POST | `/api/auctions/{id}` | ✓ | Update lelang (multipart + `_method=PUT`) |
| DELETE | `/api/auctions/{id}` | ✓ | Hapus lelang |
| GET | `/api/my-auctions` | ✓ | Lelang milik user |
| GET | `/api/my-bids` | ✓ | Lelang yang pernah ditawar user |
| POST | `/api/auctions/{id}/bid` | ✓ | Ajukan penawaran |
| POST | `/api/broadcasting/auth` | ✓ | Otorisasi kanal privat |

---

## Catatan Teknis

- **Foto barang** disimpan di `storage/app/public/auctions/` dan diakses via `/storage/auctions/...`
- **Penutupan lelang otomatis** dijalankan scheduler setiap menit (`auction:close` command)
- **Race condition** pada bidding dicegah dengan `DB::transaction` + `lockForUpdate`
- Semua validasi penawaran dilakukan di sisi **server** (BidController + StoreBidRequest)
