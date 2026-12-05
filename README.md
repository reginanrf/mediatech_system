# Meditech Business System

Aplikasi operasional berbasis Laravel 12, Blade, Tailwind CSS 4, dan MySQL 8. Website perusahaan membaca konten yang dipublikasikan dari CMS. Aplikasi internal menggunakan login dan izin dari role pengguna.

## Menjalankan aplikasi lokal

Siapkan PHP 8.2 atau lebih baru dengan PDO MySQL, Composer, Node.js yang mendukung Vite 7, dan database MySQL kosong. Arahkan document root web server ke direktori `public`.

1. Jalankan `composer install` dan `npm ci`.
2. Salin `.env.example` menjadi `.env`. Isi koneksi `DB_*` untuk database lokal. Atur `DEMO_USER_PASSWORD` bila menggunakan data demonstrasi.
3. Atur `APP_PUBLIC_URL` dan `APP_INTERNAL_URL` ke dua host yang mengarah ke aplikasi. Bawaan proyek menggunakan `meditech.local` dan `app.meditech.local`. Saat mengganti domain, sesuaikan juga `SESSION_DOMAIN` atau kosongkan untuk menggunakan cookie khusus host.
4. Jalankan `php artisan key:generate`, `php artisan migrate --seed`, `php artisan storage:link`, dan `npm run build`.
5. Buka host publik untuk website perusahaan. Buka `/login` pada host internal untuk masuk. Akun Super Admin demonstrasi menggunakan email `mirachel@meditech.co.id`.

Pada instalasi yang sudah berjalan, gunakan `php artisan migrate` dan pertahankan `APP_KEY` yang sudah ada. Migrasi memasang role Purchasing dan izin operasional baru pada instalasi yang sudah memiliki role sistem, sambil mempertahankan pengaturan akses yang sudah ada. Seeder demonstrasi dijalankan oleh `DatabaseSeeder` hanya dalam environment local dan testing.

## Alur operasional

- Quotation menyimpan snapshot harga dan PPN. Persetujuan quotation dan registrasi Customer PO menghubungkan transaksi ke Sales Order.
- Purchasing dapat membuat Supplier PO untuk stok umum atau berdasarkan item Sales Order. Harga jual SO tersedia sebagai pembanding internal.
- Warehouse dapat menerima beberapa item dalam satu dokumen. Barang tanpa serial langsung menambah stok. Barang berserial menunggu registrasi per baris, kemudian dapat dialokasikan ke surat jalan yang menyimpan tanggal penyerahan dan nama penerima.
- Delivery Note mencatat gudang, sumber penerimaan, kuantitas, dan serial yang diserahkan. Laporan profit membedakan biaya pesanan dengan biaya aktual barang yang telah diserahkan.
- Invoice memakai satu mode per SO. Barang keluar ditagihkan sesuai sisa penyerahan. Termin memakai persentase kumulatif sampai 100% berdasarkan snapshot harga dan pajak SO. Invoice historis tanpa rincian alokasi memerlukan rekonsiliasi sebelum tagihan berikutnya.
- Finance menangani invoice, validasi pembayaran, petty cash, dan cash flow. Akses simulasi komisi mengikuti izin pengguna.
- CMS mengelola website publik. Audit Log mencatat perubahan operasional dan Pengaturan Aplikasi menentukan tarif default quotation baru.

## Pengujian

`php artisan test` memakai SQLite dalam memori untuk pengujian lokal dan membutuhkan `pdo_sqlite`. Untuk menguji perilaku produksi, atur variabel environment proses pengujian `DB_CONNECTION=mysql` dan `DB_DATABASE` ke **database khusus pengujian**. PHPUnit membuat ulang skema pada database tersebut.

Empat pengujian konkurensi inventori menggunakan koneksi MySQL terpisah secara bersamaan. Jalankan dengan `DB_DATABASE=mediatech_inventory_test_<nama>`, `INVENTORY_DISPOSABLE_MYSQL=1`, dan filter `InventoryConcurrencyTest`. Pengujian ini membuat ulang database khusus tersebut pada tiap kasus.

Jalankan `vendor/bin/pint --test app bootstrap config database routes tests` untuk memeriksa gaya PHP dan `npm run build` untuk memverifikasi aset produksi.
