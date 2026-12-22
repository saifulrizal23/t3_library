# Katalog Buku Lokal

Aplikasi Laravel 13 untuk mengelola katalog buku dan menyinkronkannya dengan Open Library Search API (tugas T3 MKU221505).

## Menjalankan

Butuh PHP 8.3, Composer, dan MySQL. Buat database `t3_library` (dan `t3_library_test` untuk pengujian), lalu:

```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
```

Jalankan dua terminal:

```
php artisan serve
php artisan queue:work --timeout=200
```

Buka http://127.0.0.1:8000. Tanpa `queue:work`, sinkronisasi akan tetap berstatus antre.

## REST API

| Metode | URL | Fungsi | Status |
|---|---|---|---|
| GET | `/api/books?search=` | Daftar buku | 200 |
| POST | `/api/books` | Tambah buku | 201, 422 |
| GET | `/api/books/{id}` | Detail buku | 200, 404 |
| PUT, PATCH | `/api/books/{id}` | Ubah buku | 200, 404, 422 |
| DELETE | `/api/books/{id}` | Hapus buku | 204, 404 |
| GET | `/api/sync-logs` | Riwayat sinkronisasi | 200 |
| POST | `/api/sync-logs` | Mulai sinkronisasi (`keyword`, `limit`) | 202, 422, 429 |
| GET | `/api/sync-logs/{id}` | Hasil sinkronisasi dan bukunya | 200, 404 |

## Pengujian

`php artisan test` memakai database `t3_library_test`, yang isinya dikosongkan setiap kali dijalankan.

Impor `laporan/T3_Katalog_Buku.postman_collection.json` ke Postman, lalu jalankan folder 1 dan 2 lewat Collection Runner. Untuk folder 3, hentikan worker biasa dan jalankan di dua terminal PowerShell:

```
php -S 127.0.0.1:8099 tests/Fixtures/open-library-mock.php
```

```
$env:OPEN_LIBRARY_BASE_URL='http://127.0.0.1:8099'; $env:OPEN_LIBRARY_TIMEOUT='2'; php artisan queue:work --timeout=200
```
