# FlipPlay — DEMO Modul 5 Pemrograman Web

Implementasi lanjutan **REST API FlipPlay pada Laravel 12**. Paket ini melanjutkan project DEMO Modul 4 yang sudah berisi resource `Media`, `User`, relasi `media_user`, CRUD media, dan koleksi pengguna. Pada Modul 5 ditambahkan JWT, middleware autentikasi, RBAC `user`/`creator`, Creator Studio, dan unggah thumbnail.

> Folder `source/` adalah file tambahan/pengganti untuk disalin ke project Laravel, bukan instalasi Laravel lengkap. Folder `vendor/` tidak disertakan.

## 1. Fitur yang diselesaikan

1. **JWT Authentication** — register, login, me, dan logout. Logout memasukkan token ke blacklist sehingga token lama ditolak.
2. **Middleware** — route publik dipisahkan dari route yang memerlukan `auth:api`.
3. **RBAC** — role minimal `user` dan `creator`; role default `user`; role tidak dapat dikirim saat register; akun creator dibuat oleh seeder.
4. **Creator Studio** — CRUD konten `Media` hanya untuk pengguna dengan role `creator`.
5. **File upload** — thumbnail konten divalidasi sebagai JPG/JPEG/PNG/WEBP, maksimal 10 MB, disimpan pada disk `public`, dan URL publik dikembalikan di respons.
6. **Postman** — koleksi pengujian untuk alur sukses dan gagal.

## 2. Cara melanjutkan project Modul 4 yang sudah ada

Lakukan backup project dan database terlebih dahulu. Buka folder project Laravel Modul 4, lalu salin **seluruh isi** folder `source/` dari paket ini ke folder project Laravel (merge folder dan izinkan file yang sama untuk diganti).

Jalankan perintah berikut dari terminal di folder project Laravel:

```bash
composer require php-open-source-saver/jwt-auth
php artisan vendor:publish --provider="PHPOpenSourceSaver\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret
```

### Tambahkan guard JWT

Buka `config/auth.php`. Pada bagian `guards`, pertahankan guard `web` yang sudah ada, lalu tambahkan guard `api` berikut:

```php
'api' => [
    'driver' => 'jwt',
    'provider' => 'users',
],
```

Pastikan penulisannya berada di dalam array `guards`, sejajar dengan `web`. Jika guard `api` sudah ada, ubah `driver`-nya menjadi `jwt`. Jangan mengganti provider `users` yang sudah disediakan Laravel.

### Atur `.env`

Pastikan konfigurasi database masih mengarah ke database project Modul 4 yang benar. Pastikan juga `APP_URL` sesuai alamat server lokal, misalnya:

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay_db
DB_USERNAME=root
DB_PASSWORD=
```

`JWT_SECRET` akan ditambahkan otomatis oleh perintah `php artisan jwt:secret`. Tambahkan juga `JWT_BLACKLIST_ENABLED=true` agar token yang sudah logout tidak dapat dipakai lagi. Jangan membagikan `.env` atau secret JWT.

### Jalankan migration, seeder, dan storage link

```bash
php artisan config:clear
php artisan migrate --seed
php artisan storage:link
php artisan route:list --path=api
php artisan serve
```

Migration Modul 5 menambahkan kolom `role` ke tabel `users` dan `thumbnail_path` ke tabel `media`. Migration lama Modul 4 tetap dipakai. `migrate --seed` tidak menghapus data lama; seeder memakai `firstOrCreate` untuk data contoh.

Jika sebelumnya sudah pernah menjalankan `storage:link`, Laravel mungkin memberi pesan bahwa link sudah ada. Itu bukan masalah selama `public/storage` memang mengarah ke `storage/app/public`.

## 3. Jika ingin membuat project Laravel baru (Windows)

Persiapan: PHP >= 8.2, Composer, MySQL (Laragon/XAMPP), dan Postman. Jalankan PowerShell dari folder hasil ekstraksi ZIP:

```powershell
.\setup_windows.ps1
```

Script membuat project Laravel 12, menyalin source, memasang package JWT, mem-publish konfigurasi JWT, dan membuat secret JWT. Setelah selesai:

1. Buat database MySQL kosong bernama `flipplay_db`.
2. Atur `.env` seperti contoh di atas.
3. Tambahkan guard `api` ke `config/auth.php` sesuai cuplikan pada bagian sebelumnya.
4. Jalankan `php artisan migrate --seed`, `php artisan storage:link`, dan `php artisan serve`.

## 4. Akun demo dari seeder

| Role | Email | Password |
|---|---|---|
| user | `alif@example.test` | `demo12345` |
| user | `nisrina@example.test` | `demo12345` |
| creator | `creator@flipplay.test` | `creator12345` |

Akun creator dibuat oleh `database/seeders/CreatorSeeder.php`. Pengguna yang mendaftar melalui API selalu mendapat role `user`. Role tidak ada di `$fillable` dan request register menolak field `role`.

## 5. Daftar endpoint

### Public

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/auth/register` | Registrasi pengguna baru (role otomatis `user`) |
| POST | `/api/auth/login` | Login dan memperoleh JWT |
| GET | `/api/media` | Melihat katalog media |
| GET | `/api/media/{media}` | Melihat detail media |

### Protected — wajib Bearer Token

| Method | Endpoint | Hak akses |
|---|---|---|
| GET | `/api/auth/me` | user dan creator |
| POST | `/api/auth/logout` | user dan creator |
| GET | `/api/users/{user}` | Pemilik akun atau creator |
| GET | `/api/users/{user}/collection` | Pemilik koleksi atau creator |
| POST | `/api/users/{user}/collection` | Pemilik koleksi atau creator |
| DELETE | `/api/users/{user}/collection/{media}` | Pemilik koleksi atau creator |
| GET | `/api/users` | creator saja |

### Creator Studio — wajib Bearer Token role creator

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/creator/media` | Daftar konten di Creator Studio |
| POST | `/api/creator/media` | Membuat konten dan mengunggah thumbnail opsional |
| GET | `/api/creator/media/{media}` | Detail konten |
| PUT/PATCH | `/api/creator/media/{media}` | Memperbarui konten; thumbnail dapat diganti |
| DELETE | `/api/creator/media/{media}` | Menghapus konten dan file thumbnail terkait |

**Catatan perubahan dari Modul 4:** endpoint baca katalog tetap menggunakan `/api/media` dan `/api/media/{media}`. Operasi tulis yang sebelumnya berada di `/api/media` dipindahkan ke `/api/creator/media` agar seluruh CRUD Creator Studio hanya dapat diakses creator. Endpoint profil dan koleksi kini juga memerlukan token.

**Catatan status akses:** tanpa token atau token tidak valid menghasilkan `401 Unauthorized`. Pengguna yang sudah login tetapi role-nya bukan `creator` akan mendapat `403 Forbidden` saat mengakses Creator Studio.

## 6. Pengujian Postman

Import file `postman/FlipPlay_Modul5.postman_collection.json`. Collection variable `base_url` secara default adalah `http://127.0.0.1:8000`.

Urutan yang disarankan:

1. Register user baru (opsional, untuk membuktikan role default).
2. Login user demo dan login creator demo. Token disimpan otomatis ke collection variable `user_token` dan `creator_token`.
3. Jalankan request katalog publik.
4. Jalankan uji Creator Studio tanpa token (harus 401), dengan token user (harus 403), lalu dengan token creator (harus berhasil).
5. Pada request **Create content + thumbnail**, buka Body → form-data. Isi field teks dan pilih file gambar pada key `thumbnail` (JPG/JPEG/PNG/WEBP, maksimal 10 MB). Jangan mengatur `Content-Type` secara manual karena Postman akan membuat boundary multipart. Untuk mengganti thumbnail pada konten yang sudah ada, gunakan request POST dengan field form-data `_method=PATCH` serta field `thumbnail`, agar PHP tetap membaca upload multipart.
6. Cek `thumbnail_path` dan `thumbnail_url` pada respons. Buka `thumbnail_url` di browser untuk memastikan file bisa diakses.
7. Jalankan uji koleksi pengguna, logout, lalu uji kembali token lama (harus 401).

Postman menyimpan token dari respons login secara otomatis. Jika token sudah kedaluwarsa atau sudah logout, jalankan ulang request login yang sesuai.

## 7. File upload dan lokasi penyimpanan

File disimpan di:

```text
storage/app/public/media/thumbnails/
```

Database hanya menyimpan path relatif pada kolom `media.thumbnail_path`. Setelah `php artisan storage:link`, file dapat diakses melalui URL publik di `thumbnail_url` pada respons API.

Untuk memastikan logout benar-benar memasukkan token ke blacklist, pastikan `config/jwt.php` memakai `blacklist_enabled` bernilai `true` (atau `JWT_BLACKLIST_ENABLED=true` di `.env`).

Aturan validasi thumbnail:

- `nullable`: thumbnail boleh tidak disertakan.
- `image`: file harus berupa gambar.
- `mimes:jpg,jpeg,png,webp`: format dibatasi.
- `max:10240`: ukuran maksimal 10 MB.

## 8. Pengujian otomatis

Setelah dependency terpasang dan `.env` database sudah benar, jalankan:

```bash
php artisan test --filter=FlipPlayApiTest
```

Test menggunakan `RefreshDatabase`. Jalankan dengan database testing yang terpisah (misalnya SQLite in-memory) agar database utama tidak terhapus atau berubah. Lihat `PANDUAN_PENGUJIAN.md` untuk skenario manual dan hasil yang diharapkan.

## 9. Struktur source

```text
source/
├── app/
│   ├── Http/Controllers/Api/ (Auth, Media, User, Collection)
│   ├── Http/Middleware/CheckRole.php
│   ├── Http/Requests/ (Register, Login, SaveMedia, AddMediaToCollection)
│   ├── Http/Resources/ (UserResource, MediaResource)
│   └── Models/ (User, Media)
├── bootstrap/app.php
├── database/
│   ├── migrations/ (migration Modul 4 + role + thumbnail_path)
│   └── seeders/ (DatabaseSeeder, CreatorSeeder)
├── routes/api.php
└── tests/Feature/FlipPlayApiTest.php
```
