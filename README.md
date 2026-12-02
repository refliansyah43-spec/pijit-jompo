# Pijit Jompo

Sistem reservasi jasa pijat dengan PHP native, PDO/MySQL, Bootstrap, HTML, CSS, dan JavaScript. Proyek ini tidak memakai framework PHP.

## Struktur folder

```text
apaan/
├── admin/
│   ├── index.php          # Dashboard admin pusat dan admin pengelola
│   ├── login.php          # Halaman masuk admin
│   └── process.php        # Proses aksi admin dengan pembatasan cakupan
├── assets/
│   ├── css/style.css      # Gaya tambahan responsif
│   └── js/app.js          # Konfirmasi tindakan dan form alamat panggilan
├── config/database.php    # Konfigurasi koneksi MySQL/PDO
├── customer/
│   ├── login.php          # Halaman masuk pelanggan
│   └── register.php       # Pendaftaran publik pelanggan
├── includes/
│   ├── bootstrap.php      # Session, helper, CSRF, autentikasi/otorisasi
│   ├── login_form.php     # Form login role-specific yang digunakan bersama
│   ├── header.php         # Navigasi dan pembuka layout
│   └── footer.php         # Penutup layout dan pemuat aset
├── therapist/
│   ├── index.php          # Jadwal dan tugas pribadi terapis
│   ├── login.php          # Halaman masuk terapis
│   └── process.php        # Perubahan status tugas oleh terapis terkait
├── about.php              # Informasi usaha
├── database.sql           # Skema tujuh tabel, kategori layanan dan lima terapis dummy
├── history.php            # Riwayat dan pembatalan reservasi pelanggan
├── index.php              # Beranda
├── login.php              # Pilihan halaman login per role
├── logout.php             # Logout via POST
├── profile.php            # Profil pelanggan
├── register.php           # Pendaftaran pelanggan saja
├── reserve.php            # Form permintaan reservasi
├── services.php           # Daftar layanan dan harga/durasi
├── setup.php              # Membuat admin pusat pertama, tertutup setelah admin ada
└── therapists.php         # Daftar terapis
```

## Instalasi di XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs\apaan`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, pilih **Import**, lalu impor `database.sql`.
4. Periksa `config/database.php`. Default XAMPP lokal memakai host `localhost`, user `root`, dan password kosong. Sesuaikan bila konfigurasi MySQL berbeda.
5. Buka `http://localhost/apaan/setup.php`, lalu buat akun admin pertama (kata sandi minimal 12 karakter). Halaman setup otomatis ditolak setelah admin pertama ada.
6. Masuk melalui `http://localhost/apaan/login.php`. Login pelanggan, terapis, dan admin memiliki halaman terpisah. Pendaftaran publik hanya tersedia untuk pelanggan.
7. Admin pusat masuk dengan username `adminpusat`, lalu dari dashboard:
   - Atur harga dan durasi untuk tiga layanan. Nilai dibiarkan kosong hingga ditentukan pemilik.
   - Ganti nama lima terapis berlabel dummy yang diperlukan, isi email login terapis, serta buat PIN numerik 4 digit untuk terapis dan PIN admin pengelola yang unik.
   - Setiap terapis memiliki satu akun admin pengelola bernama `admin1`, `admin2`, dan seterusnya. Admin pengelola masuk pada halaman admin yang sama, tetapi hanya mengakses jadwal, reservasi, pembayaran, laporan, dan pelanggan terkait terapis yang ditugaskan. Pengelolaan akun, layanan, dan terapis hanya dapat dilakukan admin pusat.
   - Admin pusat bisa menonaktifkan terapis beserta akun terapis dan admin pengelolanya. Terapis nonaktif tanpa histori reservasi dapat dihapus bersama akun pengelolanya.
   - Atur jadwal aktual terapis. Jadwal dapat dibatasi untuk layanan di tempat, panggilan, atau keduanya.
8. Pelanggan dapat registrasi, memilih jadwal, dan mengirim reservasi. Admin menyetujui/menolak permintaan. Terapis memperbarui status pengerjaan. Admin mencatat pembayaran setelah layanan berstatus selesai; transfer hanya ditandai lunas setelah diverifikasi.

## Aturan dan batas data

- Database memiliki tepat tujuh tabel utama: `users`, `layanan`, `terapis`, `jadwal`, `reservasi`, `pembayaran`, dan `aktivitas_admin`.
- Tiga kategori awal sudah dibuat, tetapi harga dan durasi tidak diada-adakan. Form reservasi baru aktif untuk layanan setelah admin melengkapi kedua nilai itu.
- Lima nama terapis awal adalah **data dummy**, bukan identitas/nama usaha sebenarnya. Admin perlu menggantinya sebelum dipakai.
- Tidak ada alamat usaha atau jam operasional fiktif. Jadwal ketersediaan dibuat eksplisit oleh admin.
- Reservasi baru `pending`; permintaan pending menahan slot untuk mencegah pemesanan bentrok. Hanya permintaan pending yang dapat dibatalkan pelanggan.
- Jadwal menyimpan rentang ketersediaan dan jenis layanan. Pelanggan memilih hari, terapis, dan jam mulai per 60 menit; pilihan jam hanya ditampilkan jika durasi layanan masih muat di rentang tersebut.
- Pada database aktif, jadwal satu kali untuk 2–31 Desember 2026 dibuat pukul 10.00–21.00 bagi tiga terapis aktif. Satu terapis mendapat giliran panggilan setiap hari, dua lainnya di tempat; giliran panggilan berputar menurut urutan profil terapis. Jadwal ini tidak berulang otomatis setelah 31 Desember dan tidak ikut dibuat oleh impor database baru.
- Durasi akhir reservasi dihitung dari durasi layanan, dan harus muat dalam slot jadwal terapis. Sistem mengecek tumpang tindih saat pelanggan meminta slot dan admin mengonfirmasi.
- Harga layanan disimpan sebagai snapshot pada reservasi agar perubahan harga berikutnya tidak mengubah nilai transaksi yang sudah dipesan.
- Pembayaran baru dapat dicatat setelah layanan `completed`. Pembayaran transfer berstatus lunas hanya jika admin menandai verifikasi.
- Admin pusat `adminpusat` memiliki akses global dan dibuat satu kali lewat `setup.php`. Admin pengelola dibuat otomatis oleh admin pusat saat membuat/menugaskan terapis; tidak ada pendaftaran admin atau terapis publik.
- Username admin pengelola berurutan (`admin1`, `admin2`, dst.) dan setiap PIN admin pengelola harus tepat 4 angka serta berbeda dari PIN admin pengelola lain. Kebijakan PIN ini tidak berlaku untuk admin pusat. Simpan dan sampaikan PIN dengan aman saat akun dibuat; PIN tidak dapat dilihat kembali. PIN yang pendek lebih mudah ditebak; karena itu login admin pengelola dan terapis dikunci selama 15 menit setelah 5 percobaan gagal.
- Admin pengelola hanya dapat mengakses data terapis yang ditugaskan dan pelanggan yang pernah membuat reservasi dengan terapis tersebut. Server memvalidasi cakupan ini pada setiap aksi, bukan hanya menyembunyikan tab.
- Kolom `users.session_version` mendukung paksa logout semua sesi melalui dashboard admin. Perubahan versi akun juga mengakhiri sesi lama ketika akun dinonaktifkan.
- Tab **Admin & sesi** pada admin pusat menunjukkan pemetaan satu admin pengelola per terapis dan menyediakan aksi logout massal.
- Terapis nonaktif dapat dihapus bila tidak memiliki riwayat reservasi. Histori reservasi dipertahankan; terapis yang pernah dipesan tetap perlu dinonaktifkan, bukan dihapus.

Jika database masih memakai skema versi sebelumnya, buat backup terlebih dahulu. Untuk pengembangan lokal yang datanya masih kosong, cara paling mudah adalah membuat database baru lalu mengimpor `database.sql`. Jika perlu mempertahankan data, migrasikan role, username, dan penugasan admin dengan hati-hati sebelum menjalankan versi aplikasi ini; skema lama tidak otomatis memetakan admin lama ke terapis. Perubahan dasar pada kolom akun adalah:

```sql
ALTER TABLE users MODIFY email VARCHAR(190) NULL;
ALTER TABLE users ADD COLUMN username VARCHAR(60) NULL UNIQUE AFTER email;
ALTER TABLE users MODIFY role ENUM('pelanggan','admin_pusat','admin','terapis') NOT NULL DEFAULT 'pelanggan';
ALTER TABLE terapis ADD COLUMN admin_id INT UNSIGNED NULL UNIQUE AFTER user_id;
ALTER TABLE terapis
  ADD CONSTRAINT fk_terapis_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE jadwal
  ADD COLUMN jenis_layanan ENUM('di_tempat','panggilan','keduanya') NOT NULL DEFAULT 'keduanya' AFTER selesai;
```

Jika database belum memiliki kolom untuk pembatasan percobaan login, tambahkan:

```sql
ALTER TABLE users
  ADD COLUMN failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER session_version,
  ADD COLUMN login_locked_until DATETIME NULL AFTER failed_login_attempts;
```

Jika database lama belum memiliki kolom `session_version`, tambahkan juga:

```sql
ALTER TABLE users
  ADD COLUMN session_version BIGINT UNSIGNED NOT NULL DEFAULT 1 AFTER aktif;
```

Pastikan satu akun admin pusat dibuat lewat `setup.php`, lalu admin pusat menugaskan akun baru ke setiap profil terapis. Hapus/arsipkan akun admin lama yang tidak memiliki penugasan, sesuai kebutuhan migrasi. Setelah migrasi, semua sesi lama perlu masuk kembali.

Untuk penggunaan publik, aktifkan HTTPS, gunakan kata sandi MySQL yang kuat, batasi akses `setup.php` setelah membuat admin (file dapat dihapus), dan tambahkan backup serta kebijakan privasi sesuai kebutuhan usaha.
