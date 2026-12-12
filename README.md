# Comfy Kos

Aplikasi web untuk membantu pengelolaan rumah kos. Admin dapat mengelola kamar, penghuni, tagihan, pembayaran, dan komplain. Calon penghuni dapat melihat kamar yang tersedia dan mengajukan permohonan secara online.

## Fitur

### Admin
- Dashboard ringkasan kamar, penghuni, tagihan, pembayaran, komplain, dan pengajuan.
- Mengelola kamar dan data penghuni.
- Meninjau, menyetujui, atau menolak pengajuan kamar.
- Membuat dan memantau tagihan bulanan.
- Mengonfirmasi bukti pembayaran.
- Menangani komplain penghuni.
- Melihat laporan hunian dan keuangan.

### Penghuni dan calon penghuni
- Melihat dashboard, informasi kamar, dan tagihan.
- Mengirim bukti pembayaran untuk dikonfirmasi admin.
- Membuat dan memantau komplain.
- Melihat kamar yang tersedia dan mengajukan kamar dengan tanggal masuk.

## Struktur proyek

```text
manajemen-kos/
├── admin/                      # Halaman dan proses untuk admin
│   ├── dashboard.php           # Ringkasan pengelolaan kos
│   ├── kamar/                  # Daftar, tambah, dan edit kamar
│   ├── komplain/               # Daftar dan penanganan komplain
│   ├── laporan/                # Laporan hunian dan keuangan
│   ├── penghuni/               # Daftar dan detail penghuni
│   ├── permohonan/             # Pengajuan kamar dan keputusan admin
│   └── tagihan/                # Tagihan dan konfirmasi pembayaran
├── assets/
│   ├── css/style.css           # Gaya dan tema aplikasi
│   └── js/main.js              # JavaScript antarmuka
├── config/
│   ├── koneksi.php             # Koneksi database
│   └── session.php             # Session, autentikasi, dan CSRF
├── includes/
│   ├── footer.php              # Komponen footer
│   ├── header.php              # Komponen header
│   └── navbar.php              # Navigasi aplikasi
├── penghuni/                   # Dashboard dan fitur penghuni
│   ├── komplain/               # Membuat dan melihat komplain
│   └── tagihan/                # Daftar tagihan penghuni
├── daftar.php                  # Melihat kamar kosong dan ajukan kamar
├── login.php                   # Login admin dan penghuni
├── logout.php                  # Mengakhiri sesi pengguna
└── db_kos (1).sql              # Skema dan data awal database
```

## Teknologi

- PHP 8.2
- MySQL atau MariaDB
- HTML, CSS, dan JavaScript
- Font dan ikon dari Google Fonts serta Font Awesome melalui CDN

## Menjalankan secara lokal

1. Pasang dan jalankan Apache serta MySQL menggunakan XAMPP.
2. Salin atau clone proyek ke folder `htdocs`, misalnya:

   ```text
   C:\xampp\htdocs\manajemen-kos
   ```

3. Buka phpMyAdmin di `http://localhost/phpmyadmin`, lalu buat database bernama `db_kos`.
4. Pilih database tersebut, lalu import file `db_kos (1).sql` dari folder proyek.
5. Periksa konfigurasi koneksi di `config/koneksi.php`. Nilai default menggunakan host `localhost`, user `root`, password kosong, dan database `db_kos`. Sesuaikan jika konfigurasi MySQL lokal berbeda.
6. Buka aplikasi di:

   ```text
   http://localhost/manajemen-kos/login.php
   ```

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@kos.com` | `admin123` |
| Penghuni | `rina@gmail.com` | `123456` |

Akun ini hanya untuk mencoba aplikasi lokal. Ganti atau hapus kredensial demo sebelum menggunakan aplikasi untuk lingkungan nyata.

## Catatan

- Proyek ini ditujukan sebagai aplikasi demo/pembelajaran dan sebaiknya ditinjau serta dikonfigurasi lebih lanjut sebelum digunakan secara publik atau untuk operasional nyata.
- Google Fonts dan Font Awesome dimuat dari CDN, sehingga tampilannya mungkin tidak lengkap saat tidak ada koneksi internet.
