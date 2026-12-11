---
name: meditech-optimize
description: >-
  Optimizes the Meditech Laravel business system across modules, features, and
  screens for consistent UI, UX, permissions, and natural Indonesian copy. Use
  when changing any Meditech page, Blade view, form, table, dialog, navigation,
  guide, or workflow, and when the user asks to improve tampilan, UI, UX,
  modul, fitur, konsistensi, usability, or production readiness.
---

# Optimasi Meditech

Gunakan skill ini setiap kali menyentuh tampilan atau alur Meditech System. Baca [ui-rules.md](ui-rules.md) sebelum mengubah CSS atau Blade. Baca [modules.md](modules.md) sebelum mengubah izin, status, atau salinan panduan.

## Cara kerja

1. Sebut modul yang terpengaruh dan peran yang memakainya.
2. Samakan dengan pola yang sudah ada. Jangan membuat gaya baru untuk satu halaman.
3. Perbaiki hanya yang diminta, plus regresi visual di permukaan yang memakai komponen yang sama.
4. Tulis teks antarmuka dalam bahasa Indonesia yang alami. Satu kalimat satu tindakan.
5. Verifikasi di browser pada `http://app.meditech.local:8000` bila server lokal menyala. Klik, ketik, dan buka keadaan kosong atau ditolak, jangan hanya memotret.
6. Jalankan tes yang menyentuh perubahan. Grup yang dipakai: `unit`, `integration`, `smoke`, `e2e`, `usability`.
7. Jangan commit atau push kecuali pengguna memintanya. Jangan tulis kata sandi demo.

## Urutan perbaikan tampilan

- Area klik minimal setinggi 44px, dengan keadaan hover, focus-visible, dan disabled.
- Teks cari tidak menempel ke ikon. Beri jarak kiri minimal 16px antara ikon dan placeholder.
- Panel yang membuka di tempat memakai panah `#i-chev`: tertutup mengarah ke bawah, terbuka berputar 180 derajat ke atas.
- Langkah prosedur memakai daftar bernomor. Satu nomor satu tindakan.
- Aksi di sel tabel adalah tautan bergaris bawah. Aksi biasa `#0d21a1`. Aksi hapus atau batal `#b54740`.
- Tombol buat di layar sempit adalah lingkaran plus kanan bawah, ikonnya di tengah.
- Angka uang tetap di dalam kartu. Pemisah ribuan titik, desimal koma.
- Dialog aksi yang ditolak memakai `#action-denied-dialog`, bukan halaman baru.

## Salinan

- Sapa pengguna dengan "kamu".
- Sebut nama menu apa adanya: Quotation, Sales Order, Delivery Note, Invoice, Payment, Cash Flow, Petty Cash, Master Data, Manajemen Role.
- Jelaskan akibatnya, misalnya uang belum mengurangi invoice sebelum divalidasi.
- Jangan mengulang nomor invoice di kolom nomor referensi pembayaran.

## Setelah mengubah halaman bantuan

Pertanyaan tetap `<details>`. Jawaban prosedur memakai `ol.guide-steps` dan nomor lingkaran `.guide-step-no`. Tambah atau ubah tes di `tests/Feature/Guide/GuidePageTest.php` bila kalimat kuncinya berubah.
