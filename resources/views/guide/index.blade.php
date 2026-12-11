@extends('admin.layouts.layout')

@section('title', 'Panduan')
@section('page_title', 'Panduan')
@section('page_breadcrumb', 'Bantuan / Panduan')

@php
    $sections = [
        [
            'title' => 'Mulai dari sini',
            'items' => [
                ['question' => 'Saya baru masuk. Sebaiknya mulai dari mana?', 'steps' => [
                    'Buka Dashboard dulu. Di sana terlihat pekerjaan yang menunggu, misalnya quotation yang belum disetujui atau pembayaran yang belum divalidasi.',
                    'Lihat menu di kiri. Yang tampil hanya bagian yang memang boleh kamu pakai.',
                    'Kalau sebuah menu tidak ada, halamannya tidak rusak. Hak aksesnya belum diberikan.',
                ]],
                ['question' => 'Bagaimana cara keluar dari sistem?', 'steps' => [
                    'Klik nama kamu di kiri bawah.',
                    'Pilih Keluar.',
                    'Konfirmasi saat diminta, supaya sistem tidak tertutup karena tidak sengaja.',
                ]],
                ['question' => 'Kenapa tampilan saya berbeda dengan rekan kerja?', 'steps' => [
                    'Setiap orang melihat menu sesuai role-nya.',
                    'Sales melihat penjualan dan customer. Gudang melihat stok dan penerimaan barang. Keuangan melihat invoice, pembayaran, dan kas.',
                    'Kalau ada menu yang seharusnya ada, minta Super Admin mengecek Manajemen Role.',
                ]],
            ],
        ],
        [
            'title' => 'Alur penjualan',
            'items' => [
                ['question' => 'Bagaimana cara membuat penawaran untuk customer?', 'steps' => [
                    'Buka Quotation, lalu pilih Buat Quotation.',
                    'Isi customer, produk atau jasa, harga, dan syarat pembayaran. Harga boleh diketik dengan pemisah ribuan, misalnya 1.500.000.',
                    'Selama statusnya masih Draft, penawaran boleh diubah.',
                    'Setelah dikirim, statusnya menjadi Pending Approval dan menunggu keputusan.',
                ]],
                ['question' => 'Siapa yang boleh menyetujui atau menolak quotation?', 'steps' => [
                    'Yang bisa memutuskan adalah Manager atau Super Admin.',
                    'Pembuat quotation tidak bisa menyetujui penawarannya sendiri, kecuali akun itu Super Admin.',
                    'Kalau tombol Review tidak bisa dipakai, klik saja. Sistem menjelaskan siapa yang berhak mengambil keputusan.',
                ]],
                ['question' => 'Apa bedanya Customer PO dan Sales Order?', 'steps' => [
                    'Customer PO adalah pesanan resmi dari customer, biasanya berupa lampiran purchase order.',
                    'Sales Order adalah pesanan di dalam sistem. Dari sinilah pengiriman barang dan penagihan dimulai.',
                    'Sales Order muncul dari quotation yang sudah disetujui.',
                    'Nomor, customer, dan harga disimpan apa adanya, jadi perubahan master data di kemudian hari tidak mengubah pesanan lama.',
                ]],
                ['question' => 'Kapan Sales Order bisa dibatalkan?', 'steps' => [
                    'Pesanan yang masih Open bisa dibatalkan selama belum ada proses lanjutan, misalnya barang sudah dikeluarkan.',
                    'Isi alasan pembatalan. Kolom ini wajib.',
                    'Pesanan yang sudah Completed atau Cancelled tidak bisa dibatalkan lagi.',
                    'Kalau batas waktunya sudah lewat, hanya yang punya izin khusus yang bisa membatalkan.',
                ]],
                ['question' => 'Apa fungsi Delivery Note?', 'steps' => [
                    'Delivery Note adalah surat jalan untuk barang yang benar-benar keluar dari gudang.',
                    'Jasa tidak dikirim lewat Delivery Note.',
                    'Tautan ini muncul saat Sales Order masih Open atau Processing dan masih ada sisa barang.',
                    'Angka di kolom pengiriman, misalnya 5 / 17 unit, menunjukkan barang yang sudah dikirim dibanding yang dipesan.',
                ]],
                ['question' => 'Bagaimana invoice dibuat?', 'steps' => [
                    'Buka Invoice, lalu pilih Buat invoice.',
                    'Pilih Sales Order yang akan ditagih.',
                    'Pilih caranya: menagih barang yang sudah keluar, atau menagih berdasarkan termin yang disepakati.',
                    'Kalau pesanan berisi jasa, penagihan memakai termin. Jasa tidak bisa ditagih sebagai barang keluar.',
                    'Kalau pesanan campuran sudah pernah ditagih sebagai barang keluar, penagihan jasa berikutnya ditahan supaya tidak ada tagihan ganda.',
                ]],
                ['question' => 'Apa arti status di invoice?', 'steps' => [
                    'Paid berarti sisa tagihan sudah nol.',
                    'Partially Paid berarti sudah ada pembayaran, tetapi belum lunas dan belum lewat jatuh tempo.',
                    'Outstanding berarti belum ada pembayaran dan belum jatuh tempo.',
                    'Overdue berarti masih ada sisa dan tanggal jatuh temponya sudah lewat.',
                ]],
            ],
        ],
        [
            'title' => 'Pembayaran dan kas',
            'items' => [
                ['question' => 'Bagaimana mencatat uang yang masuk dari customer?', 'steps' => [
                    'Buka Payment, lalu pilih Catat pembayaran.',
                    'Pilih invoice yang dibayar, rekening tujuan, tanggal, dan nominal.',
                    'Isi nominal apa adanya, tanpa dibulatkan. Kalau sisa tagihan Rp249,85, yang bisa dicatat juga sampai angka itu.',
                    'Isi nomor referensi dari bank atau bukti transfer, misalnya TRF-20261211-001. Nomor invoice tidak diisi di kolom ini karena sudah dipilih di bagian atas.',
                ]],
                ['question' => 'Apa yang terjadi setelah pembayaran disimpan?', 'steps' => [
                    'Pembayaran baru berstatus Pending Validation.',
                    'Uang belum mengurangi sisa invoice dan belum masuk Cash In.',
                    'Setelah divalidasi, sisa tagihan berkurang dan penerimaan tercatat di Cash Flow.',
                    'Kalau data yang sama dikirim dua kali, sistem tidak membuat pembayaran kedua. Kamu kembali ke pembayaran yang sudah ada.',
                ]],
                ['question' => 'Bagaimana kalau pembayaran salah dan harus ditolak?', 'steps' => [
                    'Buka pembayaran yang masih Pending Validation.',
                    'Pilih tolak, lalu isi alasannya. Alasan wajib diisi.',
                    'Sistem menyimpan siapa yang menolak dan kapan.',
                    'Pembayaran yang ditolak tidak mengurangi invoice dan tidak membuat Cash In. Datanya tetap ada supaya riwayatnya bisa ditelusuri.',
                ]],
                ['question' => 'Apa bedanya Cash Flow dan Petty Cash?', 'steps' => [
                    'Cash Flow mencatat uang masuk dan keluar yang sudah terjadi, termasuk pembayaran customer yang tervalidasi.',
                    'Petty Cash dipakai untuk pemasukan dan pengeluaran operasional yang dicatat manual, misalnya biaya kantor.',
                    'Pengeluaran ditulis dengan tanda minus.',
                    'Total di kartu sudah mengurangi pengeluaran. Tanda minus hanya membantu membacanya.',
                ]],
                ['question' => 'Kenapa kartu ringkasan kadang bertuliskan Semua periode?', 'steps' => [
                    'Kosongkan filter bulan bila ingin melihat semua data yang tampil.',
                    'Angka di kartu lalu menjumlahkan semua periode itu, bukan bulan berjalan.',
                    'Tulisan Bulan ini hanya muncul saat filter memang diisi bulan ini.',
                ]],
                ['question' => 'Bagaimana melihat bukti transaksi petty cash?', 'steps' => [
                    'Buka daftar atau detail transaksi.',
                    'Pilih Lihat bukti bila lampirannya ada.',
                    'File gambar bisa dibuka dan diunduh dari situ.',
                ]],
            ],
        ],
        [
            'title' => 'Gudang dan stok',
            'items' => [
                ['question' => 'Bagaimana barang dari supplier dicatat?', 'steps' => [
                    'Mulai dari Supplier PO yang sudah ada.',
                    'Buka Penerimaan Barang, lalu catat jumlah yang benar-benar datang.',
                    'Daftarkan nomor seri bila produk itu memakainya.',
                    'Stok baru tersedia setelah penerimaan selesai. Barang yang masih draft belum bisa dikirim ke customer.',
                ]],
                ['question' => 'Bagaimana barang dikirim ke customer?', 'steps' => [
                    'Buka Sales Order yang masih berjalan.',
                    'Buat Delivery Note.',
                    'Pilih gudang asal dan, bila perlu, nomor seri yang keluar.',
                    'Simpan. Satu nomor seri tidak bisa dipakai dua kali, dan pengiriman tidak tersimpan bila stok tidak cukup.',
                ]],
                ['question' => 'Di mana saya melihat sisa stok?', 'steps' => [
                    'Buka Inventory.',
                    'Lihat stok per gudang, pergerakan barang, dan pesanan yang masih perlu dikirim.',
                    'Angka yang di bawah batas minimum muncul sebagai stok yang perlu perhatian.',
                ]],
            ],
        ],
        [
            'title' => 'Data perusahaan dan hak akses',
            'items' => [
                ['question' => 'Apa yang disimpan di Master Data?', 'steps' => [
                    'Master Data menyimpan data yang dipakai berulang: customer, supplier, produk, kategori, gudang, dan rekening.',
                    'Setiap bagian punya izin sendiri. Seseorang bisa mengurus customer saja tanpa bisa mengubah rekening.',
                    'Sales biasanya mengurus customer dan katalog. Gudang mengurus produk, kategori, dan gudang. Keuangan mengurus customer, produk, dan rekening.',
                ]],
                ['question' => 'Bagaimana mengubah siapa yang boleh membuka bagian tertentu?', 'steps' => [
                    'Super Admin membuka Manajemen Role.',
                    'Pilih role yang akan diubah.',
                    'Centang bagian Master Data yang boleh dibuka. Izin lihat, tambah, dan ubah hanya berlaku pada bagian yang dicentang.',
                    'Simpan. Perubahan dipakai pada pemeriksaan berikutnya, tanpa memasang ulang pengguna yang sedang masuk.',
                ]],
                ['question' => 'Bagaimana menambah pengguna baru?', 'steps' => [
                    'Buka User Management.',
                    'Pilih Tambah pengguna.',
                    'Isi nama, email, dan role.',
                    'Pengguna yang dinonaktifkan tidak bisa masuk, meskipun kata sandinya benar.',
                ]],
                ['question' => 'Untuk apa Audit Log?', 'steps' => [
                    'Buka Audit Log untuk melihat jejak perubahan penting.',
                    'Setiap baris menunjukkan siapa yang melakukan dan kapan.',
                    'Pilih Lihat detail untuk membaca data sebelum dan sesudahnya.',
                ]],
                ['question' => 'Untuk apa CMS Content?', 'steps' => [
                    'CMS mengatur isi website perusahaan, misalnya halaman, partner, dan pesan yang masuk.',
                    'Bagian ini terpisah dari transaksi penjualan dan keuangan.',
                ]],
            ],
        ],
        [
            'title' => 'Kalau ada yang terasa aneh',
            'items' => [
                ['question' => 'Kenapa sebuah aksi tidak bisa saya jalankan?', 'steps' => [
                    'Klik tulisannya.',
                    'Kalau kamu belum berhak, muncul penjelasan siapa yang bisa melakukannya.',
                    'Aksi biasa berwarna biru. Aksi yang menghapus atau membatalkan berwarna merah.',
                ]],
                ['question' => 'Bagaimana cara menyimpan daftar menjadi Excel atau PDF?', 'steps' => [
                    'Rapikan pencarian dan filter terlebih dahulu. Hasil unduhan mengikuti yang sedang tampil.',
                    'Pilih Ekspor Excel/CSV untuk berkas tabel.',
                    'Pilih Cetak / Simpan PDF bila ingin versi yang siap dicetak.',
                ]],
                ['question' => 'Saya salah menyimpan data. Apakah bisa dihapus permanen?', 'steps' => [
                    'Sebagian data, seperti quotation dan petty cash, masuk ke sampah dulu.',
                    'Data itu bisa dipulihkan selama masih dalam masa simpan.',
                    'Penghapusan permanen hanya untuk data yang sudah melewati masa itu dan tidak lagi terhubung ke transaksi.',
                    'Sales Order, invoice, dan pembayaran yang sudah tercatat tidak dihapus. Statusnya diubah, misalnya dibatalkan atau ditolak, supaya riwayatnya tetap utuh.',
                ]],
            ],
        ],
    ];
@endphp

@section('content')
    <div class="mb-6">
        <p class="mb-2 text-xs font-bold text-primary-600">Bantuan</p>
        <h1 class="ui-page-title">Panduan penggunaan</h1>
        <p class="mt-1.5 max-w-3xl text-sm leading-relaxed text-neutral-500">Pilih pertanyaan yang ingin kamu baca. Jawabannya terbuka di tempat yang sama, langkah demi langkah.</p>
    </div>

    <label class="relative mb-6 block max-w-xl">
        <span class="sr-only">Cari panduan</span>
        <svg class="guide-search-icon" aria-hidden="true"><use href="#i-search"></use></svg>
        <input id="guide-search" class="guide-search-input" type="search" placeholder="Cari panduan, misalnya invoice atau stok" autocomplete="off">
    </label>

    <p id="guide-empty" class="mb-4 hidden rounded-xl border border-neutral-200 bg-white px-4 py-6 text-sm text-neutral-500" role="status">Tidak ada panduan yang cocok. Coba kata yang lebih umum, misalnya pembayaran atau gudang.</p>

    <div class="max-w-3xl space-y-8">
        @foreach ($sections as $section)
            <section data-guide-group>
                <h2 class="mb-3 text-sm font-bold text-neutral-800">{{ $section['title'] }}</h2>
                <div class="space-y-2.5">
                    @foreach ($section['items'] as $item)
                        <details class="guide-item">
                            <summary>
                                <span>{{ $item['question'] }}</span>
                                <span class="guide-chevron" aria-hidden="true"><svg><use href="#i-chev"></use></svg></span>
                            </summary>
                            <div class="guide-body">
                                <ol class="guide-steps">
                                    @foreach ($item['steps'] as $step)
                                        <li><span class="guide-step-no">{{ $loop->iteration }}</span><span>{{ $step }}</span></li>
                                    @endforeach
                                </ol>
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <script>
        (() => {
            const search = document.getElementById('guide-search');
            const empty = document.getElementById('guide-empty');
            const groups = [...document.querySelectorAll('[data-guide-group]')];
            search?.addEventListener('input', () => {
                const query = search.value.trim().toLowerCase();
                groups.forEach((group) => {
                    let shown = 0;
                    group.querySelectorAll('details').forEach((item) => {
                        const match = query === '' || item.textContent.toLowerCase().includes(query);
                        item.hidden = !match;
                        if (match) shown += 1;
                    });
                    group.hidden = shown === 0;
                });
                empty?.classList.toggle('hidden', groups.some((group) => !group.hidden));
            });
        })();
    </script>
@endsection
