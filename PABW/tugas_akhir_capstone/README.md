# Website Panduan dan Pemesanan Pendakian Gunung Tampomas

Website informatif dan responsif untuk mengenalkan Gunung Tampomas, memberikan panduan pendakian, menampilkan lokasi basecamp, serta mengelola pemesanan paket pendakian bersama guide.

Gunung Tampomas terletak di Kabupaten Sumedang, Jawa Barat, dengan ketinggian sekitar 1.684 meter di atas permukaan laut. Website ini menggunakan tema alam yang elegan dengan perpaduan warna hijau hutan, hijau lumut, krem, dan warna aksen yang lembut.

## Website

- [Lihat Website](https://alika-wisata.site.je/?i=1)

## Fitur Utama

### Halaman Panduan

- Informasi ringkas tentang Gunung Tampomas.
- Gambaran jalur pendakian dan tahapan perjalanan.
- Peta Google Maps untuk dua titik basecamp.
- Video pendakian melalui YouTube.
- Daftar perlengkapan yang perlu dibawa.
- Etika pendakian dan peringatan keselamatan.
- Informasi kontak dan lokasi basecamp.
- Navigasi responsif, tombol kembali ke atas, dan animasi halus.

### Daftar Paket

Website menyediakan empat paket pendakian:

| Paket | Durasi | Harga |
|---|---|---|
| Open Trip Pendakian Sehari | 1 hari | Rp275.000 per orang |
| Open Trip Camping | 2 hari 1 malam | Rp475.000 per orang |
| Private Pendakian Sehari | 1 hari | Rp1.200.000 per grup, maksimal 4 orang |
| Private Camping | 2 hari 1 malam | Rp1.900.000 per grup, maksimal 4 orang |

Peserta tambahan pada paket private dikenakan biaya sesuai ketentuan yang ditampilkan pada halaman booking.

### Sistem Pemesanan

- Pemilihan paket dan tanggal mulai.
- Pengisian nama pemesan serta nomor WhatsApp.
- Pemilihan tingkat pengalaman mendaki.
- Penambahan dan penghapusan nama peserta secara dinamis.
- Pilihan jumlah porter.
- Catatan khusus untuk guide.
- Perhitungan estimasi biaya secara otomatis.
- Validasi data sebelum pemesanan disimpan.
- Dukungan edit pesanan yang sudah tersimpan.
- Konfirmasi pemesanan melalui nomor WhatsApp basecamp.

### Daftar Pesanan

- Menampilkan pesanan berdasarkan waktu pembuatan terbaru.
- Pencarian pesanan berdasarkan ID, paket, nama pemesan, nomor WhatsApp, atau informasi lainnya.
- Informasi tanggal, peserta, porter, total harga, dan status pesanan.
- Tombol edit untuk memperbarui data pesanan.
- Pop-up konfirmasi sebelum menghapus pesanan.
- Notifikasi keberhasilan setelah penghapusan.
- Tampilan kartu responsif pada layar mobile.

## Teknologi yang Digunakan

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL atau MariaDB
- Bootstrap 5
- Google Fonts
- Google Maps Embed
- YouTube Thumbnail

## Struktur Direktori

```text
alikarizqyautami_2514101034/
├── assets/
│   ├── foto/
│   │   ├── foto1.jpeg
│   │   ├── foto2.jpeg
│   │   ├── foto3.jpeg
│   │   ├── foto4.jpeg
│   │   ├── foto5.jpeg
│   │   ├── foto6.jpeg
│   │   └── foto7.jpeg
│   └── styles.css
├── booking.php
├── index.html
├── koneksi.php
├── pesanan.php
├── wisata.sql
└── README.md
```

## Persyaratan

- Laragon atau server lokal yang mendukung Apache dan PHP.
- PHP 8.0 atau lebih baru.
- MySQL atau MariaDB.
- Ekstensi MySQLi PHP aktif.
- Browser modern yang mendukung HTML, CSS, dan JavaScript.

## Cara Menjalankan

1. Letakkan folder proyek di dalam direktori Laragon, misalnya:

   ```text
   C:\laragon\www\PABW\tugas1\alikarizqyautami_2514101034
   ```

2. Jalankan Apache dan MySQL melalui Laragon.

3. Buka phpMyAdmin melalui Laragon.

4. Impor file `wisata.sql` untuk membuat database `wisata` beserta tabel `pemesanan` dan `peserta_pemesanan`.

5. Pastikan konfigurasi database pada `koneksi.php` sesuai dengan server lokal:

   ```php
   $server = 'localhost';
   $user = 'root';
   $password = '';
   $namaDatabase = 'wisata';
   ```

6. Buka website melalui browser:

   ```text
   http://localhost/PABW/tugas1/alikarizqyautami_2514101034/
   ```

7. Halaman terkait dapat dibuka langsung melalui:

   - Panduan: `index.html`
   - Pemesanan: `booking.php`
   - Daftar pesanan: `pesanan.php`

## Alur Penggunaan

1. Pengguna membuka halaman utama untuk membaca informasi pendakian.
2. Pengguna memilih paket melalui bagian daftar paket.
3. Website membuka `booking.php` dengan paket pilihan yang sudah terisi.
4. Pengguna mengisi data pemesan, peserta, tanggal, dan opsi porter.
5. Sistem menghitung estimasi biaya berdasarkan paket dan jumlah peserta.
6. Data yang valid disimpan ke database.
7. Pengguna dapat melihat pesanan pada halaman `pesanan.php`.
8. Pengguna dapat mengubah atau menghapus pesanan melalui tombol aksi.

## Struktur Database

Database bernama `wisata` menggunakan dua tabel utama.

### Tabel `pemesanan`

Menyimpan:

- Identitas pemesan.
- Paket dan tanggal pendakian.
- Pengalaman mendaki.
- Jumlah peserta dan porter.
- Total harga.
- Catatan.
- Status.
- Waktu pembuatan pesanan.

### Tabel `peserta_pemesanan`

Menyimpan nama seluruh peserta beserta ID pesanan induknya. Tabel ini terhubung dengan tabel `pemesanan` melalui foreign key. Penghapusan pesanan juga akan menghapus data pesertanya secara otomatis.

## Keamanan dan Pembaruan Data

- Data input ditampilkan kembali dengan aman untuk menghindari karakter HTML berbahaya.
- Query database menggunakan prepared statement.
- Validasi disediakan untuk paket, tanggal, nomor WhatsApp, jumlah peserta, jumlah porter, serta panjang teks.
- Penghapusan pesanan memerlukan konfirmasi melalui pop-up.
- Riwayat pembayaran tidak ditangani oleh website karena seluruh konfirmasi dilakukan melalui basecamp.

## Catatan

- Jadwal, ketersediaan guide, dan status buka-tutup jalur perlu dikonfirmasi langsung kepada basecamp.
- Estimasi biaya pada website bukan bukti pembayaran.
- Nomor telepon basecamp hanya dapat digunakan sebagai sarana konfirmasi karena tidak ada proses pembayaran otomatis.
- Peta dan video membutuhkan koneksi internet.

## Pengembang

Website ini dikembangkan sebagai proyek website pendakian Gunung Tampomas.
