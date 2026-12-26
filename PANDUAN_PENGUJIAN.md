# Panduan Pengujian DEMO Modul 5 — FlipPlay

## A. Persiapan

1. Pastikan `php artisan serve` berjalan.
2. Pastikan migration dan seeder sudah dijalankan.
3. Pastikan `php artisan storage:link` sudah berhasil.
4. Import `postman/FlipPlay_Modul5.postman_collection.json`.
5. Pastikan `base_url` adalah `http://127.0.0.1:8000`.
6. Gunakan header `Accept: application/json` pada seluruh request.

Akun seeded:

| Role | Email | Password |
|---|---|---|
| user | `alif@example.test` | `demo12345` |
| creator | `creator@flipplay.test` | `creator12345` |

## B. Daftar skenario dan status yang diharapkan

| No. | Skenario | Method dan endpoint | Status |
|---:|---|---|---:|
| 1 | Register pengguna baru | POST `/api/auth/register` | 201 |
| 2 | Register dengan role creator dari client | POST `/api/auth/register` dengan field `role` | 422 |
| 3 | Login user | POST `/api/auth/login` | 200 |
| 4 | Login creator | POST `/api/auth/login` | 200 |
| 5 | Login dengan password salah | POST `/api/auth/login` | 401 |
| 6 | Melihat profil akun aktif | GET `/api/auth/me` + Bearer Token | 200 |
| 7 | Mengakses me tanpa token | GET `/api/auth/me` | 401 |
| 8 | Melihat katalog media | GET `/api/media` | 200 |
| 9 | Melihat detail media | GET `/api/media/{media}` | 200 |
| 10 | Creator Studio tanpa token | GET `/api/creator/media` | 401 |
| 11 | Creator Studio dengan token user | GET `/api/creator/media` | 403 |
| 12 | Creator Studio dengan token creator | GET `/api/creator/media` | 200 |
| 13 | Creator membuat konten | POST `/api/creator/media` | 201 |
| 14 | Creator melihat detail konten | GET `/api/creator/media/{media}` | 200 |
| 15 | Creator memperbarui konten | PATCH `/api/creator/media/{media}` | 200 |
| 16 | Creator menghapus konten | DELETE `/api/creator/media/{media}` | 200 |
| 17 | Upload thumbnail format benar | POST `/api/creator/media` form-data | 201 |
| 18 | Upload thumbnail format salah | POST `/api/creator/media` dengan file non-gambar | 422 |
| 19 | Daftar seluruh user dengan token creator | GET `/api/users` | 200 |
| 20 | Daftar seluruh user dengan token user | GET `/api/users` | 403 |
| 21 | User melihat koleksinya sendiri | GET `/api/users/{user}/collection` | 200 |
| 22 | User mencoba melihat koleksi user lain | GET `/api/users/{user}/collection` | 403 |
| 23 | Menambah media ke koleksi | POST `/api/users/{user}/collection` | 201 |
| 24 | Menambah media yang sama dua kali | POST `/api/users/{user}/collection` | 409 |
| 25 | Menghapus media dari koleksi | DELETE `/api/users/{user}/collection/{media}` | 200 |
| 26 | Menggunakan token setelah logout | GET `/api/auth/me` dengan token lama | 401 |

## C. Pengujian file upload di Postman

1. Login sebagai `creator@flipplay.test` dan pastikan collection variable `creator_token` terisi.
2. Buka request **Create content + thumbnail**.
3. Pilih tab **Body → form-data**.
4. Isi `title`, `type`, `genre`, `release_year`, dan `description`.
5. Pada key `thumbnail`, ubah tipe menjadi **File**, lalu pilih file gambar JPG/JPEG/PNG/WEBP berukuran maksimal 10 MB.
6. Kirim request. Respons seharusnya `201 Created` dan memiliki `thumbnail_path` serta `thumbnail_url`.
7. Buka URL pada `thumbnail_url` di browser. Gambar harus dapat ditampilkan.
8. Periksa file di `storage/app/public/media/thumbnails/`.

Jangan menambahkan header `Content-Type: multipart/form-data` secara manual. Biarkan Postman membuat boundary secara otomatis.

## D. Pemeriksaan route

Jalankan:

```bash
php artisan route:list --path=api
```

Pastikan route autentikasi, katalog media, Creator Studio, profil pengguna, dan koleksi muncul. Route Creator Studio harus memiliki middleware `auth:api` dan `role:creator`.

## E. Pengujian otomatis Laravel

Jalankan test pada project Laravel, bukan pada folder `source/` mentah:

```bash
php artisan test --filter=FlipPlayApiTest
```

Test memakai `RefreshDatabase` dan `Storage::fake('public')`. Atur database testing yang terpisah, misalnya SQLite in-memory, sebelum menjalankannya. Jangan arahkan `RefreshDatabase` ke database utama yang berisi data penting.

## F. Penjelasan saat demo

- `JWTSubject` memungkinkan model `User` dipakai oleh package JWT.
- Guard `api` memakai driver `jwt`, sedangkan guard `web` tetap memakai session.
- `auth:api` memeriksa token sebelum request masuk ke controller.
- `CheckRole` memeriksa nilai `role` pengguna dari database. Urutannya harus `auth:api` lebih dahulu, baru `role:creator`.
- `401` berarti identitas belum terautentikasi; `403` berarti sudah login tetapi tidak memiliki hak akses.
- Register tidak menerima role. Role default diberikan oleh migration, sedangkan creator dibuat oleh seeder.
- Creator Studio memakai model `Media` yang sudah ada dari Modul 4 sehingga tidak membuat entitas konten baru.
- File gambar disimpan di disk `public`; database hanya menyimpan path relatif `thumbnail_path`.
- `storage:link` menghubungkan `public/storage` ke `storage/app/public`, sehingga URL file dapat dibuka melalui browser.
