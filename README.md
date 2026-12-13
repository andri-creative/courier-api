# Courier API

REST API sederhana untuk mengelola master data kurir, dibuat dengan Laravel. Project ini fokus pada satu modul (`couriers`), tanpa tampilan (tanpa HTML, CSS, atau JavaScript). Seluruh endpoint mengembalikan JSON.

## Daftar Isi

- [Teknologi](#teknologi)
- [Kebutuhan](#kebutuhan)
- [Instalasi](#instalasi)
- [Seeder](#seeder)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Menjalankan Test](#menjalankan-test)
- [Struktur Data](#struktur-data)
- [Endpoint](#endpoint)
- [GET /api/couriers](#get-apicouriers)
- [GET /api/couriers/{id}](#get-apicouriersid)
- [POST /api/couriers](#post-apicouriers)
- [PUT/PATCH /api/couriers/{id}](#putpatch-apicouriersid)
- [DELETE /api/couriers/{id}](#delete-apicouriersid)
- [Format Error](#format-error)
- [Status Code](#status-code)
- [Mencoba API dengan `api.http`](#mencoba-api-dengan-apihttp)
- [Keputusan Desain](#keputusan-desain)
- [Struktur Proyek](#struktur-proyek)
- [Batasan](#batasan)
- [Lisensi](#lisensi)

## Teknologi

- Laravel 13
- PHP 8.3 atau lebih baru
- SQLite (default) atau MySQL
- Pest untuk testing
- Laravel Pint untuk formatting

## Kebutuhan

- PHP 8.3+
- Composer
- Node.js dan npm (karena `composer dev` juga menjalankan Vite)
- Ekstensi `pdo_sqlite` (jika memakai SQLite) atau server MySQL

## Instalasi

```bash
git clone https://github.com/andri-creative/courier-api.git
cd courier-api

composer install
npm install
cp .env.example .env
php artisan key:generate
```

### Menggunakan SQLite (default)

```bash
touch database/database.sqlite
php artisan migrate --seed
```

### Menggunakan MySQL

Ubah bagian database pada `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=courier_api
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `courier_api`, lalu jalankan:

```bash
php artisan migrate --seed
```

## Seeder

`CourierSeeder` membuat **50 data kurir**:

- 1 data contoh: **Budiono Hadi Agung** (level 3)
- 49 data acak dari `CourierFactory`

```bash
php artisan migrate:fresh --seed
```

> Perintah di atas menghapus seluruh tabel lalu membuat ulang dan mengisi 50 data. Gunakan hanya untuk database development/testing.

Untuk menjalankan seeder saja tanpa menghapus tabel:

```bash
php artisan db:seed --class=CourierSeeder
```

## Menjalankan Aplikasi

```bash
composer dev
```

Atau memanggil command Laravel-nya langsung:

```bash
php artisan dev
```

Kedua perintah menjalankan proses development Laravel: server, queue listener, log viewer, dan Vite.

API tersedia di:

```text
http://127.0.0.1:8000/api/couriers
```

Root `http://127.0.0.1:8000/` mengembalikan informasi singkat API dalam format JSON.

## Menjalankan Test

```bash
php artisan test
```

Atau langsung memakai Pest:

```bash
vendor/bin/pest
```

Test menggunakan SQLite **in-memory** dan trait `RefreshDatabase`, sehingga database development tidak terpengaruh.

Cakupan test:

| No | Skenario |
|---|---|
| 1 | Index mengembalikan data terpaginasi |
| 2 | Index diurutkan berdasarkan nama secara default |
| 3 | Index bisa diurutkan berdasarkan `created_at` |
| 4 | Pencarian multi-kata (`budi agung` → `Budiono Hadi Agung`) |
| 5 | Filter level `2,3` |
| 6 | Query parameter tidak valid ditolak 422 |
| 7 | Show mengembalikan data kurir |
| 8 | Show mengembalikan 404 jika tidak ditemukan |
| 9 | Store menyimpan data ke database |
| 10 | Store memvalidasi input |
| 11 | Store menolak nomor telepon duplikat |
| 12 | Update menyimpan perubahan ke database |
| 13 | Update memvalidasi input |
| 14 | Destroy menghapus data dari database |

Total: **16 test** (termasuk 2 contoh test bawaan), seluruhnya lulus.

## Struktur Data

### Tabel `couriers`

| Kolom | Tipe | Nullable | Default | Keterangan |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | auto increment | Primary key |
| `name` | varchar(255) | tidak | — | Nama kurir |
| `phone` | varchar(20) | tidak | — | Nomor telepon, unik |
| `email` | varchar(255) | ya | null | Email, unik jika diisi |
| `vehicle_type` | varchar(30) | tidak | — | `bicycle`, `motorcycle`, `car`, `van` |
| `license_plate` | varchar(20) | ya | null | Plat nomor kendaraan |
| `city` | varchar(100) | ya | null | Kota operasional |
| `level` | tinyint unsigned | tidak | `1` | Level kurir 1–5 |
| `is_active` | boolean | tidak | `true` | Status aktif |
| `created_at` | timestamp | ya | null | Tanggal kurir didaftarkan |
| `updated_at` | timestamp | ya | null | Tanggal data terakhir diubah |

Index:

- `PRIMARY` pada `id`
- Unique pada `phone`
- Unique pada `email`
- Index pada `name` (membantu pengurutan)
- Index pada `level` (membantu filter)

Level kurir menggunakan angka **1–5** dan divalidasi di Form Request. Level tidak dibuat sebagai tabel terpisah karena merupakan atribut tetap tanpa data tambahan, sesuai cakupan brief satu modul.

## Endpoint

| Method | URL | Keterangan | Status sukses |
|---|---|---|---|
| GET | `/api/couriers` | Daftar kurir (pagination + filter) | 200 |
| POST | `/api/couriers` | Tambah kurir baru | 201 |
| GET | `/api/couriers/{id}` | Detail satu kurir | 200 |
| PUT | `/api/couriers/{id}` | Ubah seluruh/sebagian data | 200 |
| PATCH | `/api/couriers/{id}` | Ubah sebagian data | 200 |
| DELETE | `/api/couriers/{id}` | Hapus kurir | 204 |

Semua request sebaiknya mengirim header:

```http
Accept: application/json
```

## GET /api/couriers

Mengembalikan daftar kurir dengan pagination. Secara default data diurutkan berdasarkan **nama (A–Z)**.

### Query Parameter

| Parameter | Contoh | Default | Keterangan |
|---|---|---|---|
| `search` | `budi+agung` | — | Cari di kolom `name`. Setiap kata harus cocok (AND). |
| `level` | `2,3` | — | Filter level, dipisah koma. Hanya nilai 1–5. |
| `sort` | `created_at` | `name` | Kolom pengurutan: `name` atau `created_at`. |
| `direction` | `desc` | `asc` | Arah pengurutan: `asc` atau `desc`. |
| `per_page` | `10` | `15` | Jumlah data per halaman, 1–100. |
| `page` | `2` | `1` | Nomor halaman. |

Semua parameter opsional dan bisa dikombinasikan.

### Contoh

```http
GET /api/couriers
GET /api/couriers?page=2
GET /api/couriers?search=budi+agung
GET /api/couriers?level=2,3
GET /api/couriers?sort=created_at&direction=desc
GET /api/couriers?sort=created_at&direction=asc
GET /api/couriers?search=budi&level=2,3&sort=created_at&direction=desc&per_page=10
```

### Respons

```json
{
    "data": [
        {
            "id": 1,
            "name": "Budiono Hadi Agung",
            "phone": "081234567890",
            "email": "budi@example.com",
            "vehicle_type": "motorcycle",
            "license_plate": "L 1234 AB",
            "city": "Surabaya",
            "level": 3,
            "is_active": true,
            "created_at": "2026-12-13T03:30:22.000000Z",
            "updated_at": "2026-12-13T03:30:22.000000Z"
        }
    ],
    "links": {
        "first": "http://127.0.0.1:8000/api/couriers?page=1",
        "last": "http://127.0.0.1:8000/api/couriers?page=4",
        "prev": null,
        "next": "http://127.0.0.1:8000/api/couriers?page=2"
    },
    "meta": {
        "current_page": 1,
        "from": 1,
        "last_page": 4,
        "path": "http://127.0.0.1:8000/api/couriers",
        "per_page": 15,
        "to": 15,
        "total": 50
    }
}
```

Query string lain tetap terbawa pada link pagination.

## GET /api/couriers/{id}

Mengembalikan seluruh data kurir.

```http
GET /api/couriers/1
```

```json
{
    "data": {
        "id": 1,
        "name": "Budiono Hadi Agung",
        "phone": "081234567890",
        "email": "budi@example.com",
        "vehicle_type": "motorcycle",
        "license_plate": "L 1234 AB",
        "city": "Surabaya",
        "level": 3,
        "is_active": true,
        "created_at": "2026-12-13T03:30:22.000000Z",
        "updated_at": "2026-12-13T03:30:22.000000Z"
    }
}
```

Jika tidak ditemukan:

```http
GET /api/couriers/9999
```

```json
{
    "message": "Courier not found."
}
```

Status: `404 Not Found`.

## POST /api/couriers

Menambahkan kurir baru.

```http
POST /api/couriers
Content-Type: application/json
Accept: application/json
```

```json
{
    "name": "Siti Rahma",
    "phone": "081298765432",
    "email": "siti@example.com",
    "vehicle_type": "motorcycle",
    "license_plate": "L 5678 CD",
    "city": "Surabaya",
    "level": 2
}
```

Respons: `201 Created`

```json
{
    "data": {
        "id": 51,
        "name": "Siti Rahma",
        "phone": "081298765432",
        "email": "siti@example.com",
        "vehicle_type": "motorcycle",
        "license_plate": "L 5678 CD",
        "city": "Surabaya",
        "level": 2,
        "is_active": true,
        "created_at": "2026-12-13T04:00:00.000000Z",
        "updated_at": "2026-12-13T04:00:00.000000Z"
    }
}
```

## PUT/PATCH /api/couriers/{id}

Mengubah data kurir. `PUT` maupun `PATCH` menerima sebagian field; hanya field yang dikirim yang divalidasi dan diubah.

```http
PATCH /api/couriers/1
Content-Type: application/json
Accept: application/json
```

```json
{
    "level": 4
}
```

Respons: `200 OK` dengan data kurir terbaru.

Aturan unik `phone` dan `email` mengabaikan data kurir yang sedang diubah, sehingga mengirim nomor telepon yang sama tidak dianggap duplikat.

## DELETE /api/couriers/{id}

Menghapus kurir secara permanen (hard delete).

```http
DELETE /api/couriers/1
Accept: application/json
```

Respons: `204 No Content` tanpa body.

Untuk memastikan data sudah hilang:

```http
GET /api/couriers/1
```

Respons: `404 Not Found`.

## Format Error

### Validasi gagal — 422

```json
{
    "message": "The level field must be between 1 and 5.",
    "errors": {
        "level": [
            "The level field must be between 1 and 5."
        ]
    }
}
```

### Data tidak ditemukan — 404

```json
{
    "message": "Courier not found."
}
```

## Status Code

| Status | Kapan muncul |
|---|---|
| 200 | GET, PUT, PATCH berhasil |
| 201 | POST berhasil membuat data |
| 204 | DELETE berhasil, tanpa body |
| 404 | Kurir tidak ditemukan |
| 422 | Validasi input atau query parameter gagal |
| 500 | Kesalahan server |

## Mencoba API dengan `api.http`

File `api.http` berisi kumpulan request siap pakai untuk VS Code (ekstensi REST Client) atau JetBrains HTTP Client.

Disarankan menjalankan seeder terlebih dahulu, karena beberapa request mengubah data:

```bash
php artisan migrate:fresh --seed
composer dev
```

Request yang tersedia mencakup index (pagination, search, filter, sort), show, store valid/invalid, update, patch, destroy, dan verifikasi 404 setelah data dihapus.

## Keputusan Desain

- **Form Request** memisahkan validasi dari controller (`IndexCourierRequest`, `StoreCourierRequest`, `UpdateCourierRequest`).
- **API Resource** (`CourierResource`) membuat bentuk respons eksplisit dan konsisten.
- **Query scope** di model (`search`, `ofLevels`) menjaga logika filter tetap rapi dan dapat dipakai ulang.
- **Whitelist `sort` dan `direction`** mencegah input bebas masuk ke `ORDER BY`.
- **Tiebreaker `id`** pada pengurutan menjaga hasil pagination tetap stabil ketika nama atau tanggal sama.
- **`withQueryString()`** mempertahankan filter saat berpindah halaman.
- **Hard delete** sesuai brief: data benar-benar hilang dari database.
- **Index database** pada `name` dan `level` membantu pengurutan dan filter.
- **Satu tabel `couriers`** dipilih karena level 1–5 adalah atribut tetap tanpa data tambahan; tabel lookup terpisah tidak diperlukan untuk cakupan brief ini.
- **Tanpa autentikasi dan tanpa UI** karena tidak diminta pada brief.

## Struktur Proyek

```text
app/
├── Http/
│   ├── Controllers/
│   │   └── CourierController.php
│   ├── Requests/
│   │   ├── IndexCourierRequest.php
│   │   ├── StoreCourierRequest.php
│   │   └── UpdateCourierRequest.php
│   └── Resources/
│       └── CourierResource.php
└── Models/
    └── Courier.php

database/
├── factories/
│   └── CourierFactory.php
├── migrations/
│   └── 2026_12_12_151511_create_couriers_table.php
└── seeders/
    ├── CourierSeeder.php
    └── DatabaseSeeder.php

routes/
└── api.php

tests/
└── Feature/
    └── CourierApiTest.php

api.http
README.md
```

## Batasan

- Hanya satu modul, yaitu `couriers`.
- Tanpa UI, autentikasi, dan otorisasi.
- Level kurir bernilai tetap 1–5 dan bukan master data terpisah.
- Pencarian memakai `LIKE`, bukan full-text search.
- `DELETE` bersifat permanen, tanpa soft delete.

## Lisensi

Project ini menggunakan lisensi MIT.
