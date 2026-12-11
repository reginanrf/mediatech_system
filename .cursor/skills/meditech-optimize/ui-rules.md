# Aturan tampilan Meditech

Warna dan huruf ada di `resources/css/app.css`. Komponen ada di `resources/css/ui.css`. Kelas di luar `@layer` mengalahkan utilitas Tailwind. Setelah mengubah `resources/css`, jalankan `npm run build` supaya `public/build` ikut berubah. Kelas Tailwind baru di Blade tidak terlihat sebelum build.

## Token

- Primer `#0d21a1` (`primary-500`), teks aksen `primary-600` `#0c1e93`, hover `primary-700` `#091772`.
- Latar aksen lembut `primary-50` `#e7e9f6`.
- Sekunder emas `#eec643`.
- Netral teks `#262626`, sekunder `#737373`, garis `#e5e5e5`.
- Bahaya `#b54740`. Sukses badge memakai `ui-badge-success`.
- Huruf Plus Jakarta Sans. Judul halaman `.ui-page-title`.

## Komponen yang dipakai ulang

- Tombol: `.ui-button`, `.ui-button-primary`, `.ui-button-secondary`.
- Kolom: `.ui-input`, label di `.ui-field`.
- Tabel: `.ui-table`. Aksi di dalam `td` jangan diberi `.ui-button`.
- Dialog: `.ui-dialog` dan backdrop. Popup invoice dan detail audit tetap di tengah.
- Status: `.ui-status` satu baris, tidak terpotong.
- Buat data: tautan utama memakai `.ui-create-action`. Di bawah 768px menjadi FAB lingkaran 3.5rem. SVG langsung di dalam tautan diposisikan absolut di tengah.
- Ikon sprite ada di `resources/views/admin/layouts/layout.blade.php`. Panah daftar adalah `#i-chev` (path mengarah ke bawah).

## Navigasi

- Sidebar `resources/views/components/admin/sidebar-admin.blade.php`.
- Keluar ada di panel akun kiri bawah, dengan konfirmasi. Jangan menambah menu akun kedua di kanan atas.
- Item `access: master-data` memakai `MasterDataAccess::visible()`. `access: anyone` tampil untuk setiap pengguna yang masuk.
- Halaman Panduan: rute `guide.index` di `/panduan`, tanpa izin tambahan.
- Saat item aktif terpotong, nav menggulir item itu ke dalam layar. Jangan menghilangkan skrip itu.

## Uang dan periode

- Input `data-money`: titik ribuan, koma desimal. Jangan membulatkan sisa tagihan.
- Kartu periode: "Bulan ini" hanya saat filter adalah bulan berjalan. Bulan kosong berlabel "Semua periode".
- Pengeluaran petty cash memakai tanda minus U+2212 dan sudah mengurangi total.

## Ekspor

- Excel/CSV dan Cetak / Simpan PDF mengikuti filter yang sedang aktif.
- Ekspor yang memakai `chunkById` hanya mengurutkan kolom id yang sama. Urutan lain menduplikasi atau melewatkan baris.

## Pemeriksaan layar

- Desktop dan lebar di bawah 768px untuk perubahan layout.
- Tombol filter `w-full sm:w-auto`.
- Jumlah di kartu tidak boleh meluber. Kartu memakai container query di `ui.css`.
- Satu pertanyaan panduan yang dibuka tidak membuka yang lain kecuali pengguna membuka lebih dari satu. Pencarian menyembunyikan `details` yang tidak cocok dan grup yang kosong.
