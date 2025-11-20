# DISLOG PMI - Setup Guide

## Instalasi Database

1. Import database structure:
   ```bash
   mysql -u root -p < database.sql
   ```

2. Atau melalui phpMyAdmin:
   - Buka phpMyAdmin
   - Buat database baru atau gunakan yang sudah ada
   - Import file `database.sql`

## Konfigurasi Database

Edit file `config.php` dan sesuaikan dengan konfigurasi database Anda:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dislog_pmi');
```

## Struktur File

- `database.sql` - Struktur database MySQL
- `config.php` - Konfigurasi koneksi database
- `api_auth.php` - API untuk autentikasi/login
- `api_stok.php` - API untuk CRUD stok barang
- `api_riwayat.php` - API untuk riwayat penerimaan dan pengiriman
- `api_riwayat_item.php` - API untuk menghapus detail item dari riwayat
- `api.js` - JavaScript functions untuk komunikasi dengan API
- `script.js` - JavaScript utama aplikasi (sudah diupdate untuk menggunakan API)
- `index.html` - Halaman login
- `dashboard.html` - Halaman dashboard

## Default Login

- User ID: `admin`
- Password: `pmi2025`

## Fitur yang Tersedia

1. **Stok Barang**
   - Lihat stok saat ini
   - Input barang (penerimaan)
   - Output barang (pengiriman)
   - Edit stok opname
   - Hapus stok

2. **Riwayat Transaksi**
   - Riwayat penerimaan
   - Riwayat pengiriman
   - Hapus transaksi
   - Export ke Excel

3. **Pengirim Bantuan**
   - Daftar pengirim
   - Detail bantuan per pengirim
   - Edit nama pengirim
   - Hapus pengirim dan detail

4. **Penerima Bantuan**
   - Daftar penerima
   - Detail bantuan per penerima
   - Edit nama penerima
   - Hapus penerima dan detail

## Catatan Penting

- Pastikan server PHP dan MySQL berjalan
- Pastikan extension `mysqli` aktif di PHP
- Semua data sekarang disimpan di database MySQL, bukan localStorage
- Backup database secara berkala

## Troubleshooting

1. **Error koneksi database**: Periksa konfigurasi di `config.php`
2. **Error API**: Periksa log error PHP dan pastikan semua file API ada
3. **Data tidak muncul**: Pastikan database sudah diimport dan ada data

