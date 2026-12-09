<!--
TEMPLATE README TUGAS BESAR PRAKTIKUM PBO A

Cara pakai:
1. Salin file ini ke folder utama project, lalu ganti namanya menjadi README.md.
2. Ganti semua teks dalam [kurung siku] dengan isi project kalian.
3. Teks di dalam tanda komentar seperti ini adalah petunjuk. Tidak tampil di GitHub, boleh dihapus.
4. Delapan bagian utama (Judul, Penjelasan Project, Instalasi, Alur Penggunaan, Endpoint,
   ERD, Class Diagram, Tim Pengembang) WAJIB ada dan urutannya jangan diubah.
-->

# Sistem Penjualan Toko Buku

<!-- Contoh: REST API Sistem Informasi Penjualan Warung Kepin -->

> **Sistem Penjualan Toko Buku** adalah REST API yang dibangun dengan framework Laravel [13.45.0] dan PHP 8.4 untuk Tugas Besar Praktikum Pemrograman Berorientasi Objek kelas A. API ini berfungsi untuk mengelola data buku, pelanggan, dan transaksi penjualan, mulai dari menambahkan, melihat, mengubah, hingga menghapus data. Semua respons berupa JSON, tanpa tampilan web.

---

## Penjelasan Project

**Aplikasi apa:** Sistem backend untuk operasional toko buku. Data yang dikelola meliputi kategori buku, informasi buku (ISBN, judul, penulis, harga, dan stok), data pelanggan, transaksi penjualan, serta detail buku pada setiap transaksi.
**Untuk siapa:** Admin atau kasir toko buku, serta aplikasi frontend/web/mobile yang membutuhkan backend untuk mengakses data toko buku melalui REST API.

**Fitur utama:**

- Mengelola data kategori, buku, dan pelanggan (melihat, menambah,  mengubah, dan menghapus data).
- Mencari buku berdasarkan judul, penulis, ISBN, atau kategori, serta mencari kategori dan pelanggan.
- Membuat dan melihat transaksi penjualan, menghitung total harga, serta mengurangi stok buku secara otomatis.
- Menghapus transaksi dengan mengembalikan stok buku yang sebelumnya terjual.
- Menampilkan laporan ringkasan penjualan, lima buku terlaris, dan daftar buku dengan stok menipis.
- Menyediakan login dan logout menggunakan token Laravel Sanctum.

**Aturan bisnis yang dijaga:**

<!-- Tulis aturan yang dicek oleh aplikasi. Aturan inilah yang nanti memicu custom exception. -->

1. ISBN buku, nama kategori, dan email pelanggan harus unik.
2. Harga dan stok buku tidak boleh bernilai negatif. Jumlah buku pada transaksi minimal satu.
3. Transaksi hanya dapat dibuat apabila stok setiap buku mencukupi. Jika berhasil, stok akan berkurang dan total harga dihitung dari harga satuan dikalikan jumlah pembelian.
4. Jika satu buku dimasukkan lebih dari sekali dalam daftar item transaksi, jumlahnya digabung sebelum stok diperiksa dan dikurangi.
5. Buku yang sudah tercatat pada detail transaksi tidak dapat dihapus. Kategori yang masih digunakan oleh buku dan pelanggan yang masih memiliki riwayat transaksi juga tidak dapat dihapus.
6. Ketika transaksi dihapus, stok setiap buku pada detail transaksi dikembalikan. Proses pembuatan dan penghapusan transaksi dijalankan dalam database transaction.
7. Status awal transaksi adalah `pending`. Enum menyediakan status `pending`, `completed`, dan `cancelled` beserta method untuk membaca label dan memeriksa status akhir/pembatalan.

### Pemenuhan Syarat Teknis

<!-- Tunjukkan di mana setiap syarat ada di kode. Sebut nama class dan foldernya. -->

| No | Syarat                                       | Wujud di project                                                                |
| -- | -------------------------------------------- | ------------------------------------------------------------------------------- |
| 1  | Minimal 8 class, satu tanggung jawab         | Terdapat class pada lapisan Controller (`BukuController`, `KategoriController`, `PelangganController`, `TransaksiController`, `LaporanController`, `LoginController`), Service (`BukuService`), Repository (`EloquentBukuRepository`, `InMemoryBukuRepository`), dan Model (`Buku`, `Kategori`, `Pelanggan`, `Transaksi`, `DetailTransaksi`, `User`). Folder: `app/Http/Controllers`, `app/Services`, `app/Repositories`, dan `app/Models`. |
| 2  | Inheritance dan composition                  | Inheritance: `BukuException` mewarisi `RuntimeException`, sedangkan `BukuTidakDitemukanException` dan `HargaBukuTidakValidException` mewarisi `BukuException`. Composition/dependency melalui constructor: `BukuController` menggunakan `BukuService`, dan `BukuService` menerima `BukuRepositoryInterface`.          |
| 3  | Interface dengan minimal 2 implementasi      | `BukuRepositoryInterface` diimplementasikan oleh `EloquentBukuRepository` dan `InMemoryBukuRepository`, masing-masing di folder `app/Repositories`.                     |
| 4  | Enum dengan behavior                         | `app/Enums/StatusTransaksi.php` memiliki method `label()`, `isFinal()`, dan `canBeCancelled()`.                                          |
| 5  | Minimal 3 custom exception yang membawa data | `BukuTidakDitemukanException` membawa `bukuId`; `HargaBukuTidakValidException` membawa `harga`; `StokTidakCukupException` membawa `bukuId`, `jumlahDiminta`, dan `stokTersedia`. File berada di `app/Exceptions`.                                 |
| 6  | Repository pattern dan DI lewat constructor  | `BukuService` menerima `BukuRepositoryInterface` melalui constructor. Binding interface ke `EloquentBukuRepository` dilakukan di `app/Providers/AppServiceProvider.php`. Implementasi `InMemoryBukuRepository` digunakan untuk pengujian service.     |
| 7  | Minimal 8 unit test lulus                    | Tersedia 13 method test unit di `tests/Unit` dan 21 method test feature di `tests/Feature` (34 method seluruhnya). Status kelulusan perlu dikonfirmasi dengan menjalankan `php artisan test` pada perangkat pengembang; hasil pengujian belum dapat diverifikasi dari berkas ZIP ini.                             |
| 8  | Class diagram (PlantUML) dan ERD <br>            | ![ERD](<docs/diagram/ERD tubes.jpeg>)<br>  ![CLASS DIAGRAM](<docs/diagram/class diagram.png>)                                    |

---

## Instalasi

### Prasyarat

Sebelum memulai, pastikan perangkat sudah memiliki:

- **PHP** >= 8.4
- **Composer**
- **MySQL** (melalui Laragon atau XAMPP, nyalakan dulu MySQL-nya)
- **Git**
- **Thunder Client** (ekstensi VS Code) atau **Postman** untuk mencoba endpoint

### 1. Clone Repository

```bash
git clone https://github.com/nyqowii/Tugasbesar_Pbo_A_kelompok04_SistemPenjualanTokoBuku.git
cd Tugasbesar_Pbo_A_kelompok04_SistemPenjualanTokoBuku
```

### 2. Install Dependensi

```bash
composer install
```

### 3. Konfigurasi Environment (.env)

Untuk Windows (CMD):

```bash
copy .env.example .env
```

Untuk Mac, Linux, Git Bash, atau PowerShell:

```bash
cp .env.example .env
```

Lalu sesuaikan koneksi database di file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=toko-buku
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Setup Database

Buat tabel sekaligus isi data dummy:

```bash
php artisan migrate --seed
```

Untuk mengosongkan database dan mengisi ulang dari awal:

```bash
php artisan migrate:fresh --seed
```

### 6. Jalankan Server

```bash
php artisan serve
```

API dapat diakses di `http://127.0.0.1:8000/api`.

### 7. Jalankan Unit Test

```bash
php artisan test
```

### 8. Import Collection API

Import file `docs/collection/Sistem_Penjualan_Toko_Buku.postman_collection.json` ke Thunder Client atau Postman, lalu jalankan request secara berurutan.

---

## Alur Penggunaan

<!--
Tulis urutan memakai API dari awal sampai akhir, sebutkan endpoint di setiap langkah.
Contoh dari project warung:
1. Login lewat POST /api/login untuk mendapatkan Bearer Token.
2. Kelola data produk lewat /api/produk.
3. Catat transaksi lewat POST /api/transaksi (stok berkurang otomatis).
4. Lihat laporan lewat GET /api/laporan.
-->

1. [Langkah 1, Login Untuk Mendapatkan Token `POST /api/login`.]
2. [Langkah 2, Untuk Menginput Data buku `POST /api/buku/create`.]
3. [Langkah 3, Untuk Menginput Data Pelanggan `POST /api/pelanggan/create`.]
4. [Langkah 4, Untuk Menginput Data Transaksi Dan Detail Transaksi `POST /api/transaksi/create`.]

---

## Endpoint

Semua request memakai header `Accept: application/json`.

<!-- Jika memakai login, tambahkan: Endpoint yang dilindungi memakai header Authorization: Bearer <token>. -->

<!--
Aturan pengisian tabel:
- URL ditulis lengkap dengan host dan port, contoh http://localhost:8000/api/produk.
- Kolom Hasil berisi JSON ASLI hasil copy-paste dari Thunder Client atau Postman. Jangan dikarang atau disingkat dengan "...".
- Jika hasilnya berupa daftar yang panjang, cukup tampilkan SATU item.
- Untuk POST, PUT, dan PATCH, tulis body request di kolom Deskripsi.
- Tulis kode status HTTP di awal kolom Hasil, misal 200, 201, 404, 422.
-->

| Method | URL                                           | Deskripsi                                                           | Hasil                                                      |
| ------ | --------------------------------------------- | ------------------------------------------------------------------- | ---------------------------------------------------------- |
| GET    | `http://localhost:8000/api/buku/get`      | Menampilkan semua [Buku]                                        | **200**`[ { "id_buku": 2,"isbn": "9786020000001","judul": "Laskar Pelangi","penulis": "Andrea Hirata","id_kategori": 2,"harga": 85000,"stok": 19,"created_at": "2026-12-08T09:54:01.000000Z","updated_at": "2026-12-08T10:25:26.000000Z","kategori": {"id_kategori": 2,"nama_kategori": "Non-Fiksi","created_at": "2026-12-07T07:55:26.000000Z","updated_at": "2026-12-07T07:55:26.000000Z"} ]`"   |
| GET    | `http://localhost:8000/api/pelanggan/get/2` | Menampilkan satu [Pelanggan] berdasarkan ID [2]                        |  **200**`[ { "id_pelanggan": 2,"nama_pelanggan": "Fiqih","email": "budi@example.com","no_hp": "081234567890","alamat": "Depok","created_at": "2026-12-08T09:56:50.000000Z","updated_at": "2026-12-08T09:56:50.000000Z"}]`"  |
| POST   | `http://localhost:8000/api/pelanggan/create`      | Menambahkan [Pelanggan] baruBody: `[{"nama_pelanggan": "Budi Santoso","email": "budisantoso@example.com","no_hp": "081234567890","alamat": "Bogor"}]` | **201**`[ { "data": {"nama_pelanggan": "Budi Santoso","email": "budisantoso@example.com","no_hp": "081234567890","alamat": "Bogor","updated_at": "2026-12-09T09:31:18.000000Z","created_at": "2026-12-09T09:31:18.000000Z","id_pelanggan": 4 } } ]`                 |
| PUT    | `http://127.0.0.1:8000/api/pelanggan/update/3` | Mengubah data [Pelanggan]Body: `[{ "no_hp": "081213327375" }]`    | **200**`[{"data": { "id_pelanggan": 3,"nama_pelanggan": "Qowiyul Amin","email": "qowi@gmail.com","no_hp": "081213327375","alamat": "Jakarta","created_at": "2026-12-08T12:45:20.000000Z","updated_at": "2026-12-09T09:40:26.000000Z" } } ]`                 |
| DELETE | `http://localhost:8000/api/pelanggan/delete/4` | Menghapus [Pelanggan] berdasarkan ID [4]                                | **200**`[{ "message": "Pelanggan berhasil dihapus"} ]`                 |

### Contoh Respons Error

<!-- Tampilkan minimal satu contoh untuk setiap custom exception. -->

| Kondisi                                | Method dan URL                                                   | Hasil                                         |
| -------------------------------------- | ---------------------------------------------------------------- | --------------------------------------------- |
| [id_pelanggan tidak ditemukan]         | GET `http://localhost:8000/api/pelanggan/get/4` | **404**`"message": "No query results for model [App\\Models\\Pelanggan] 4",`    |
| [email sudah dipakai]               | POST `http://localhost:8000/api/pelanggan/create`                    | **422**`"{ "message": "The email has already been taken.","errors": { "email": [ "The email has already been taken."] } }`   |
| [id_buku tidak ditemukan] | POST `http://127.0.0.1:8000/api/transaksi/create`                                                 | **422**`{ "message": "The selected items.0.id_buku is invalid. (and 1 more error)", "errors": { "items.0.id_buku": [ "The selected items.0.id_buku is invalid."], "items.1.id_buku": [ "The selected items.1.id_buku is invalid." ] } }`" |
|  [id_pelanggan = 2 Tidak Bisa Dihapus] | DELETE `http://127.0.0.1:8000/api/pelanggan/delete/2` | **422**`{ "message": "Pelanggan punya riwayat transaksi, tidak bisa dihapus" }`   |

---

## ERD

<!-- Nama file gambar harus sama persis dengan file di folder docs/diagram, termasuk huruf besar-kecilnya. -->

![ERD](<docs/diagram/ERD tubes.jpeg>)
---

## Class Diagram

![CLASS DIAGRAM](<docs/diagram/class diagram.png>)

---

## Tim Pengembang

| Nama             | NPM   | Kontribusi               |
| ---------------- | ----- | ------------------------ |
| Haikal Putra Pratama | 4525210106 | Bagian Membuat Laravel Sistem Toko Buku, Pembuatan ERD|
| Qowiyul Amin | 4525210135 | Bagian Laporan, README.md, dan PPT, Pembuatan Class Diagram |