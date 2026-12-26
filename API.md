# FlipPlay API — Dokumentasi Endpoint

Base URL lokal: `http://127.0.0.1:8000/api`

Header umum:
- `Accept: application/json`
- Protected endpoint: `Authorization: Bearer <JWT>`

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/auth/register` | Tidak | Publik | Registrasi akun; role otomatis `user` |
| POST | `/auth/login` | Tidak | Publik | Login dan memperoleh JWT |
| GET | `/auth/me` | Bearer | user, creator | Profil pengguna aktif |
| POST | `/auth/logout` | Bearer | user, creator | Logout dan invalidasi token |
| GET | `/media` | Tidak | Publik | Daftar katalog media dengan pagination |
| GET | `/media/{media}` | Tidak | Publik | Detail media |
| GET | `/creator/media` | Bearer | creator | Daftar media untuk Creator Studio |
| POST | `/creator/media` | Bearer | creator | Tambah konten; dapat mengunggah `thumbnail` |
| GET | `/creator/media/{media}` | Bearer | creator | Detail konten Creator Studio |
| PUT/PATCH | `/creator/media/{media}` | Bearer | creator | Ubah konten; thumbnail baru opsional |
| DELETE | `/creator/media/{media}` | Bearer | creator | Hapus konten dan thumbnail terkait |
| GET | `/users` | Bearer | creator | Daftar pengguna |
| GET | `/users/{user}` | Bearer | Pemilik akun atau creator | Detail pengguna |
| GET | `/users/{user}/collection` | Bearer | Pemilik koleksi atau creator | Lihat koleksi pengguna |
| POST | `/users/{user}/collection` | Bearer | Pemilik koleksi atau creator | Tambah media ke koleksi |
| DELETE | `/users/{user}/collection/{media}` | Bearer | Pemilik koleksi atau creator | Hapus media dari koleksi |

## Upload thumbnail

`POST /creator/media` menggunakan `multipart/form-data` dengan field:
- `title` (wajib)
- `type` (wajib: `film`, `series`, `game`, `music`)
- `genre` (wajib)
- `release_year` (opsional)
- `description` (opsional)
- `thumbnail` (opsional saat create; gambar JPG/JPEG/PNG/WEBP maksimal 10 MB)

Saat update dengan file, kirim `POST /creator/media/{media}` dan sertakan `_method=PATCH` bersama field form-data. Jangan set `Content-Type` secara manual; browser harus membuat multipart boundary.

Response `MediaResource` menyertakan `thumbnail_url` untuk menampilkan gambar.

## Status error yang perlu ditangani

| Status | Arti |
|---|---|
| 401 | Belum login, token tidak valid/kedaluwarsa, atau token sudah logout |
| 403 | Sudah login tetapi role tidak memiliki izin |
| 404 | Resource tidak ditemukan |
| 409 | Relasi media ke koleksi sudah ada |
| 422 | Validasi input gagal; response menyertakan `errors` per field |

Endpoint auth login pada backend ini mengembalikan `data` (profil user) dan `token` sebagai properti response utama. Resource katalog mengembalikan `data` dan `meta`.
