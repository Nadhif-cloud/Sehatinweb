# Sehatin

Sehatin adalah website bertema kesehatan yang menyediakan informasi program olahraga, menu makanan sehat, kalkulator BMI, serta rencana aktivitas harian. Project ini dikembangkan bertahap dari halaman statis dan PHP sampai aplikasi Laravel untuk pengelolaan program.

## Struktur Project Saat Ini

Aplikasi Laravel Week 9 berada di folder utama repository. Folder `app/`, `routes/`, `resources/`, dan `database/migrations/` adalah bagian aplikasi Laravel yang aktif. File HTML, CSS, JavaScript, serta folder `controller/`, `model/`, dan `view/` di root merupakan hasil tahap tugas sebelumnya dan dipertahankan sebagai riwayat pekerjaan. `public/sehatin.html` adalah salinan halaman utama yang disajikan oleh route `/`, sedangkan aset pada `public/assets/` dipakai oleh halaman di dalam folder `public/`.

## Riwayat Pekerjaan Week 1–7

Seluruh task berikut ditandai selesai berdasarkan file dan riwayat perubahan yang terdapat di repository project.

### Week 1 — Inisialisasi dan konsep aplikasi

- [x] **Task 1 — Menentukan ide dan tujuan aplikasi.** Sehatin dibuat sebagai website pendamping gaya hidup sehat dengan fitur olahraga, makanan sehat, BMI, dan agenda harian.
- [x] **Task 2 — Membuat rancangan halaman awal.** Struktur halaman landing, navigasi, hero section, serta bagian fitur mulai disusun.
- [x] **Task 3 — Membuat project awal dan aset dasar.** Project awal dibuat dengan struktur aplikasi web, logo Sehatin, komponen halaman, dan konfigurasi dasar.

### Week 2 — Struktur HTML dan tampilan dasar

- [x] **Task 1 — Membuat struktur HTML halaman utama.** Halaman utama dikembangkan dalam [index.html](./index.html) dengan section landing, fitur, agenda, dan konten Sehatin.
- [x] **Task 2 — Menambahkan halaman latihan dan pendukung.** Halaman [1.html](./1.html) dan [2.html](./2.html) dibuat sebagai halaman latihan terpisah.
- [x] **Task 3 — Menambahkan aset visual dan styling.** Logo, gambar fitur, [style.css](./style.css), serta [2.css](./2.css) digunakan untuk membangun tampilan dan identitas visual website.

### Week 3 — Penyempurnaan tampilan dan interaksi halaman

- [x] **Task 1 — Memperbaiki layout halaman utama.** Section, kartu fitur, navigasi, dan konten landing ditata agar lebih terstruktur.
- [x] **Task 2 — Memperbaiki halaman login dan alur pengguna.** Perbaikan bug dan tampilan halaman login dilakukan pada riwayat pengembangan project.
- [x] **Task 3 — Menyempurnakan tampilan agar responsif.** Spacing, warna, tombol, kartu, serta tampilan pada ukuran layar berbeda diperbaiki.

### Week 4 — JavaScript dan data dinamis client-side

- [x] **Task 1 — Menambahkan pengambilan data menggunakan JavaScript.** [script.js](./script.js) menangani request data dan state proses pemuatan.
- [x] **Task 2 — Menampilkan data ke halaman secara dinamis.** Data program dan konten halaman dirender ke DOM menggunakan JavaScript.
- [x] **Task 3 — Menambahkan interaksi dan penanganan kondisi request.** Loading, error, data kosong, serta interaksi halaman ditangani di sisi client.

### Week 5 — Migrasi ke PHP server-side

- [x] **Task 1 — Membuat halaman PHP.** [index.php](./index.php) disiapkan sebagai entry point untuk menjalankan aplikasi melalui server PHP.
- [x] **Task 2 — Membaca data JSON di server.** [data/program.json](./data/program.json) digunakan sebagai sumber data program dan menu Sehatin.
- [x] **Task 3 — Menampilkan konten dinamis dengan PHP.** Data program diproses di server dan ditampilkan menjadi kartu menu pada halaman Sehatin.

### Week 6 — Penerapan struktur controller, model, dan view

- [x] **Task 1 — Membuat controller aplikasi.** [controller/fileController.php](./controller/fileController.php) menangani alur request dan pemilihan halaman.
- [x] **Task 2 — Membuat model data Sehatin.** [model/sehatin.php](./model/sehatin.php) mengelola data profil dan program yang digunakan aplikasi.
- [x] **Task 3 — Memisahkan tampilan dari logika aplikasi.** Tampilan dinamis dipindahkan ke [view/sehatin-page.php](./view/sehatin-page.php) sehingga struktur project lebih terorganisir.

### Week 7 — Integrasi, upgrade fitur, dan dokumentasi

- [x] **Task 1 — Mengintegrasikan seluruh bagian aplikasi.** Entry point, controller, model, view, data JSON, JavaScript, CSS, dan aset dihubungkan menjadi satu project.
- [x] **Task 2 — Meng-upgrade halaman rekomendasi menu sehat.** [view/sehatin-page.php](./view/sehatin-page.php) menampilkan nama menu, gambar, jenis makanan, tingkat kesulitan, kalori, waktu memasak, dan bahan.
- [x] **Task 3 — Menambahkan keamanan dan penanganan error dasar.** Data keluaran di-escape dengan `htmlspecialchars`, data JSON divalidasi, serta kondisi data gagal atau kosong diberi pesan kepada pengguna.

### Week 9 — Aplikasi Laravel untuk pengelolaan program

- [x] **Task 1 — Menyiapkan fondasi Laravel dan struktur data program.** Project Laravel dilengkapi konfigurasi aplikasi, model [Program](./app/Models/Program.php), serta migration [create_programs_table](./database/migrations/2026_11_11_000000_create_programs_table.php) untuk menyimpan nama dan deskripsi program.
- [x] **Task 2 — Membuat fitur CRUD program.** [ProgramController](./app/Http/Controllers/ProgramController.php) menangani daftar, detail, tambah, edit, dan hapus program. Fitur dihubungkan melalui resource route di [routes/web.php](./routes/web.php) dan halaman Blade pada `resources/views/programs/`.
- [x] **Task 3 — Menambahkan validasi dan alur formulir.** Form tambah dan edit memakai [StoreProgramRequest](./app/Http/Requests/StoreProgramRequest.php) serta [UpdateProgramRequest](./app/Http/Requests/UpdateProgramRequest.php). Setelah data disimpan, diperbarui, atau dihapus, pengguna diarahkan kembali ke daftar dengan pesan status.

### Week 10 — Controller, routing, validasi, dan REST API

- [x] **Task 1 — Menangani CRUD melalui controller.** Route web mengarahkan operasi daftar, detail, tambah, ubah, dan hapus ke [ProgramController](./app/Http/Controllers/ProgramController.php).
- [x] **Task 2 — Memvalidasi request create dan update.** [StoreProgramRequest](./app/Http/Requests/StoreProgramRequest.php) dan [UpdateProgramRequest](./app/Http/Requests/UpdateProgramRequest.php) mewajibkan nama serta deskripsi; nama dibatasi maksimal 100 karakter.
- [x] **Task 3 — Menyediakan REST API program.** [ProgramApiController](./app/Http/Controllers/ProgramApiController.php) mengembalikan data JSON untuk operasi CRUD dan menggunakan status HTTP `200`, `201`, `404`, serta `422` sesuai hasil request. Endpoint didaftarkan melalui [routes/api.php](./routes/api.php).

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| `GET` | `/api/programs` | Mengambil semua program |
| `POST` | `/api/programs` | Membuat program |
| `GET` | `/api/programs/{id}` | Mengambil detail program |
| `PUT` / `PATCH` | `/api/programs/{id}` | Memperbarui program |
| `DELETE` | `/api/programs/{id}` | Menghapus program |

### Week 11 — JWT Authentication & Portal Akun Pengguna (Sprint 09)

- [x] **Task 1 — Implementasi JWT Login & Registrasi.** [AuthApiController](./app/Http/Controllers/Api/AuthApiController.php) menyediakan endpoint `POST /api/login` dan `POST /api/register` yang memverifikasi kredensial pengguna, membedakan kondisi user tidak ditemukan dan password salah, serta menerbitkan token JWT bertanda tangan `HS256` melalui [JwtService](./app/Services/JwtService.php).
- [x] **Task 2 — Proteksi Endpoint Program API.** Seluruh route `/api/programs` serta `/api/me` dan `/api/logout` diamankan menggunakan [JwtMiddleware](./app/Http/Middleware/JwtMiddleware.php) (`jwt.auth`). Request tanpa header `Authorization: Bearer <token>` atau dengan token tidak valid/kedaluwarsa ditolak dengan status `401 Unauthorized`.
- [x] **Task 3 — Pengujian Autentikasi JWT & Halaman Selamat Datang Web.** Alur login dan registrasi web melalui [AuthController](./app/Http/Controllers/AuthController.php) mengarahkan pengguna yang berhasil masuk ke **Halaman Selamat Datang (`/welcome`)** terlebih dahulu (tidak langsung ke landing page), lengkap dengan inspektor token JWT aktif serta konsol pengujian langsung skenario Task 03 (`Token Valid`, `Tanpa Token`, dan `Token Invalid`).

| Method | Endpoint | Proteksi | Fungsi |
| --- | --- | --- | --- |
| `POST` | `/api/login` | Publik | Login dan memperoleh `access_token` JWT (`bearer`) |
| `POST` | `/api/register` | Publik | Registrasi akun baru dan memperoleh `access_token` JWT |
| `GET` | `/api/me` | `Bearer JWT` | Mengambil profil akun berdasarkan token aktif |
| `POST` | `/api/logout` | `Bearer JWT` | Menonaktifkan (revoke) token JWT yang sedang dipakai |
| `GET` / `POST` / `PUT` / `DELETE` | `/api/programs` | `Bearer JWT` | Operasi CRUD Program yang telah diproteksi JWT |

### Week 12 — File Storage & File Upload (Sprint 10)

- [x] **Task 1 — Add Image Field.** Migration [add_image_to_programs_table](./database/migrations/2026_12_02_000000_add_image_to_programs_table.php) menambahkan kolom `image` (`nullable`) pada tabel `programs`, dan model [Program](./app/Models/Program.php) mengizinkan penyimpanan path relatif gambar.
- [x] **Task 2 — Build File Upload.** Form program pada [form.blade.php](./resources/views/programs/form.blade.php) menggunakan `enctype="multipart/form-data"` dengan input `image`, kemudian [ProgramController](./app/Http/Controllers/ProgramController.php) menyimpan file fisik ke `storage/app/public/programs` menggunakan `$request->file('image')->store('programs', 'public')`.
- [x] **Task 3 — Add File Validation.** [StoreProgramRequest](./app/Http/Requests/StoreProgramRequest.php) dan [UpdateProgramRequest](./app/Http/Requests/UpdateProgramRequest.php) memvalidasi keberadaan file (`required` saat tambah), tipe gambar (`image`), serta ukuran maksimal `2048` KB (`max:2048`) sebelum file disimpan ke storage.
- [x] **Task 4 — Display Uploaded Image.** Symbolic link `public/storage` diaktifkan melalui `php artisan storage:link`, dan gambar ditampilkan pada halaman daftar ([index.blade.php](./resources/views/programs/index.blade.php)), detail ([show.blade.php](./resources/views/programs/show.blade.php)), form edit, serta ruang sambutan menggunakan `asset('storage/' . $program->image)`.

### Week 13 — CORS & API Integration (Sprint 11)

- [x] **Task 1 — Configure CORS.** [config/cors.php](./config/cors.php) mengonfigurasi `paths`, `allowed_methods`, `allowed_headers`, dan `allowed_origins` (termasuk `http://localhost:3000`, `http://127.0.0.1:3000`, `http://localhost:5173`, dan `http://localhost:8000`) sehingga frontend lintas origin dapat berkomunikasi dengan REST API Laravel tanpa CORS error.
- [x] **Task 2 — Consume Program API.** Bagian **Katalog & Kelola Program via Fetch API** (`#program-api`) pada [public/sehatin.html](./public/sehatin.html) dan [public/script.js](./public/script.js) menggunakan `fetch()` ke `GET /api/programs` dengan header `Authorization: Bearer <token>`, membaca JSON response, lalu merender kartu program secara dinamis lewat `renderProgramList(data.data)`.
- [x] **Task 3 — Connect CRUD to Frontend.** UI frontend pada [public/sehatin.html](./public/sehatin.html) terhubung penuh ke REST API untuk operasi **Login JWT** (`POST /api/login`), **Create** (`POST /api/programs` dengan JSON atau `FormData`), **Read Detail** (`GET /api/programs/{id}`), **Update** (`PUT /api/programs/{id}`), **Delete** (`DELETE /api/programs/{id}`), dan **Logout** (`POST /api/logout`) beserta penanganan pesan sukses dan error.

#### Cara Uji Lintas Origin (Cross-Origin CORS Demo)

Jalankan backend Laravel di port `8000` dan frontend statis Sehatin di port `3000` pada dua terminal terpisah:

```sh
# Terminal 1 — Backend Laravel API (http://localhost:8000)
php artisan serve --host=localhost --port=8000

# Terminal 2 — Frontend Sehatin (http://localhost:3000)
php -S localhost:3000 -t public
```

Buka `http://localhost:3000/sehatin.html` pada browser, menuju section **Program API**, lalu lakukan login dan operasi CRUD penuh untuk membuktikan integrasi CORS + JWT + REST API.

## Struktur File Utama

```text
Sehatin/
├── index.html                      # Halaman utama versi client-side
├── index.php                       # Entry point aplikasi PHP
├── controller/
│   └── fileController.php          # Controller request dan halaman
├── model/
│   └── sehatin.php                 # Model data Sehatin
├── view/
│   └── sehatin-page.php            # Tampilan rekomendasi menu dinamis
├── data/
│   └── program.json                # Data program dan menu Sehatin
├── assets/                         # Logo dan gambar fitur
├── style.css                       # Styling halaman utama
├── 2.css                           # Styling halaman latihan 2.html
├── script.js                       # Interaksi dan data client-side
├── 1.html                          # Halaman latihan 1
└── 2.html                          # Halaman latihan 2
```

## Cara Menjalankan

Pastikan PHP sudah terpasang, kemudian jalankan perintah berikut dari folder project:

```sh
php -S localhost:8000
```

Buka `http://localhost:8000/index.php` di browser. Live Server biasa tidak memproses file PHP, sehingga halaman PHP harus dijalankan menggunakan PHP built-in server.

Halaman client-side sebelumnya tetap tersedia melalui [index.html](./index.html).
