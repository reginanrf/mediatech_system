# Modul Meditech

Aplikasi Laravel di `c:\Project\meditech-system`. Domain internal `http://app.meditech.local`. Tes fitur memakai host itu. Rute aplikasi berada di grup middleware `auth` + `active`. Izin dicek `EnsurePermission` (`can`) dan `Gate::before`: pengguna nonaktif ditolak, Super Admin lolos semua ability, selain itu izin dinamis dari tabel `permissions`.

## Peran bawaan

Sales, Purchasing, Manager, Warehouse, Finance, Finance Manager/Director, Admin CMS, Super Admin. Default bagian Master Data ada di `App\Support\MasterDataAccess::ROLE_DEFAULTS`.

Kode bagian: `master_data.customers`, `suppliers`, `products`, `categories`, `warehouses`, `bank_accounts`. Sales: customer, produk, kategori. Purchasing: supplier, produk, kategori. Warehouse: produk, kategori, gudang. Finance: customer, produk, rekening. Finance Manager/Director menambah supplier. Admin CMS tidak punya bagian master data. Gudang tidak melihat customer atau rekening.

Izin `master_data.read`, `create`, `update`, dan `soft_delete` hanya berlaku pada bagian yang dicentang. Role kustom yang hanya punya `master_data.read` tanpa bagian tidak membuka tab apa pun.

## Alur yang tidak boleh dikacaukan

- Quotation Pending Approval diputuskan Manager atau Super Admin. Pembuat tidak menyetujui miliknya sendiri, kecuali Super Admin. Aksi yang ditolak menjelaskan siapa yang boleh.
- Customer PO adalah lampiran pesanan customer. Sales Order lahir dari quotation yang disetujui dan menyimpan nomor, customer, serta harga saat itu.
- Delivery Note untuk Sales Order Open atau Processing yang masih punya sisa unit fisik. Jasa tidak dihitung sebagai pengiriman. Batalkan hanya saat Open dan belum ada proses lanjutan. Alasan wajib.
- Invoice barang keluar atau termin. Pesanan berisi jasa memakai termin. Campuran yang sudah ditagih sebagai barang keluar tidak boleh menagih jasa lagi.
- Status invoice dari sisa dan jatuh tempo: Paid bila sisa 0, Overdue bila sisa ada dan jatuh tempo lewat, Partially Paid bila ada bayar dan belum jatuh tempo, selain itu Outstanding.
- Nomor referensi pembayaran adalah nomor bank atau transfer, bukan nomor invoice. Pengiriman data yang sama tidak membuat Payment atau Cash In kedua. Tolak hanya saat Pending Validation, alasan wajib, dan tidak mengurangi invoice.
- Petty cash yang dihapus tidak dipanggil `PettyCashTransaction::deleted()` secara statis. Pakai `query()->deleted()`. Pulihkan untuk Finance Manager/Director. Hapus permanen Super Admin setelah masa simpan. Rekening yang dihapus tidak muncul di pilihan petty cash.
- Nomor seri tidak boleh keluar dua kali. Stok tidak cukup menolak pengiriman.
- Audit "Lihat detail" membuka dialog, dengan ikon mata.

## Tes

`tests/Feature/Guide/GuidePageTest.php` untuk panduan. Master data di `tests/Unit/MasterDataAccessTest.php` dan `tests/Feature/MasterData/MasterDataTest.php`. `InventoryConcurrencyTest` dilewati kecuali `INVENTORY_DISPOSABLE_MYSQL=1` dan nama basis data diawali `mediatech_inventory_test_`. Empat tes itu bukan kegagalan.
