# tugasWeb — JWT, File Upload & File Storage

Project lanjutan mata kuliah **Pemrograman Web** (Tugas Minggu 12). Website yang awalnya berupa halaman statis (HTML/CSS/JS) kini di-upgrade menjadi aplikasi **Laravel** dengan autentikasi **JWT**, **file upload**, dan **file storage** privat.

Fitur lama tetap dipertahankan: sapaan otomatis berdasarkan waktu, jam digital, kutipan inspiratif dari API (DummyJSON + MyMemory), dan halaman Tentang Saya.

---

## Daftar Fitur

| Kategori | Fitur | Keterangan |
| --- | --- | --- |
| Fitur lama | Sapaan otomatis | Selamat pagi/siang/sore/malam sesuai jam perangkat |
| Fitur lama | Jam digital | Menampilkan waktu saat ini (format Indonesia) |
| Fitur lama | Kutipan inspiratif | Diambil dari DummyJSON, diterjemahkan via MyMemory, ada fallback lokal |
| Fitur lama | Halaman Tentang | Halaman kedua yang tetap dapat diakses |
| Baru | Registrasi | Akun baru langsung mendapat token JWT |
| Baru | Login / Logout | Token JWT diterbitkan saat login, cookie dihapus saat logout |
| Baru | Halaman terproteksi | `/dashboard` hanya bisa dibuka dengan JWT valid |
| Baru | Upload file | JPG, JPEG, PNG, PDF — maksimal 5 MB, divalidasi di server |
| Baru | Daftar file | Menampilkan nama, tipe, ukuran, dan waktu unggah |
| Baru | Download file | Hanya pemilik file yang boleh mengunduh |
| Baru | Hapus file | Menghapus data di database sekaligus file di storage |
| Baru | REST API ber-JWT | Semua endpoint API dilindungi middleware JWT |

---

## Screenshot

### 1. Beranda — fitur lama tetap berjalan

![Beranda](docs/screenshots/01-beranda.png)

### 2. Halaman Tentang

![Tentang](docs/screenshots/02-tentang.png)

### 3. Halaman Daftar Akun

![Daftar](docs/screenshots/03-register.png)

### 4. Halaman Login (JWT)

![Login](docs/screenshots/04-login.png)

### 5. Dashboard sebelum ada file

![Dashboard kosong](docs/screenshots/05-dashboard-kosong.png)

### 6. Dashboard setelah upload (PDF & PNG)

![Dashboard setelah upload](docs/screenshots/06-dashboard-setelah-upload.png)

### 7. Endpoint API dengan header `Authorization: Bearer <token>`

![API JWT](docs/screenshots/07-api-jwt.png)

---

## Teknologi

- **Laravel 13** (PHP 8.5)
- **MySQL** (XAMPP)
- **firebase/php-jwt** — pembuatan & verifikasi token JWT (HS256)
- **Blade** + CSS + JavaScript
- Laravel **Storage** (disk `local` / privat)

---

## Struktur Folder Penting

```
tugasWeb/
├── app/
│   ├── Console/Commands/GenerateJwtSecret.php   # php artisan jwt:secret
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php                # register, login, me, logout
│   │   │   └── FileController.php                # upload, list, download, delete
│   │   └── Middleware/
│   │       ├── JwtAuthenticate.php               # wajib token valid
│   │       └── JwtAuthenticateOptional.php       # kenali user tanpa memblokir
│   ├── Models/
│   │   ├── User.php
│   │   └── UploadedFile.php
│   └── Services/JwtService.php                   # encode/decode JWT
├── config/jwt.php
├── database/migrations/..._create_uploaded_files_table.php
├── resources/views/
│   ├── layouts/app.blade.php
│   ├── home.blade.php                            # hasil konversi index.html
│   ├── tentang.blade.php                         # hasil konversi tentang.html
│   ├── auth/login.blade.php
│   ├── auth/register.blade.php
│   └── dashboard.blade.php
├── public/css/style.css                          # style lama + tambahan halaman baru
├── routes/
│   ├── web.php
│   └── api.php
└── docs/screenshots/
```

---

## Cara Menjalankan

### 1. Clone & install dependency

```bash
git clone https://github.com/nasril0/tugasWeb.git
cd tugasWeb
composer install
```

### 2. Siapkan environment

```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

### 3. Siapkan database MySQL (XAMPP)

1. Buka **XAMPP Control Panel**, klik **Start** pada **MySQL**.
2. Buat database bernama `tugasWebKelas` (bisa lewat phpMyAdmin).
3. Pastikan konfigurasi `.env` sesuai:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tugasWebKelas
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrasi & data awal

```bash
php artisan migrate --seed
```

### 5. Jalankan aplikasi

```bash
php artisan serve
```

Buka **http://127.0.0.1:8000**.

### Akun demo

| Email | Password |
| --- | --- |
| `demo@tugasweb.test` | `password123` |

> Catatan: jika memakai `php artisan serve` bawaan PHP dan ingin mengunggah file
> lebih dari 2 MB, naikkan `upload_max_filesize` pada `php.ini`. XAMPP (Apache)
> secara default sudah mengizinkan hingga 40 MB.

---

## Penerapan Topik

### 1. Autentikasi JWT

Token dibuat di `app/Services/JwtService.php` menggunakan `firebase/php-jwt`
dengan algoritma **HS256** dan masa berlaku 8 jam:

```php
$payload = [
    'iss' => config('jwt.issuer'),
    'sub' => $user->id,
    'iat' => $now,
    'nbf' => $now,
    'exp' => $now + config('jwt.ttl'),
    'jti' => bin2hex(random_bytes(16)),
];

return JWT::encode($payload, $secret, 'HS256');
```

Saat login/registrasi (`AuthController`), token dikirim dua cara:

1. **Response JSON** (`token`) → disimpan di `localStorage` untuk dipakai sebagai
   header `Authorization: Bearer <token>` ketika memanggil API.
2. **Cookie `HttpOnly`** → dipakai halaman web (Blade) agar bisa dilindungi
   middleware tanpa bisa dibaca JavaScript.

Route yang dilindungi memakai middleware `jwt.auth`:

```php
Route::get('/dashboard', fn () => view('dashboard'))
    ->middleware('jwt.auth')
    ->name('dashboard');

Route::middleware('jwt.auth')->group(function () {
    Route::get('files', [FileController::class, 'index']);
    Route::post('files', [FileController::class, 'store']);
    // ...
});
```

Middleware `JwtAuthenticate` membaca token dari header **atau** cookie,
memverifikasi tanda tangan & masa berlaku, lalu mengisi user pada request:

```php
$token = $request->bearerToken() ?: $request->cookie(config('jwt.cookie'));
$payload = $this->jwt->decode($token);
$user = User::find($payload->sub);
Auth::setUser($user);
```

Jika token tidak ada/invalid, request API dijawab **401**, sedangkan halaman web
diarahkan ke `/login`.

### 2. File Upload

Validasi dilakukan di server (`FileController@store`):

```php
$request->validate([
    'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
]);
```

File disimpan ke disk privat dan metadata dicatat ke tabel `uploaded_files`
(`user_id`, `original_name`, `stored_path`, `mime_type`, `size`):

```php
$path = $upload->store('uploads/'.$user->id, 'local');

$user->files()->create([
    'original_name' => $upload->getClientOriginalName(),
    'stored_path' => $path,
    'mime_type' => $upload->getMimeType(),
    'size' => $upload->getSize(),
]);
```

### 3. File Storage

File **tidak** diletakkan di folder publik. File tersimpan di
`storage/app/private/uploads/{user_id}` melalui disk `local`, sehingga tidak
bisa diakses langsung lewat URL.

Akses file hanya melalui route controller yang memeriksa kepemilikan:

```php
abort_unless($file->user_id === $request->user()->id, 403);

return Storage::disk('local')->download($file->stored_path, $file->original_name);
```

Saat file dihapus, data di database dan file fisik di storage dihapus bersama:

```php
Storage::disk('local')->delete($file->stored_path);
$file->delete();
```

---

## Endpoint API

| Method | Endpoint | Autentikasi | Keterangan |
| --- | --- | --- | --- |
| POST | `/api/auth/register` | — | Registrasi + terbitkan token |
| POST | `/api/auth/login` | — | Login + terbitkan token |
| POST | `/api/auth/logout` | JWT | Hapus cookie token |
| GET | `/api/auth/me` | JWT | Data user pemilik token |
| GET | `/api/files` | JWT | Daftar file milik user |
| POST | `/api/files` | JWT | Upload file (multipart `file`) |
| GET | `/api/files/{id}/download` | JWT | Unduh file (hanya pemilik) |
| DELETE | `/api/files/{id}` | JWT | Hapus file (hanya pemilik) |

Contoh pemakaian:

```bash
# Login dan ambil token
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"demo@tugasweb.test","password":"password123"}'

# Upload file dengan token
curl -X POST http://127.0.0.1:8000/api/files \
  -H "Authorization: Bearer <TOKEN>" \
  -F "file=@laporan.pdf"

# Daftar file
curl http://127.0.0.1:8000/api/files \
  -H "Authorization: Bearer <TOKEN>"
```

---

## Pengujian yang Sudah Dilakukan

- Registrasi & login menghasilkan token JWT yang valid.
- Token dipakai untuk mengakses `/api/auth/me` dan `/api/files` (200).
- Akses tanpa token ditolak **401**.
- `/dashboard` tanpa cookie diarahkan ke `/login`; dengan cookie JWT berhasil (200).
- Upload PDF & PNG berhasil, file tersimpan di `storage/app/private/uploads/...`.
- Upload tipe file terlarang ditolak **422**.
- User lain tidak bisa mengunduh file milik user pertama (**403**).
- Download mengembalikan file asli; hapus file membersihkan database & storage.
- Logout menghapus cookie sehingga dashboard kembali terproteksi.
- Fitur lama (sapaan, jam, kutipan API, halaman Tentang) tetap berjalan.

---

## Catatan Keamanan

- `.env` tidak ikut di-commit; `.env.example` disediakan sebagai template.
- `JWT_SECRET` dibuat acak dengan `php artisan jwt:secret` (64 karakter).
- Token disimpan pada cookie **HttpOnly** + **SameSite=Lax** dan juga dikirim
  sebagai Bearer token untuk kebutuhan API.
- Password di-hash dengan bcrypt (cast `hashed` pada model `User`).
- File disimpan privat dan hanya bisa diakses pemiliknya.
- Untuk produksi: aktifkan HTTPS, set `JWT_COOKIE_SECURE=true`, dan
  pertimbangkan refresh token/blacklist token saat logout.

---

## Author

**Nasril0** — Tugas Mata Kuliah Pemrograman Web, Informatika UMM.
