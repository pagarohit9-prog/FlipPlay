# Checklist DEMO Modul 5 — FlipPlay

| Ketentuan DEMO Modul 5 | Implementasi |
|---|---|
| JWT sebagai autentikasi | Package `php-open-source-saver/jwt-auth`, guard `api`, model `User` mengimplementasikan `JWTSubject` |
| Endpoint register, login, logout, me | `AuthController` dan `routes/api.php` |
| Token login dan logout invalidasi token | `auth('api')->attempt()` dan `auth('api')->logout()` |
| Public dan protected route terpisah | Katalog `/api/media` public; profil, koleksi, auth me/logout, dan Creator Studio dilindungi `auth:api` |
| Role `user` dan `creator`, default user | Migration `add_role_to_users_table` |
| Role tidak dapat ditetapkan dari register | `role` tidak ada di `$fillable`; `RegisterRequest` memakai `prohibited` |
| Akun creator dibuat melalui seeder | `CreatorSeeder`, dipanggil dari `DatabaseSeeder` |
| Middleware role | `CheckRole`, alias `role` pada `bootstrap/app.php` |
| Creator Studio CRUD konten | `Route::apiResource('creator/media', MediaController::class)` di dalam `auth:api` dan `role:creator` |
| Upload file dan validasi | `SaveMediaRequest`: image, mimes JPG/JPEG/PNG/WEBP, max 10240 KB |
| Simpan di public storage | `store('media/thumbnails', 'public')` |
| URL publik dikembalikan | `MediaResource.thumbnail_url` |
| Uji berhasil dan gagal | Koleksi Postman Modul 5 dan `FlipPlayApiTest` |

## Perbedaan status penolakan

- `401 Unauthorized`: belum login, token tidak ada, tidak valid, kedaluwarsa, atau sudah logout.
- `403 Forbidden`: sudah login tetapi role bukan `creator` ketika mengakses Creator Studio.

## Pembagian role

| Fitur | user | creator |
|---|:---:|:---:|
| Register dan login | ✓ | ✓ |
| Melihat katalog media publik | ✓ | ✓ |
| Melihat profil sendiri dan koleksi sendiri | ✓ | ✓ |
| Mengelola koleksi sendiri | ✓ | ✓ |
| Melihat daftar semua pengguna | ✗ | ✓ |
| Creator Studio CRUD media | ✗ | ✓ |
