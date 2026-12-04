# Pendataan HUMAS DPRD Kota Bogor

Aplikasi Laravel untuk mengelola perusahaan, media, kuota iklan, advertorial,
status pembayaran, dan laporan HUMAS DPRD Kota Bogor.

## 1. Install kebutuhan aplikasi

Untuk menjalankan aplikasi dengan Docker, siapkan:

| Kebutuhan | Kegunaan |
| --- | --- |
| Git | Mengunduh source code dari GitHub |
| Docker Desktop atau Docker Engine | Menjalankan aplikasi dan database di container |
| Docker Compose | Mengatur service aplikasi dan MySQL melalui `compose.yaml` |
| Browser dan koneksi internet | Mengakses aplikasi dan mengunduh image/dependensi saat build |

### Install Git

1. Unduh Git melalui [halaman instalasi resmi Git](https://git-scm.com/downloads/), lalu pilih sistem operasi yang digunakan.
2. Jalankan installer atau ikuti petunjuk instalasi pada halaman tersebut.
3. Buka ulang Terminal, PowerShell, atau Git Bash, kemudian cek:

```sh
git --version
```

### Install Docker

1. Pilih panduan sesuai sistem operasi:
   - **Windows:** install [Docker Desktop for Windows](https://docs.docker.com/desktop/setup/install/windows-install/) dan ikuti kebutuhan WSL 2 pada panduan resmi. Gunakan Linux containers untuk project ini.
   - **macOS:** install [Docker Desktop for Mac](https://docs.docker.com/desktop/setup/install/mac-install/), pilih installer Apple Silicon atau Intel sesuai perangkat.
   - **Ubuntu/Linux:** ikuti [instalasi Docker Engine untuk Ubuntu](https://docs.docker.com/engine/install/ubuntu/), termasuk paket Docker Compose plugin. Untuk distribusi lain, pilih panduan distribusi yang sesuai di situs Docker.
2. Pada Windows/macOS, buka Docker Desktop dan tunggu sampai engine siap. Pada Linux, pastikan service Docker berjalan dan pengguna terminal memiliki akses ke Docker.
3. Buka terminal baru dan verifikasi:

```sh
docker --version
docker compose version
docker info
```

Lanjutkan jika ketiga perintah berhasil. Jika `docker info` gagal terhubung,
jalankan Docker Desktop atau periksa service Docker terlebih dahulu.

### Dependensi yang otomatis di-install di container

| Komponen | Versi/konfigurasi project |
| --- | --- |
| PHP dan Apache | PHP 8.2, Apache dengan `mod_rewrite` |
| Ekstensi PHP tambahan | `pdo_mysql`, `mbstring`, `zip`, `gd`, `intl` |
| Composer | 2.8; dependensi PHP dipasang dari `composer.lock` |
| Node.js | 22; dependensi frontend dipasang dengan `npm ci` |
| Aset frontend | Dibangun menggunakan `npm run build` |
| MySQL | 8.0 |

Untuk cara Docker ini, PHP, Composer, Node.js, MySQL, XAMPP, dan phpMyAdmin tidak
perlu di-install terpisah di komputer. Semua proses build dijalankan di container.

## 2. Unduh project

Buka terminal di folder tempat menyimpan project, kemudian jalankan:

```sh
git clone https://github.com/Tasya-Adindar03/pendataanHUMASDPRD.git
cd pendataanHUMASDPRD
```

Pastikan folder aktif berisi `artisan`, `Dockerfile`, dan `compose.yaml`.

Jika Docker setup dari [PR #2](https://github.com/Tasya-Adindar03/pendataanHUMASDPRD/pull/2)
belum digabung ke `main`, ambil branch PR tersebut setelah clone:

```sh
git fetch https://github.com/Shofyan/pendataanHUMASDPRD.git feat/docker-sample-data
git switch -c feat/docker-sample-data FETCH_HEAD
```

Perintah `git switch -c` di atas digunakan sekali pada clone baru. Jika branch
tersebut sudah tersedia di lokal, gunakan `git switch feat/docker-sample-data`.

## 3. Build dan jalankan aplikasi

Di folder project, jalankan:

```sh
docker compose up -d --build
```

Build pertama membutuhkan koneksi internet dan dapat memakan waktu beberapa menit.
Docker otomatis:

1. Mengunduh image dan memasang dependensi PHP serta frontend.
2. Menjalankan MySQL dan menunggu health check berhasil.
3. Membuat kunci aplikasi dan kunci Admin, lalu menyimpannya di volume storage.
4. Menjalankan migrasi database, termasuk kolom akun Admin/Staff.
5. Mengisi sample data dan akun demo pada environment `local`.
6. Menjalankan Apache untuk melayani aplikasi.

Tidak perlu menjalankan `php artisan serve`, `npm run dev`, atau membuat database
secara manual untuk cara ini. File `.env` lokal tidak disalin ke image; konfigurasi
database container ditentukan oleh `compose.yaml`.

## 4. Periksa status aplikasi

```sh
docker compose ps
docker compose logs --tail=100 app
docker compose logs --tail=50 db
```

Service `app` harus berstatus berjalan dan `db` berstatus `healthy`. Jika log masih
menampilkan proses migrasi atau seeding, tunggu sampai selesai sebelum login.

Buka **http://127.0.0.1:8001/login** atau **http://localhost:8001/login**.
Gunakan alamat yang sama selama satu sesi login.

## 5. Login menggunakan akun demo

Pilih peran pada form login, lalu isi email dan password yang sesuai:

| Pilihan peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@humas.test` | `Admin12345` |
| Staff | `hana@email.test` | `12345678` |

Akun dibuat otomatis saat seeding pada environment `local`. Admin dapat mengakses
pengelolaan pengguna. Password akun yang sudah ada tidak diubah saat reseeding.
Kredensial dan debug mode di konfigurasi ini ditujukan untuk pengembangan lokal.

Database baru akan berisi:

- 10 perusahaan fiktif dan 4 media cetak/online.
- 60 planning iklan dan 60 advertorial untuk bulan berjalan serta lima bulan sebelumnya.
- Contoh pembayaran lunas, belum dibayar, dan jatuh tempo.
- Dua akun demo, selama belum ada akun lain yang memakai email tersebut. Seeder tidak mengganti Admin yang sudah ada.

Sample data dimasukkan hanya jika belum tersedia. Menjalankan seed berulang pada
periode yang sama tidak menggandakan data; periode baru dapat menambah data bulanan.

## 6. Menjalankan kembali, rebuild, dan menghentikan aplikasi

Menjalankan kembali setelah komputer atau Docker dinyalakan:

```sh
docker compose up -d
```

Setelah mengubah atau memperbarui source code:

```sh
docker compose up -d --build
```

Source code disalin ke image saat build, sehingga perubahan file lokal baru
berlaku di container setelah rebuild.

Menghentikan service tanpa menghapus database dan file upload:

```sh
docker compose down
```

Data database disimpan dalam volume `db-data`. File upload, sesi, kunci aplikasi,
dan kunci Admin disimpan dalam volume `app-storage`. Pertahankan volume tersebut
agar data dan akses Admin tetap tersedia setelah restart/rebuild.

## 7. Mengisi sample data kembali

Saat aplikasi sudah berjalan:

```sh
docker compose exec app php artisan db:seed --force
```

Perintah ini mempertahankan data sample dan password akun yang sudah ada.

Untuk menonaktifkan seeding otomatis, buat atau edit file `.env` di root project
dan tambahkan baris berikut, kemudian jalankan `docker compose up -d --build`:

```dotenv
SEED_SAMPLE_DATA=false
```

Ini hanya menghentikan penambahan sample data saat startup; data yang sudah ada
tetap tersimpan. Database baru dengan opsi ini tidak memiliki akun demo.

## 8. Mengganti port

Port default adalah `8001`. Jika port sudah digunakan aplikasi lain, buat atau edit
file `.env` di root project dan tambahkan:

```dotenv
APP_PORT=8080
```

Jalankan ulang:

```sh
docker compose up -d
```

Buka **http://127.0.0.1:8080/login**. Jika sudah ada `APP_PORT` di `.env`, ubah
baris yang ada; jangan membuat dua pengaturan dengan nama sama. Pengaturan melalui
file ini dapat dipakai di Terminal, PowerShell, maupun Git Bash.

## 9. Mengatasi masalah umum

### Docker tidak bisa terhubung

Buka Docker Desktop atau periksa service Docker, lalu coba `docker info` kembali.
Pastikan perintah dijalankan dari terminal yang memiliki akses ke engine Docker.

### File compose tidak ditemukan

Pindah ke folder project yang berisi `compose.yaml` sebelum menjalankan
`docker compose`. Ikuti langkah unduh branch PR pada bagian 2 jika file belum ada.

### Port sudah digunakan

Ikuti bagian 8 untuk mengganti port, lalu periksa alamat yang ditampilkan oleh
`docker compose ps`.

### Login menampilkan 419 / Page Expired

1. Buka ulang halaman `/login` pada alamat dan port yang sedang digunakan.
2. Reload halaman sebelum mengirim form; jangan kirim ulang form dari tab lama.
3. Jika masih terjadi, hapus cookie situs tersebut atau coba jendela incognito.
4. Pastikan menjalankan kode terbaru dengan `docker compose up -d --build`.

Kunci aplikasi disimpan di volume agar sesi tetap valid setelah rebuild. Cookie
sesi aplikasi ini menggunakan nama khusus `humas_dprd_session` untuk menghindari
bentrok dengan aplikasi Laravel lain pada host yang sama.

### Email/password salah atau pilihan Admin ditolak

1. Cocokkan huruf besar/kecil password dengan tabel akun demo.
2. Pilih **Admin** untuk `admin@humas.test`, atau **Staff** untuk `hana@email.test`.
3. Pastikan seeding otomatis aktif dan proses startup selesai.
4. Periksa `docker compose logs --tail=100 app` untuk kesalahan migrasi/seeding.
5. Jika password pernah diubah, gunakan password terbaru; reseeding tidak meresetnya.

Kode login membatasi percobaan yang gagal. Jika muncul pesan batas percobaan,
tunggu sesuai waktu yang ditampilkan sebelum mencoba kembali.

### Halaman gagal dimuat atau muncul error 500

Periksa service dan log:

```sh
docker compose ps
docker compose logs --tail=100 app
docker compose logs --tail=100 db
```

Pastikan MySQL `healthy` dan tidak ada error migrasi/seeding. Jalankan kembali
`docker compose up -d --build` setelah memperbaiki masalah yang tercantum di log.
