# Digital Bookkeeping System Pertashop 3P.45207

Aplikasi pembukuan Pertashop berbasis web native: HTML5, CSS3, JavaScript, PHP Native (PDO), MySQL/MariaDB.
Kelompok 6 – RPL 2C – Proyek 1 (Web Native).

## Cara menjalankan (XAMPP / Laragon)
1. Salin folder `pertashop` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Aktifkan Apache dan MySQL.
3. Impor `database.sql` lewat phpMyAdmin (database `pertas
hop_db` dibuat otomatis).
4. Sesuaikan `config.php` bila user/password MySQL berbeda.
5. Buka `http://localhost/pertashop/`.

## Akun awal (segera ganti password)
| Peran    | Username   | Password     |
|----------|------------|--------------|
| Direktur | `direktur` | `direktur123`|
| Admin    | `admin`    | `admin123`   |

## Hak akses
| Fitur                              | Direktur | Admin |
|------------------------------------|:--------:|:-----:|
| Dashboard harian/mingguan/bulanan  | ✔ | ✔ |
| Input transaksi shift              | ✔ | ✔ |
| Laporan (cetak & CSV)              | ✔ | ✔ |
| Hapus transaksi                    | ✔ | – |
| Data BBM & kuota Tera (CRUD)       | ✔ | – |
| Kelola pengguna                    | ✔ | – |

## Alur perhitungan per shift
- Liter di meteran = meteran akhir − meteran awal
- Liter terjual = liter di meteran − Tera (kuota 10–20 L, diatur per BBM)
- Uang seharusnya = liter terjual × harga per liter
- Selisih = uang tunai masuk − uang seharusnya (selisih ≠ 0 ditandai merah)

Meteran awal terisi otomatis dari meteran akhir shift sebelumnya untuk BBM yang sama.

## Batasan
Meteran dispenser tidak terhubung otomatis (tanpa hardware/IoT); angka meteran diinput manual oleh petugas.

## Struktur
```
config.php  database.sql  login.php  logout.php  index.php (dashboard)
shift.php   bbm.php       users.php  laporan.php
includes/   auth.php  header.php  footer.php
assets/     css/style.css  js/app.js
```

## Keamanan yang diterapkan
Prepared statement PDO, `password_hash`, token CSRF pada semua POST, escape output (`htmlspecialchars`), regenerasi session saat login, pembatasan akses berbasis peran.
