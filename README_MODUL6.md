# FlipPlay — Integrasi Frontend Modul 6

Paket ini melanjutkan backend FlipPlay Modul 5 dan menambahkan frontend JavaScript murni sesuai DEMO Modul 6. Backend Laravel tidak dibangun ulang. Folder `source/` yang ada di paket Modul 5 tetap menjadi source backend yang disalin/diterapkan ke project Laravel Modul 4–5 milikmu.

## Isi tambahan Modul 6

- `frontend/`: halaman Beranda, Login, Register, dan Creator Studio.
- `frontend/js/api.js`: satu fungsi `apiFetch()` untuk base URL, Bearer token, response, dan penanganan 401.
- `frontend/js/creator.js`: tambah, edit, hapus konten, upload thumbnail `FormData`, loading, dan error validasi per field.
- `API.md`: dokumentasi method, endpoint, autentikasi, role, dan deskripsi.
- `.env.example`: contoh variabel environment tanpa secret.
- `frontend/.env.example`: contoh base URL untuk konfigurasi saat memakai build tool.

## 1. Jalankan backend Modul 5

Jika kamu sudah mempunyai project Laravel Modul 4–5 yang berjalan, lanjutkan project tersebut. Jangan membuat database baru atau menghapus data lama hanya untuk memakai frontend ini.

Pastikan `.env` backend mengarah ke database project yang benar. Jalankan dari folder Laravel:

```bash
php artisan config:clear
php artisan migrate --seed
php artisan storage:link
php artisan route:list --path=api
php artisan serve
```

Backend default berjalan di `http://127.0.0.1:8000`. Pastikan guard `api` menggunakan driver `jwt`, `JWT_SECRET` sudah dibuat, dan `JWT_BLACKLIST_ENABLED=true`.

Akun demo dari seeder:

| Role | Email | Password |
|---|---|---|
| user | `alif@example.test` | `demo12345` |
| user | `nisrina@example.test` | `demo12345` |
| creator | `creator@flipplay.test` | `creator12345` |

## 2. Atur koneksi frontend

Buka `frontend/config.js`. Nilai default:

```js
window.FLIPPLAY_CONFIG = {
    API_BASE_URL: 'http://127.0.0.1:8000/api'
};
```

Ubah `API_BASE_URL` jika backend memakai alamat atau port berbeda. Jangan menambahkan `/` di akhir base URL.

## 3. Atur CORS backend

Buka `config/cors.php` di project Laravel. Pastikan `allowed_origins` mencakup origin frontend yang digunakan. Contoh jika memakai VS Code Live Server:

```php
'allowed_origins' => ['http://127.0.0.1:5500', 'http://localhost:5500'],
```

Sesuaikan dengan alamat yang benar-benar muncul di browser, lalu jalankan:

```bash
php artisan config:clear
```

Jangan mengatasi CORS dengan `mode: 'no-cors'`; browser tidak akan memberikan response API yang dapat dibaca JavaScript.

## 4. Jalankan frontend

Cara termudah adalah membuka folder `frontend` di VS Code, lalu menjalankan `index.html` dengan ekstensi Live Server. Buka alamat yang diberikan Live Server, biasanya `http://127.0.0.1:5500`.

Jangan membuka halaman dengan `file://`; gunakan local web server agar request API dan navigasi berjalan konsisten.

## 5. Alur demo sesuai Modul 6

1. Buka Beranda. Katalog diambil dari `GET /api/media` dan menampilkan loading state.
2. Daftar akun baru. Registrasi melalui API selalu menghasilkan role `user`.
3. Login dengan akun user. Token dan role disimpan di `localStorage`.
4. Pastikan menu Creator Studio tidak tampil untuk user.
5. Coba buka `creator.html` secara langsung dengan akun user atau tanpa login. Browser mengalihkan ke halaman login.
6. Logout, lalu login dengan akun creator demo.
7. Menu Creator Studio tampil. Tambahkan konten dengan thumbnail.
8. Coba kosongkan judul atau pilih data yang tidak valid untuk melihat error validasi pada field.
9. Pastikan konten baru tampil di Creator Studio dan Beranda, serta gambar tampil menggunakan `thumbnail_url` dari API.
10. Edit konten (thumbnail baru opsional) atau hapus konten.
11. Hapus token melalui DevTools lalu coba aksi protected. Respons 401 menghapus sesi dan mengarahkan ke login.
12. Login lagi lalu logout. Logout memanggil endpoint API dan menghapus token di sisi browser.

## 6. Catatan kesesuaian terhadap backend Modul 5

Ada perbedaan bentuk response yang harus diikuti oleh frontend ini:

- Endpoint login pada `AuthController` Modul 5 mengembalikan profil di `result.data`, token di `result.token`. Karena itu frontend mengambil `result.data.role`, bukan mengasumsikan `result.user.role`.
- Endpoint Resource Laravel seperti katalog media membungkus daftar dalam `result.data` dan pagination dalam `result.meta`.
- Nama field file dari API FlipPlay adalah `thumbnail` saat upload dan `thumbnail_url` pada response, bukan `file_path` / `file_url`.
- Endpoint katalog publik adalah `/api/media`; Creator Studio menggunakan `/api/creator/media`.
- Update file dikirim sebagai `POST` dengan field `_method=PATCH`, sesuai method spoofing Laravel/PHP.

## 7. Dokumentasi dan pemeriksaan

- Lihat `API.md` untuk daftar endpoint.
- Lihat `PANDUAN_PENGUJIAN.md` dan `CHECKLIST_RUBRIK.md` untuk pengujian backend Modul 5.
- `.env` asli tidak boleh dimasukkan ke repository publik. Jangan membagikan `APP_KEY`, `JWT_SECRET`, atau password database.

## Batas paket yang diberikan

ZIP awal yang kamu unggah berisi source backend tambahan Modul 5, dokumentasi dan Postman Collection, bukan keseluruhan folder project Laravel dan belum berisi frontend. Karena itu paket hasil penyesuaian ini menambahkan frontend Modul 6 dan dokumentasi integrasinya, sambil mempertahankan source backend yang kamu berikan. Untuk menjalankannya, terapkan source backend tersebut pada project Laravel Modul 4–5 yang sudah kamu gunakan.
