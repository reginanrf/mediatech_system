<?php

namespace Database\Seeders\Demo;

use Database\Seeders\Support\SeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CmsContentSeeder extends Seeder
{
    use SeederSupport;

    public function run(): void
    {
        if (!$this->isDemoEnvironment()) return;

        $adminId = $this->userId('anaqi@meditech.co.id');
        $now = now();

        // Ensure storage directory exists
        Storage::disk('public')->makeDirectory('cms');

        // ============================================
        // 1. CMS PAGES
        // ============================================
        $pages = [
            ['slug' => 'home', 'title' => 'Beranda', 'status' => 'Published'],
            ['slug' => 'about-us', 'title' => 'Tentang Perusahaan', 'status' => 'Published'],
            ['slug' => 'visi-misi', 'title' => 'Visi & Misi', 'status' => 'Published'],
            ['slug' => 'produk-layanan', 'title' => 'Produk & Layanan', 'status' => 'Published'],
            ['slug' => 'proyek-terbaru', 'title' => 'Proyek Terbaru', 'status' => 'Published'],
            ['slug' => 'sektor-pelanggan', 'title' => 'Sektor Pelanggan', 'status' => 'Published'],
            ['slug' => 'testimoni', 'title' => 'Testimoni', 'status' => 'Published'],
            ['slug' => 'partner-brand', 'title' => 'Partner & Brand', 'status' => 'Published'],
            ['slug' => 'kontak', 'title' => 'Kontak & Footer', 'status' => 'Published'],
        ];

        foreach ($pages as $page) {
            DB::table('cms_pages')->updateOrInsert(
                ['slug' => $page['slug']],
                ['title' => $page['title'], 'status' => $page['status'], 'updated_by' => $adminId, 'updated_at' => $now, 'deleted_at' => null, 'deleted_by' => null, 'deletion_reason' => null]
            );
        }

        // Section yang sudah dihapus dari company profile ("Cara kerja" dan "Mengapa memilih kami").
        $removedAt = ['deleted_at' => $now, 'deleted_by' => $adminId, 'deletion_reason' => 'Section dihapus dari company profile'];
        DB::table('cms_pages')->where('slug', 'cara-kerja')->update($removedAt + ['status' => 'Draft']);
        foreach (['home' => ['whyTitle', 'why'], 'about-us' => ['founded']] as $slug => $keys) {
            $removedPageId = (int) DB::table('cms_pages')->where('slug', $slug)->value('page_id');
            DB::table('cms_fields')->where('page_id', $removedPageId)->whereIn('field_key', $keys)->update($removedAt);
        }

        // ============================================
        // 2. CMS MEDIA - Save base64 images as files
        // ============================================
        // Gambar demo disalin dari database/seeders/assets/cms ke storage publik.
        // (Versi lama menyimpan base64 yang terpotong sehingga semua gambar rusak.)
        $assetDir = database_path('seeders/assets/cms');
        $mediaData = [
            ['file_name' => 'gedung.jpg', 'alt_text' => 'Gedung Meditech'],
            ['file_name' => 'staff.jpg', 'alt_text' => 'Tim Meditech'],
            ['file_name' => 'p1.jpg', 'alt_text' => 'Jaringan gas medis & nurse call'],
            ['file_name' => 'p2.jpg', 'alt_text' => 'Mekanikal listrik tegangan rendah'],
            ['file_name' => 'p3.jpg', 'alt_text' => 'Jaringan networking CCTV access door'],
            ['file_name' => 'p4.jpg', 'alt_text' => 'Jaringan telekomunikasi'],
            ['file_name' => 'brands.jpg', 'alt_text' => 'Brand mitra hardware'],
        ];

        $mediaIds = [];
        foreach ($mediaData as $media) {
            $source = $assetDir . DIRECTORY_SEPARATOR . $media['file_name'];
            if (!is_file($source)) {
                throw new \RuntimeException("Aset seeder tidak ditemukan: {$source}");
            }

            $binary = file_get_contents($source);
            $info = getimagesizefromstring($binary);
            $filePath = 'cms/' . $media['file_name'];
            Storage::disk('public')->put($filePath, $binary);

            $data = [
                'file_name' => $media['file_name'],
                'file_path' => $filePath,
                'media_type' => 'image/jpeg',
                'alt_text' => $media['alt_text'],
                'file_size_kb' => (int) ceil(strlen($binary) / 1024),
                'width_px' => $info[0] ?? 0,
                'height_px' => $info[1] ?? 0,
                'uploaded_by' => $adminId,
                'uploaded_at' => $now,
                'deleted_at' => null,
                'deleted_by' => null,
                'deletion_reason' => null,
            ];

            $existing = DB::table('cms_media')->where('file_name', $media['file_name'])->first();
            if ($existing) {
                DB::table('cms_media')->where('media_id', $existing->media_id)->update($data);
                $mediaIds[$media['file_name']] = (int) $existing->media_id;
            } else {
                $mediaIds[$media['file_name']] = (int) DB::table('cms_media')->insertGetId($data);
            }
        }

        // ============================================
        // 3. CMS FIELDS (Key-value pairs per page)
        // ============================================
        $pageFields = [
            'home' => [
                'heroImg' => $mediaIds['gedung.jpg'],
                'heroTitle' => 'Mitra instalasi dan perlengkapan teknologi Anda',
                'heroSub' => 'Jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, elektrikal, elektronik, mesin kantor, dan komputer.',
                'ctaLabel' => 'Minta penawaran',
                'ctaLink' => '#kontak',
                'cta2Label' => 'Lihat produk',
                'cta2Link' => '#produk',
                'stats' => json_encode([
                    ['value' => '150+', 'label' => 'Proyek terselesaikan'],
                    ['value' => '60+', 'label' => 'Klien yang percaya'],
                    ['value' => '25+', 'label' => 'Tim teknisi profesional'],
                    ['value' => '15+', 'label' => 'Brand mitra resmi'],
                ]),
                'ctaTitle' => 'Butuh instalasi atau perangkat baru?',
                'ctaSub' => 'Ceritakan kebutuhan Anda, tim kami siap menyiapkan penawaran.',
                'ctaBtnLabel' => 'Hubungi kami',
                'ctaBtnLink' => '#kontak',
                'heroImgAlt' => 'Gedung perkantoran modern',
                'seoTitle' => 'PT Meditech Cipta Inovasi',
                'seoDesc' => 'Jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, elektrikal, elektronik, mesin kantor, dan komputer.',
            ],
            'about-us' => [
                'img' => $mediaIds['staff.jpg'],
                'body' => 'PT Meditech Cipta Inovasi didirikan pada 2 Juni 2025 sebagai perusahaan yang bergerak di bidang jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, elektrikal, elektronik, mesin kantor, komputer, dan lainnya.',
                'body2' => 'Kami berkomitmen memberikan pelayanan terbaik, dengan ketepatan waktu dan kerja sama untuk melayani semua kebutuhan pelanggan.',
                'quote' => 'Great things are never done by one person. They\'re done by a team.',
                'title' => 'Tentang perusahaan',
                'imgAlt' => 'Staf tersenyum sambil memeriksa dokumen',
            ],
            'visi-misi' => [
                'visi' => 'Menjadi perusahaan yang memiliki integritas, mitra terpercaya, profesional, competitive dengan pelayanan purna jual terbaik.',
                'misi' => json_encode([
                    ['text' => 'Menjadi perusahaan yang memiliki integritas, mitra terpercaya, profesional, competitive dengan pelayanan purna jual terbaik.'],
                    ['text' => 'Menjalin kerja sama dengan jaminan purna jual.'],
                    ['text' => 'Memberikan kualitas pekerjaan sesuai standarisasi pekerjaan.'],
                    ['text' => 'Mengedepankan profesionalisme.'],
                    ['text' => 'Menjadikan pelanggan sebagai mitra bisnis, yang harus dijaga hubungan baiknya untuk kelangsungan kerja samanya.'],
                ]),
            ],
            'produk-layanan' => [
                'title' => 'Produk & layanan',
                'intro' => 'Instalasi jasa untuk fasilitas kesehatan dan perkantoran, ditambah perangkat keras dan layanan perawatan.',
                'serviceTag' => 'Instalasi jasa',
                'hwImgAlt' => 'Logo brand perangkat keras',
                'services' => json_encode([
                    ['img' => $mediaIds['p1.jpg'], 'title' => 'Jaringan gas medis & nurse call'],
                    ['img' => $mediaIds['p2.jpg'], 'title' => 'Mekanikal listrik tegangan rendah'],
                    ['img' => $mediaIds['p3.jpg'], 'title' => 'Jaringan networking (CCTV, access door, dll)'],
                    ['img' => $mediaIds['p4.jpg'], 'title' => 'Jaringan telekomunikasi'],
                ]),
                'hwTitle' => 'Hardware',
                'hwImg' => $mediaIds['brands.jpg'],
                'hardware' => json_encode([
                    ['title' => 'Paket hardware', 'desc' => 'PC, laptop, notebook, dan server (HP, Dell, Lenovo, Asus, Epson, Acer, MSI, dll).'],
                    ['title' => 'CCTV', 'desc' => 'Hikvision, Dahua, Uniview, dll.'],
                    ['title' => 'Printer', 'desc' => 'HP, Epson, Canon, dll.'],
                    ['title' => 'Projector', 'desc' => 'InFocus, Epson, NEC, dll.'],
                ]),
                'mtTitle' => 'Maintenance',
                'mtDesc' => 'Layanan perawatan berkala agar perangkat dan instalasi tetap berfungsi optimal.',
            ],
            'proyek-terbaru' => [
                'title' => 'Proyek terbaru',
                'intro' => 'Beberapa pekerjaan yang telah kami selesaikan.',
                'items' => json_encode([
                    ['tag' => 'Gas medis & nurse call', 'title' => 'Instalasi ruang rawat inap', 'meta' => 'RS Contoh Sehat · Tangerang · 2025'],
                    ['tag' => 'Networking', 'title' => 'Sistem CCTV dan access door', 'meta' => 'Gedung Perkantoran Contoh · Jakarta · 2025'],
                    ['tag' => 'Hardware', 'title' => 'Pengadaan laptop dan server', 'meta' => 'Universitas Contoh · Banten · 2026'],
                ]),
            ],
            'sektor-pelanggan' => [
                'title' => 'Dipercaya berbagai sektor',
                'intro' => 'Kami membangun kemitraan yang erat dengan pelanggan dalam mencapai tujuan mereka, terutama di bidang teknologi.',
                'sectors' => json_encode([
                    ['name' => 'Perbankan', 'icon' => 'bank'],
                    ['name' => 'Perusahaan oli & gas', 'icon' => 'oilgas'],
                    ['name' => 'Manufaktur', 'icon' => 'factory'],
                    ['name' => 'Perusahaan distribusi', 'icon' => 'logistics'],
                    ['name' => 'Rumah sakit', 'icon' => 'hospital'],
                    ['name' => 'Retail', 'icon' => 'retail'],
                    ['name' => 'Pendidikan', 'icon' => 'education'],
                ]),
            ],
            'testimoni' => [
                'title' => 'Kata pelanggan kami',
                'items' => json_encode([
                    ['name' => 'Dzaky Julian', 'role' => 'Manajer Fasilitas, RS Contoh Sehat', 'quote' => 'Instalasi selesai tepat waktu dan timnya responsif saat ada kendala.'],
                    ['name' => 'Rina Wulandari', 'role' => 'Kepala IT, PT Contoh Distribusi', 'quote' => 'Pengadaan perangkat sesuai spesifikasi dan layanan purna jualnya jelas.'],
                    ['name' => 'Andi Pratama', 'role' => 'General Affair, Gedung Contoh', 'quote' => 'Pemasangan CCTV rapi dan dokumentasinya lengkap.'],
                ]),
            ],
            'partner-brand' => [
                'title' => 'Brand yang bekerja sama dengan kami',
                'intro' => 'Kami memasok perangkat dari brand ternama dan mitra resmi.',
            ],
            'kontak' => [
                'title' => 'Hubungi kami',
                'intro' => 'Kirim pesan atau datang langsung ke kantor kami.',
                'companyName' => 'PT Meditech Cipta Inovasi',
                'siteName' => 'MediTech',
                'headerLogoAlt' => 'Logo Meditech',
                'copyright' => '© 2026 PT Meditech Cipta Inovasi',
                'address' => 'Jl. Neo Paloma II Blok S10 No 26 Cluster Garden Ville, Desa Ciakar, Kec. Panongan, Kab. Tangerang, Banten.',
                'phone' => '021 - 8908 - 8898',
                'email' => 'info@meditech.co.id',
                'hours' => 'Senin–Jumat, 08.00–17.00 WIB',
                'tagline' => 'Motivation Creative Innovation With Technology',
            ],
        ];

        foreach ($pageFields as $slug => $fields) {
            $pageId = (int) DB::table('cms_pages')->where('slug', $slug)->value('page_id');
            foreach ($fields as $key => $value) {
                $isMedia = is_int($value) && $key !== 'display_order';
                $data = [
                    'page_id' => $pageId,
                    'field_key' => $key,
                    'field_value' => $isMedia ? '' : $value,
                    'media_id' => $isMedia ? $value : null,
                    'media_aspect_ratio' => $isMedia ? '16:9' : '16:9',
                    'media_fit_mode' => $isMedia ? 'cover' : 'cover',
                    'deleted_at' => null,
                    'deleted_by' => null,
                    'deletion_reason' => null,
                ];
                DB::table('cms_fields')->updateOrInsert(
                    ['page_id' => $pageId, 'field_key' => $key],
                    $data
                );
            }
        }

        // ============================================
        // 4. CMS ITEMS (List items for services, hardware, etc.)
        // ============================================
        $serviceItems = [
            ['page' => 'produk-layanan', 'section' => 'services', 'title' => 'Jaringan gas medis & nurse call', 'subtitle' => 'Instalasi jasa', 'description' => '', 'order' => 1, 'media' => $mediaIds['p1.jpg']],
            ['page' => 'produk-layanan', 'section' => 'services', 'title' => 'Mekanikal listrik tegangan rendah', 'subtitle' => 'Instalasi jasa', 'description' => '', 'order' => 2, 'media' => $mediaIds['p2.jpg']],
            ['page' => 'produk-layanan', 'section' => 'services', 'title' => 'Jaringan networking (CCTV, access door, dll)', 'subtitle' => 'Instalasi jasa', 'description' => '', 'order' => 3, 'media' => $mediaIds['p3.jpg']],
            ['page' => 'produk-layanan', 'section' => 'services', 'title' => 'Jaringan telekomunikasi', 'subtitle' => 'Instalasi jasa', 'description' => '', 'order' => 4, 'media' => $mediaIds['p4.jpg']],
        ];

        $hardwareItems = [
            ['page' => 'produk-layanan', 'section' => 'hardware', 'title' => 'Paket hardware', 'subtitle' => '', 'description' => 'PC, laptop, notebook, dan server (HP, Dell, Lenovo, Asus, Epson, Acer, MSI, dll).', 'order' => 1, 'media' => null],
            ['page' => 'produk-layanan', 'section' => 'hardware', 'title' => 'CCTV', 'subtitle' => '', 'description' => 'Hikvision, Dahua, Uniview, dll.', 'order' => 2, 'media' => null],
            ['page' => 'produk-layanan', 'section' => 'hardware', 'title' => 'Printer', 'subtitle' => '', 'description' => 'HP, Epson, Canon, dll.', 'order' => 3, 'media' => null],
            ['page' => 'produk-layanan', 'section' => 'hardware', 'title' => 'Projector', 'subtitle' => '', 'description' => 'InFocus, Epson, NEC, dll.', 'order' => 4, 'media' => null],
        ];

        $projectItems = [
            ['page' => 'proyek-terbaru', 'section' => 'items', 'title' => 'Instalasi ruang rawat inap', 'subtitle' => 'Gas medis & nurse call', 'description' => '', 'meta' => 'RS Contoh Sehat · Tangerang · 2025', 'order' => 1, 'media' => null],
            ['page' => 'proyek-terbaru', 'section' => 'items', 'title' => 'Sistem CCTV dan access door', 'subtitle' => 'Networking', 'description' => '', 'meta' => 'Gedung Perkantoran Contoh · Jakarta · 2025', 'order' => 2, 'media' => null],
            ['page' => 'proyek-terbaru', 'section' => 'items', 'title' => 'Pengadaan laptop dan server', 'subtitle' => 'Hardware', 'description' => '', 'meta' => 'Universitas Contoh · Banten · 2026', 'order' => 3, 'media' => null],
        ];

        $sectorItems = [
            ['page' => 'sektor-pelanggan', 'section' => 'sectors', 'title' => 'Perbankan', 'subtitle' => '', 'description' => '', 'meta' => 'bank', 'order' => 1],
            ['page' => 'sektor-pelanggan', 'section' => 'sectors', 'title' => 'Perusahaan oli & gas', 'subtitle' => '', 'description' => '', 'meta' => 'oilgas', 'order' => 2],
            ['page' => 'sektor-pelanggan', 'section' => 'sectors', 'title' => 'Manufaktur', 'subtitle' => '', 'description' => '', 'meta' => 'factory', 'order' => 3],
            ['page' => 'sektor-pelanggan', 'section' => 'sectors', 'title' => 'Perusahaan distribusi', 'subtitle' => '', 'description' => '', 'meta' => 'logistics', 'order' => 4],
            ['page' => 'sektor-pelanggan', 'section' => 'sectors', 'title' => 'Rumah sakit', 'subtitle' => '', 'description' => '', 'meta' => 'hospital', 'order' => 5],
            ['page' => 'sektor-pelanggan', 'section' => 'sectors', 'title' => 'Retail', 'subtitle' => '', 'description' => '', 'meta' => 'retail', 'order' => 6],
            ['page' => 'sektor-pelanggan', 'section' => 'sectors', 'title' => 'Pendidikan', 'subtitle' => '', 'description' => '', 'meta' => 'education', 'order' => 7],
        ];

        $testimoniItems = [
            ['page' => 'testimoni', 'section' => 'items', 'title' => 'Dzaky Julian', 'subtitle' => 'Manajer Fasilitas, RS Contoh Sehat', 'description' => json_encode(['name' => 'Dzaky Julian', 'role' => 'Manajer Fasilitas, RS Contoh Sehat', 'rating' => '5', 'quote' => 'Instalasi selesai tepat waktu dan timnya responsif saat ada kendala.'], JSON_UNESCAPED_UNICODE), 'order' => 1],
            ['page' => 'testimoni', 'section' => 'items', 'title' => 'Rina Wulandari', 'subtitle' => 'Kepala IT, PT Contoh Distribusi', 'description' => json_encode(['name' => 'Rina Wulandari', 'role' => 'Kepala IT, PT Contoh Distribusi', 'rating' => '5', 'quote' => 'Pengadaan perangkat sesuai spesifikasi dan layanan purna jualnya jelas.'], JSON_UNESCAPED_UNICODE), 'order' => 2],
            ['page' => 'testimoni', 'section' => 'items', 'title' => 'Andi Pratama', 'subtitle' => 'General Affair, Gedung Contoh', 'description' => json_encode(['name' => 'Andi Pratama', 'role' => 'General Affair, Gedung Contoh', 'rating' => '5', 'quote' => 'Pemasangan CCTV rapi dan dokumentasinya lengkap.'], JSON_UNESCAPED_UNICODE), 'order' => 3],
        ];

        $allItems = array_merge($serviceItems, $hardwareItems, $projectItems, $sectorItems, $testimoniItems);

        foreach ($allItems as $item) {
            $pageId = (int) DB::table('cms_pages')->where('slug', $item['page'])->value('page_id');
            $mediaId = $item['media'] ?? null;
            $subtitle = $item['subtitle'] ?? '';
            $meta = $item['meta'] ?? '';
            $description = $item['description'] ?? '';
            $itemValue = $item['item_value'] ?? '';

            DB::table('cms_items')->updateOrInsert(
                ['page_id' => $pageId, 'section_key' => $item['section'], 'title' => $item['title']],
                [
                    'media_id' => $mediaId,
                    'subtitle' => $subtitle,
                    'item_value' => $itemValue,
                    'meta' => $meta,
                    'description' => $description,
                    'sort_order' => $item['order'],
                    'is_active' => true,
                    'media_aspect_ratio' => $mediaId ? '4:3' : '16:9',
                    'media_fit_mode' => $mediaId ? 'cover' : 'cover',
                    'deleted_at' => null,
                    'deleted_by' => null,
                    'deletion_reason' => null,
                ]
            );
        }

        // ============================================
        // 5. CMS PARTNERS
        // ============================================
        $partners = [
            ['name' => 'Acer', 'color' => '#0f7a3c', 'category' => 'Hardware'],
            ['name' => 'Dell', 'color' => '#0b5cab', 'category' => 'Hardware'],
            ['name' => 'HP', 'color' => '#0096d6', 'category' => 'Printer'],
            ['name' => 'Lenovo', 'color' => '#c8102e', 'category' => 'Hardware'],
            ['name' => 'InFocus', 'color' => '#1d3a8a', 'category' => 'Projector'],
            ['name' => 'Canon', 'color' => '#b71c1c', 'category' => 'Printer'],
            ['name' => 'NEC', 'color' => '#2b3a8f', 'category' => 'Projector'],
            ['name' => 'Epson', 'color' => '#003f87', 'category' => 'Printer'],
        ];

        foreach ($partners as $index => $partner) {
            // Logo disimpan sebagai berkas SVG (kolom file_path hanya 500 karakter,
            // sehingga data-URI tidak muat).
            $slug = Str::slug($partner['name']);
            $logoPath = 'cms/partners/' . $slug . '-logo.svg';
            Storage::disk('public')->put($logoPath,
                '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="60" viewBox="0 0 200 60">' .
                '<rect width="200" height="60" rx="8" fill="' . $partner['color'] . '"/>' .
                '<text x="100" y="38" font-family="Arial, sans-serif" font-size="24" font-weight="bold" fill="white" text-anchor="middle">' . e($partner['name']) . '</text>' .
                '</svg>'
            );

            $logoData = [
                'file_name' => $slug . '-logo.svg',
                'file_path' => $logoPath,
                'media_type' => 'image/svg+xml',
                'alt_text' => 'Logo ' . $partner['name'],
                'file_size_kb' => 1,
                'width_px' => 200,
                'height_px' => 60,
                'uploaded_by' => $adminId,
                'uploaded_at' => $now,
                'deleted_at' => null,
                'deleted_by' => null,
                'deletion_reason' => null,
            ];
            $existing = DB::table('cms_media')->where('file_path', $logoPath)->first();
            if ($existing) {
                DB::table('cms_media')->where('media_id', $existing->media_id)->update($logoData);
                $mediaId = (int) $existing->media_id;
            } else {
                $mediaId = (int) DB::table('cms_media')->insertGetId($logoData);
            }

            DB::table('cms_partners')->updateOrInsert(
                ['partner_name' => $partner['name']],
                [
                    'media_id' => $mediaId,
                    'category_id' => null,
                    'website_url' => 'https://' . strtolower($partner['name']) . '.com',
                    'display_order' => $index + 1,
                    'is_active' => true,
                    'deleted_at' => null,
                    'deleted_by' => null,
                    'deletion_reason' => null,
                ]
            );
        }

        $this->command?->info('CMS Content seeded successfully with full company profile data!');
    }
}