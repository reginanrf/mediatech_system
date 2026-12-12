<?php

namespace App\Http\Controllers\Admin;

use App\Models\CMS\CmsField;
use App\Models\CMS\CmsItem;
use App\Models\CMS\CmsMedia;
use App\Models\CMS\CmsPage;
use App\Models\CMS\CmsPartner;
use App\Services\Cms\CmsContentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CmsController
{
    /**
     * Skema field per halaman (key = slug di tabel cms_pages).
     *
     * Harus sejalan dengan CMS_FIELDS di resources/views/admin/cms/index.blade.php
     * dan dengan section pada company profile:
     *   text | textarea | select | image  => satu nilai (image disimpan di cms_fields.media_id)
     *   list                              => record individual di cms_items; Draft tetap di cms_page_drafts
     *
     * Halaman "Cara kerja" dan blok "Mengapa memilih kami" sudah dihapus dari website,
     * jadi tidak ada lagi di skema ini.
     */
    private const PAGES = [
        'home' => [
            'title' => 'Beranda',
            'fields' => [
                'seoTitle' => ['type' => 'text'],
                'seoDesc' => ['type' => 'textarea'],
                'heroTitle' => ['type' => 'text', 'req' => 'Judul utama'],
                'heroSub' => ['type' => 'textarea'],
                'ctaLabel' => ['type' => 'text'],
                'ctaLink' => ['type' => 'text'],
                'cta2Label' => ['type' => 'text'],
                'cta2Link' => ['type' => 'text'],
                'heroImg' => ['type' => 'image'],
                'heroImgAlt' => ['type' => 'text'],
                'stats' => ['type' => 'list', 'max' => 4, 'item' => ['value', 'label']],
                'ctaTitle' => ['type' => 'text'],
                'ctaSub' => ['type' => 'textarea'],
                'ctaBtnLabel' => ['type' => 'text'],
                'ctaBtnLink' => ['type' => 'text'],
            ],
        ],
        'about-us' => [
            'title' => 'Tentang perusahaan',
            'fields' => [
                'title' => ['type' => 'text'],
                'body' => ['type' => 'textarea', 'req' => 'Profil perusahaan'],
                'body2' => ['type' => 'textarea'],
                'quote' => ['type' => 'textarea'],
                'img' => ['type' => 'image'],
                'imgAlt' => ['type' => 'text'],
            ],
        ],
        'visi-misi' => [
            'title' => 'Visi & misi',
            'fields' => [
                'visi' => ['type' => 'textarea', 'req' => 'Visi'],
                'misi' => ['type' => 'list', 'item' => ['text']],
            ],
        ],
        'produk-layanan' => [
            'title' => 'Produk & layanan',
            'fields' => [
                'title' => ['type' => 'text'],
                'intro' => ['type' => 'textarea'],
                'serviceTag' => ['type' => 'text'],
                'services' => ['type' => 'list', 'item' => ['img', 'title']],
                'hwTitle' => ['type' => 'text'],
                'hwImg' => ['type' => 'image'],
                'hwImgAlt' => ['type' => 'text'],
                'hardware' => ['type' => 'list', 'item' => ['title', 'desc']],
                'mtTitle' => ['type' => 'text'],
                'mtDesc' => ['type' => 'textarea'],
            ],
        ],
        'proyek-terbaru' => [
            'title' => 'Proyek terbaru',
            'fields' => [
                'title' => ['type' => 'text'],
                'intro' => ['type' => 'textarea'],
                'items' => ['type' => 'list', 'item' => ['tag', 'title', 'meta']],
            ],
        ],
        'sektor-pelanggan' => [
            'title' => 'Sektor pelanggan',
            'fields' => [
                'title' => ['type' => 'text'],
                'intro' => ['type' => 'textarea'],
                'sectors' => ['type' => 'list', 'item' => ['name', 'icon']],
            ],
        ],
        'partner-brand' => [
            'title' => 'Partner & brand',
            'fields' => [
                'title' => ['type' => 'text'],
                'intro' => ['type' => 'textarea'],
            ],
        ],
        'testimoni' => [
            'title' => 'Testimoni',
            'fields' => [
                'title' => ['type' => 'text'],
                'items' => ['type' => 'list', 'item' => ['name', 'role', 'rating', 'quote']],
            ],
        ],
        'kontak' => [
            'title' => 'Kontak & footer',
            'fields' => [
                'title' => ['type' => 'text'],
                'intro' => ['type' => 'textarea'],
                'address' => ['type' => 'textarea', 'req' => 'Alamat kantor'],
                'phone' => ['type' => 'text', 'req' => 'Telepon'],
                'email' => ['type' => 'text', 'req' => 'Email'],
                'hours' => ['type' => 'text'],
                'companyName' => ['type' => 'text'],
                'tagline' => ['type' => 'text'],
                'copyright' => ['type' => 'text'],
                'siteName' => ['type' => 'text'],
                'headerLogo' => ['type' => 'image'],
                'headerLogoAlt' => ['type' => 'text'],
            ],
        ],
    ];

    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

    /**
     * Key item yang berupa pilihan dengan nilai bawaan (select). Nilai bawaan ini
     * tidak boleh membuat baris kosong dianggap "terisi" dan tersimpan sebagai item.
     */
    private const DEFAULT_ONLY_KEYS = ['rating', 'icon'];

    public function index()
    {
        $pages = CmsPage::whereNull('deleted_at')->orderBy('page_id')->get();

        // Migrasi aman satu kali: list lama dari JSON dipindahkan ke cms_items.
        // Draft tidak disentuh dan data JSON baru dikosongkan setelah migrasi berhasil.
        $this->migrateLegacyListItems($pages);

        $pageData = $this->getPageData();

        $unreadMessages = Schema::hasTable('contact_messages')
            ? (int) DB::table('contact_messages')->where('is_read', false)->count()
            : 0;

        return view('admin.cms.index', compact('pages', 'pageData', 'unreadMessages'));
    }

    /**
     * Pratinjau Draft: merender website publik yang sama, tetapi konten Draft
     * menimpa konten Published (lihat CmsContentService::allWithDrafts).
     * Hanya untuk pengguna CMS yang berwenang; tidak boleh di-cache atau diindeks.
     */
    public function preview()
    {
        return response()
            ->view('public.home', ['isDraftPreview' => true])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function storePartner(Request $request)
    {
        $validated = $request->validate([
            'partner_name' => 'required|string|max:191',
            'website_url' => 'nullable|string|max:500',
            'logo' => 'required|string',
            'is_active' => 'required|boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $mediaId = $this->resolveMedia($validated['logo'], auth()->id());

                if (! $mediaId) {
                    throw new \InvalidArgumentException('Logo partner wajib diunggah.');
                }

                $this->persistPartner([
                    'media_id' => $mediaId,
                    'partner_name' => trim($validated['partner_name']),
                    'website_url' => $this->normalizeWebsite($validated['website_url'] ?? ''),
                    'display_order' => $validated['display_order'] ?? ((int) CmsPartner::whereNull('deleted_at')->max('display_order') + 1),
                    'is_active' => $validated['is_active'],
                ], null);
            });

            return response()->json(['message' => 'Partner berhasil ditambahkan.']);
        } catch (\Throwable $e) {
            Log::error('Gagal menambahkan partner CMS', ['error' => $e->getMessage()]);

            return response()->json(['message' => $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Partner gagal ditambahkan.'], $e instanceof \InvalidArgumentException ? 422 : 500);
        }
    }

    public function updatePartner(Request $request, int $id)
    {
        $validated = $request->validate([
            'partner_name' => 'required|string|max:191',
            'website_url' => 'nullable|string|max:500',
            'logo' => 'required|string',
            'is_active' => 'required|boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        try {
            DB::transaction(function () use ($validated, $id) {
                $partner = CmsPartner::whereNull('deleted_at')->findOrFail($id);
                $oldMediaId = (int) $partner->media_id;
                $mediaId = $this->resolveMedia($validated['logo'], auth()->id());

                if (! $mediaId) {
                    throw new \InvalidArgumentException('Logo partner tidak valid.');
                }

                $this->persistPartner([
                    'media_id' => $mediaId,
                    'partner_name' => trim($validated['partner_name']),
                    'website_url' => $this->normalizeWebsite($validated['website_url'] ?? ''),
                    'display_order' => $validated['display_order'] ?? $partner->display_order,
                    'is_active' => $validated['is_active'],
                ], $partner);

                if ($oldMediaId !== $mediaId) {
                    $this->softDeleteUnusedMedia([$oldMediaId], (int) auth()->id());
                }
            });

            return response()->json(['message' => 'Partner berhasil diperbarui.']);
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui partner CMS', ['partner_id' => $id, 'error' => $e->getMessage()]);

            return response()->json(['message' => $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Partner gagal diperbarui.'], $e instanceof \InvalidArgumentException ? 422 : 500);
        }
    }

    public function destroyPartner(int $id)
    {
        $partner = CmsPartner::whereNull('deleted_at')->findOrFail($id);

        $partner->update([
            'deleted_at' => now(),
            'deleted_by' => auth()->id(),
            'deletion_reason' => 'Dihapus melalui pengelolaan Logo Brand CMS',
        ]);

        return response()->json(['message' => 'Partner berhasil dipindahkan ke Sampah CMS.']);
    }

    /** Pengelolaan partner berada di editor CMS (tab "Partner & brand"). */
    public function partners()
    {
        return redirect()->route('cms.pages.index', ['cms_page' => 'partners']);
    }

    /** Pustaka media berada di editor CMS (tab "Pustaka media"). */
    public function media()
    {
        return redirect()->route('cms.pages.index', ['cms_page' => 'media']);
    }

    public function trash()
    {
        return view('admin.cms.trash');
    }

    /**
     * Memulihkan satu record dari Sampah CMS.
     *
     * Tipe dibatasi ke tabel CMS yang memang memiliki mekanisme soft delete.
     * Record yang sudah aktif tidak dapat dipulihkan ulang.
     */
    public function restoreTrash(string $type, int $id)
    {
        $tables = [
            'cms_items' => 'item_id',
            'cms_partners' => 'partner_id',
            'cms_media' => 'media_id',
        ];

        abort_unless(isset($tables[$type]), 404, 'Jenis data sampah tidak dikenal.');
        abort_unless(Schema::hasTable($type) && Schema::hasColumn($type, 'deleted_at'), 404);

        $idColumn = $tables[$type];

        try {
            $restored = DB::transaction(function () use ($type, $id, $idColumn) {
                $query = DB::table($type)->where($idColumn, $id)->whereNotNull('deleted_at');
                $record = $query->lockForUpdate()->first();

                if (! $record) {
                    return false;
                }

                $updates = ['deleted_at' => null];

                if (Schema::hasColumn($type, 'deleted_by')) {
                    $updates['deleted_by'] = null;
                }
                if (Schema::hasColumn($type, 'deletion_reason')) {
                    $updates['deletion_reason'] = null;
                }

                DB::table($type)->where($idColumn, $id)->update($updates);

                return true;
            });
        } catch (\Throwable $e) {
            Log::error('Gagal memulihkan item Sampah CMS', [
                'table' => $type,
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Item gagal dipulihkan. Silakan periksa relasi data atau hubungi administrator.');
        }

        if (! $restored) {
            return back()->with('error', 'Item tidak ditemukan di Sampah CMS atau sudah dipulihkan.');
        }

        return back()->with('success', 'Item berhasil dipulihkan.');
    }

    /**
     * Menghapus permanen satu record dari Sampah CMS.
     *
     * Hanya item konten, partner, dan media yang dapat dihapus permanen.
     * Media tidak boleh dihapus jika masih direferensikan oleh data CMS lain.
     */
    public function forceDeleteTrash(string $type, int $id)
    {
        $tables = [
            'cms_items' => 'item_id',
            'cms_partners' => 'partner_id',
            'cms_media' => 'media_id',
        ];

        abort_unless(isset($tables[$type]), 404, 'Jenis data sampah tidak dikenal.');
        abort_unless(Schema::hasTable($type) && Schema::hasColumn($type, 'deleted_at'), 404);

        $idColumn = $tables[$type];
        $mediaPath = null;
        $releasedMediaId = null;

        try {
            DB::transaction(function () use ($type, $id, $idColumn, &$mediaPath, &$releasedMediaId) {
                $record = DB::table($type)
                    ->where($idColumn, $id)
                    ->whereNotNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if (! $record) {
                    abort(404, 'Item tidak ditemukan di Sampah CMS.');
                }

                if ($type === 'cms_media') {
                    if ($this->isMediaStillUsed($id)) {
                        abort(409, 'Media masih digunakan oleh konten, Draft, atau item Sampah CMS.');
                    }

                    $mediaPath = $record->file_path ?? null;
                } else {
                    // Item/partner yang dihapus permanen melepas gambarnya.
                    $releasedMediaId = ! empty($record->media_id) ? (int) $record->media_id : null;
                }

                DB::table($type)->where($idColumn, $id)->delete();
            });

            // Gambar yang tidak lagi dipakai siapa pun dipindahkan ke Sampah (dapat dipulihkan).
            if ($releasedMediaId) {
                $this->softDeleteUnusedMedia([$releasedMediaId], (int) auth()->id());
            }

            // File fisik dihapus setelah transaksi database berhasil.
            if (
                $type === 'cms_media'
                && is_string($mediaPath)
                && $mediaPath !== ''
                && ! str_starts_with($mediaPath, 'http://')
                && ! str_starts_with($mediaPath, 'https://')
            ) {
                Storage::disk('public')->delete($mediaPath);
            }
        } catch (HttpExceptionInterface $e) {
            if (in_array($e->getStatusCode(), [404, 409], true)) {
                return back()->with('error', $e->getMessage());
            }

            throw $e;
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus permanen item Sampah CMS', [
                'table' => $type,
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Item gagal dihapus permanen. Periksa relasi data dan konfigurasi database.');
        }

        return back()->with('success', 'Item berhasil dihapus permanen.');
    }

    /**
     * Simpan konten satu halaman. Payload: {content: {...}, status: "Draft"|"Published"}.
     */
    public function update(Request $request, string $slug)
    {
        $definition = self::PAGES[$slug] ?? null;
        if (! $definition) {
            return response()->json(['message' => 'Halaman CMS tidak dikenal.'], 404);
        }

        $content = $request->input('content', []);
        if (! is_array($content)) {
            return response()->json(['message' => 'Format konten tidak valid.'], 422);
        }

        $requestedStatus = $request->input('status', 'Draft');
        if (! in_array($requestedStatus, ['Draft', 'Published'], true)) {
            return response()->json(['message' => 'Status konten tidak valid.'], 422);
        }
        $status = $requestedStatus;

        // Draft memerlukan tabel cms_page_drafts. Migration-nya sudah tersedia
        // di database/migrations; tampilkan pesan eksplisit jika belum dijalankan.
        if ($status === 'Draft' && ! Schema::hasTable('cms_page_drafts')) {
            return response()->json([
                'message' => 'Tabel draft CMS belum tersedia. Jalankan php artisan migrate terlebih dahulu.',
            ], 503);
        }

        if ($status === 'Published') {
            foreach ($definition['fields'] as $key => $rule) {
                if (empty($rule['req'])) {
                    continue;
                }
                $value = $content[$key] ?? null;
                if (! is_string($value) || trim($value) === '') {
                    return response()->json(['message' => 'Lengkapi “'.$rule['req'].'” sebelum publish.'], 422);
                }
            }

            if ($slug === 'kontak') {
                if (CmsContentService::emailLink(trim($content['email'])) === '') {
                    return response()->json(['message' => 'Masukkan alamat email kantor yang valid.'], 422);
                }
                if (CmsContentService::telephoneLink($content['phone']) === '') {
                    return response()->json(['message' => 'Masukkan nomor telepon kantor yang valid, misalnya 021-8908-8898.'], 422);
                }
            }

            if ($slug === 'testimoni' && array_key_exists('items', $content)) {
                if (! is_array($content['items'])) {
                    return response()->json(['message' => 'Format daftar testimoni tidak valid.'], 422);
                }
                foreach ($content['items'] as $row) {
                    if (! is_array($row) || CmsContentService::rating($row['rating'] ?? null) === null) {
                        return response()->json(['message' => 'Pilih rating 1 sampai 5 bintang untuk setiap testimoni.'], 422);
                    }
                }
            }
        }

        try {
            DB::transaction(function () use ($slug, $definition, $content, $status) {
                $userId = auth()->id();

                $page = CmsPage::where('slug', $slug)->whereNull('deleted_at')->first();
                if (! $page) {
                    $page = CmsPage::create([
                        'slug' => $slug,
                        'title' => $definition['title'],
                        'status' => 'Draft',
                    ]);
                }

                // Catat media yang sedang direferensikan halaman sebelum Publish.
                // Pemeriksaan dilakukan setelah seluruh field dan item diperbarui.
                $oldMediaIds = $status === 'Published'
                    ? $this->getPageMediaIds((int) $page->page_id)
                    : [];

                // Media partner yang sedang dipakai sebelum Publish.
                // Setelah sinkronisasi, media yang benar-benar tidak direferensikan dapat masuk Sampah.
                $oldPartnerMediaIds = ($status === 'Published' && $slug === 'partner-brand')
                    ? CmsPartner::whereNull('deleted_at')->whereNotNull('media_id')->pluck('media_id')->map(fn ($id) => (int) $id)->all()
                    : [];

                // SIMPAN DRAFT: hanya ke tabel draft. Konten & status yang sedang tayang
                // di website tidak disentuh sampai tombol Publish diklik.
                if ($status === 'Draft') {
                    DB::table('cms_page_drafts')->updateOrInsert(
                        ['page_id' => $page->page_id],
                        [
                            'content' => json_encode($this->sanitizeDraft($content, $definition, $userId), JSON_UNESCAPED_UNICODE),
                            'updated_by' => $userId,
                            'updated_at' => now(),
                        ]
                    );

                    return;
                }

                // PUBLISH PARTNER: terapkan daftar partner hanya ketika Publish.
                if ($slug === 'partner-brand' && array_key_exists('partners', $content)) {
                    $this->syncPartners(is_array($content['partners']) ? $content['partners'] : [], (int) $userId);
                }

                // PUBLISH: tulis ke cms_fields, lalu hapus draft.
                foreach ($definition['fields'] as $key => $rule) {
                    if (! array_key_exists($key, $content)) {
                        continue;
                    }

                    $value = $content[$key];
                    $field = CmsField::where('page_id', $page->page_id)
                        ->where('field_key', $key)
                        ->whereNull('deleted_at')
                        ->first();

                    if (! $field) {
                        $field = new CmsField([
                            'page_id' => $page->page_id,
                            'field_key' => $key,
                            'field_value' => '',
                            'media_aspect_ratio' => '16:9',
                            'media_fit_mode' => 'cover',
                        ]);
                    }

                    switch ($rule['type']) {
                        case 'image':
                            $mediaId = $this->resolveMedia($value, $userId);
                            if ($mediaId) {
                                $field->media_id = $mediaId;
                                $field->field_value = '';
                            } elseif (! $field->exists) {
                                continue 2; // belum ada gambar dan tidak ada yang diunggah
                            }
                            // Jika kosong tetapi sudah ada gambar: gambar lama dipertahankan.
                            break;

                        case 'list':
                            // Setiap elemen list disimpan sebagai record cms_items.
                            // Record yang dikeluarkan dari payload akan masuk Sampah CMS.
                            $this->syncListItems($page, $key, $value, $rule, $userId);
                            // Kosongkan JSON lama agar tidak menjadi sumber data ganda.
                            $field->field_value = '[]';
                            $field->media_id = null;
                            break;

                        default:
                            $field->field_value = is_scalar($value) ? trim((string) $value) : '';
                            $field->media_id = null;
                    }

                    $field->save();
                }

                $page->status = 'Published';
                $page->updated_by = $userId;
                $page->updated_at = now();
                $page->save();

                if (Schema::hasTable('cms_page_drafts')) {
                    DB::table('cms_page_drafts')->where('page_id', $page->page_id)->delete();
                }

                // Media lama halaman/partner yang sudah tidak direferensikan lagi masuk Sampah CMS.
                $this->softDeleteUnusedMedia($oldMediaIds, (int) $userId);
                $this->softDeleteUnusedMedia($oldPartnerMediaIds, (int) $userId);
            });
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            // Detail teknis (SQL, path) hanya masuk log, tidak dikirim ke browser.
            Log::error('Gagal menyimpan konten CMS', ['slug' => $slug, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Gagal menyimpan konten. Silakan coba lagi atau hubungi administrator.'], 500);
        }

        return response()->json([
            'message' => $status === 'Published'
                ? 'Konten dipublikasikan.'
                : 'Draft tersimpan. Website belum berubah sampai Anda klik Publish.',
            'status' => $status,
        ]);
    }

    /**
     * Ambil seluruh media yang direferensikan oleh field dan item pada satu halaman.
     */
    private function getPageMediaIds(int $pageId): array
    {
        $ids = collect();

        if (Schema::hasTable('cms_fields')) {
            $ids = $ids->merge(
                DB::table('cms_fields')
                    ->where('page_id', $pageId)
                    ->whereNotNull('media_id')
                    ->pluck('media_id')
            );
        }

        if (Schema::hasTable('cms_items')) {
            $ids = $ids->merge(
                DB::table('cms_items')
                    ->where('page_id', $pageId)
                    ->whereNotNull('media_id')
                    ->pluck('media_id')
            );
        }

        return $ids->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Media tetap dianggap digunakan jika masih direferensikan oleh record aktif
     * maupun record di Sampah. Ini menjaga agar Restore tidak menghasilkan gambar hilang.
     */
    private function isMediaStillUsed(int $mediaId): bool
    {
        foreach (['cms_fields', 'cms_items', 'cms_partners'] as $table) {
            if (
                Schema::hasTable($table)
                && Schema::hasColumn($table, 'media_id')
                && DB::table($table)->where('media_id', $mediaId)->exists()
            ) {
                return true;
            }
        }

        if (! Schema::hasTable('cms_page_drafts')) {
            return false;
        }

        // Draft menyimpan URL dalam JSON, termasuk gambar daftar dan logo partner.
        $path = DB::table('cms_media')->where('media_id', $mediaId)->value('file_path');
        foreach (DB::table('cms_page_drafts')->sharedLock()->pluck('content') as $json) {
            $draft = json_decode($json, true);
            if (! is_array($draft)) {
                // Jangan menghapus file bila referensi tidak bisa diperiksa.
                return true;
            }
            if ($this->draftUsesMedia($draft, $mediaId, (string) $path)) {
                return true;
            }
        }

        return false;
    }

    private function draftUsesMedia(array $content, int $mediaId, string $path): bool
    {
        foreach ($content as $key => $value) {
            if (is_array($value)) {
                if ($this->draftUsesMedia($value, $mediaId, $path)) {
                    return true;
                }
                continue;
            }
            if (! in_array($key, ['heroImg', 'img', 'hwImg', 'headerLogo', 'logo_url', 'media_id'], true)
                || (! is_string($value) && ! is_int($value)) || $value === '') {
                continue;
            }
            $ref = (string) $value;
            if ($ref === (string) $mediaId || $ref === $path || $this->mediaPath($ref) === $path) {
                return true;
            }
        }

        return false;
    }

    /** Masukkan media lama ke Sampah hanya jika sudah tidak direferensikan CMS. */
    private function softDeleteUnusedMedia(array $mediaIds, int $userId): void
    {
        foreach (array_unique(array_map('intval', $mediaIds)) as $mediaId) {
            if ($mediaId <= 0 || ! CmsMedia::whereNull('deleted_at')->lockForUpdate()->find($mediaId)
                || $this->isMediaStillUsed($mediaId)) {
                continue;
            }

            DB::table('cms_media')
                ->where('media_id', $mediaId)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => now(),
                    'deleted_by' => $userId,
                    'deletion_reason' => 'Gambar diganti melalui CMS Content',
                ]);
        }
    }

    /**
     * Migrasikan list lama dari cms_fields.field_value (JSON) ke cms_items.
     * Aman dijalankan berulang: section yang sudah memiliki record cms_items dilewati.
     */
    private function migrateLegacyListItems($pages): void
    {
        foreach ($pages as $page) {
            $definition = self::PAGES[$page->slug] ?? null;
            if (! $definition) {
                continue;
            }

            foreach ($definition['fields'] as $sectionKey => $rule) {
                if (($rule['type'] ?? null) !== 'list') {
                    continue;
                }

                $field = CmsField::where('page_id', $page->page_id)
                    ->where('field_key', $sectionKey)
                    ->whereNull('deleted_at')
                    ->first();

                if (! $field) {
                    continue;
                }

                $hasAnyItemRecord = DB::table('cms_items')
                    ->where('page_id', $page->page_id)
                    ->where('section_key', $sectionKey)
                    ->exists();

                if ($hasAnyItemRecord) {
                    // Record cms_items sudah ada. JSON lama dibiarkan sebagai cadangan,
                    // tetapi tidak lagi dipakai jika cms_items memiliki baris aktif.
                    continue;
                }

                $legacyRows = json_decode((string) $field->field_value, true);
                if (! is_array($legacyRows)) {
                    continue;
                }

                DB::transaction(function () use ($page, $sectionKey, $rule, $legacyRows, $field) {
                    $cleanRows = $this->cleanList($legacyRows, $rule, auth()->id());
                    foreach ($cleanRows as $index => $row) {
                        $this->createOrUpdateCmsItem($page, $sectionKey, $row, $index, auth()->id());
                    }

                    // JSON lama tetap bisa dipulihkan dari backup database,
                    // tetapi tidak lagi menjadi sumber data aktif setelah migrasi.
                    $field->field_value = '[]';
                    $field->save();
                });
            }
        }
    }

    /** Sinkronisasi list CMS dengan cms_items pada saat Publish. */
    private function syncListItems(CmsPage $page, string $sectionKey, $rows, array $rule, $userId): void
    {
        $cleanRows = $this->cleanList($rows, $rule, $userId);

        $existing = CmsItem::where('page_id', $page->page_id)
            ->where('section_key', $sectionKey)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->get()
            ->keyBy('item_id');

        // Kompatibilitas untuk Draft lama yang dibuat sebelum _item_id disimpan.
        // Hanya digunakan jika tidak satu pun baris membawa ID.
        $hasAnyId = collect($cleanRows)->contains(fn ($row) => ! empty($row['_item_id']));
        if (! $hasAnyId) {
            foreach ($cleanRows as $index => &$row) {
                $legacyMatch = $existing->values()->get($index);
                if ($legacyMatch) {
                    $row['_item_id'] = (int) $legacyMatch->item_id;
                }
            }
            unset($row);
        }

        $keptIds = [];
        foreach ($cleanRows as $index => $row) {
            $itemId = isset($row['_item_id']) ? (int) $row['_item_id'] : null;
            unset($row['_item_id']);

            $item = $itemId ? $existing->get($itemId) : null;
            if (! $item) {
                $item = new CmsItem;
                $item->page_id = $page->page_id;
                $item->section_key = $sectionKey;
            }

            $this->fillCmsItem($item, $row, $index);
            $item->is_active = true;
            $item->save();
            $keptIds[] = (int) $item->item_id;
        }

        // Item yang sebelumnya aktif tetapi tidak lagi ada pada payload dipindahkan ke Sampah.
        CmsItem::where('page_id', $page->page_id)
            ->where('section_key', $sectionKey)
            ->whereNull('deleted_at')
            ->when(! empty($keptIds), fn ($query) => $query->whereNotIn('item_id', $keptIds))
            ->when(empty($keptIds), fn ($query) => $query)
            ->update([
                'deleted_at' => now(),
                'deleted_by' => $userId,
                'deletion_reason' => 'Dihapus melalui CMS Content',
            ]);
    }

    /** Membuat item saat migrasi data JSON lama. */
    private function createOrUpdateCmsItem(CmsPage $page, string $sectionKey, array $row, int $sortOrder, $userId): CmsItem
    {
        $item = new CmsItem;
        $item->page_id = $page->page_id;
        $item->section_key = $sectionKey;
        $this->fillCmsItem($item, $row, $sortOrder);
        $item->is_active = true;
        $item->save();

        return $item;
    }

    /** Mapping kolom CMS item sekaligus menyimpan seluruh payload field sebagai JSON. */
    private function fillCmsItem(CmsItem $item, array $row, int $sortOrder): void
    {
        $first = static function (array $source, array $keys, string $default = ''): string {
            foreach ($keys as $key) {
                if (isset($source[$key]) && is_scalar($source[$key]) && trim((string) $source[$key]) !== '') {
                    return trim((string) $source[$key]);
                }
            }

            return $default;
        };

        $mediaId = $row['img'] ?? null;
        $item->media_id = is_numeric($mediaId) ? (int) $mediaId : null;
        $item->title = Str::limit($first($row, ['title', 'name', 'text', 'value', 'label', 'tag'], 'Item '.($sortOrder + 1)), 191, '');
        $item->subtitle = Str::limit($first($row, ['subtitle', 'label', 'tag', 'role', 'icon']), 191, '');
        $item->item_value = Str::limit($first($row, ['value', 'desc', 'quote', 'text', 'name']), 191, '');
        $item->meta = Str::limit($first($row, ['meta', 'icon']), 191, '');
        $item->description = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        $item->sort_order = $sortOrder;
        $item->media_aspect_ratio = $item->media_aspect_ratio ?: '16:9';
        $item->media_fit_mode = $item->media_fit_mode ?: 'cover';
    }

    /**
     * Data untuk admin.cms.index. Struktur per slug:
     *   page, fields (keyBy field_key), items (group by section_key), status, updated_at, updated_by
     * Konversi media_id => URL dan JSON => array dilakukan di view.
     */
    private function getPageData(): array
    {
        $pages = CmsPage::with('updatedBy')->whereNull('deleted_at')->get();
        $pageIds = $pages->pluck('page_id');

        $fieldsByPage = CmsField::whereIn('page_id', $pageIds)
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('page_id');

        $itemsByPage = CmsItem::whereIn('page_id', $pageIds)
            ->active()
            ->orderBy('sort_order')
            ->get()
            ->groupBy('page_id');

        $drafts = Schema::hasTable('cms_page_drafts')
            ? DB::table('cms_page_drafts')->whereIn('page_id', $pageIds)->get()->keyBy('page_id')
            : collect();

        $data = [];

        foreach ($pages as $page) {
            $draftRow = $drafts->get($page->page_id);
            $draftContent = $draftRow ? json_decode($draftRow->content, true) : null;

            $data[$page->slug] = [
                'draft' => is_array($draftContent) ? $draftContent : null,
                'draft_at' => $draftRow->updated_at ?? null,
                'page' => $page,
                'fields' => ($fieldsByPage->get($page->page_id) ?? collect())->keyBy('field_key'),
                'items' => ($itemsByPage->get($page->page_id) ?? collect())->groupBy('section_key'),
                'status' => $page->status,
                'updated_at' => $page->updated_at,
                'updated_by' => $page->updatedBy ? $page->updatedBy->name : 'System',
            ];
        }

        return $data;
    }

    /**
     * Susun konten draft: hanya key yang ada di skema, unggahan baru (data URI)
     * langsung disimpan sebagai file dan diganti URL-nya agar JSON draft tetap kecil.
     */
    private function sanitizeDraft(array $content, array $definition, $userId): array
    {
        $draft = [];

        foreach ($definition['fields'] as $key => $rule) {
            if (! array_key_exists($key, $content)) {
                continue;
            }

            $value = $content[$key];

            if ($rule['type'] === 'list') {
                $rows = [];
                foreach ((is_array($value) ? $value : []) as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $item = [];
                    foreach ($rule['item'] as $itemKey) {
                        $raw = $row[$itemKey] ?? '';
                        $item[$itemKey] = $itemKey === 'img'
                            ? $this->draftImage($raw, $userId)
                            : (is_scalar($raw) ? trim((string) $raw) : '');

                        if ($itemKey === 'rating') {
                            $item[$itemKey] = (string) CmsContentService::rating($raw);
                        }
                    }

                    // ID dipertahankan di Draft agar penghapusan saat Publish
                    // dapat dikenali sebagai penghapusan record yang tepat.
                    if (isset($row['_item_id']) && filter_var($row['_item_id'], FILTER_VALIDATE_INT)) {
                        $item['_item_id'] = (int) $row['_item_id'];
                    }
                    $rows[] = $item;
                }

                $draft[$key] = ! empty($rule['max']) ? array_slice($rows, 0, (int) $rule['max']) : $rows;

                continue;
            }

            $draft[$key] = $rule['type'] === 'image'
                ? $this->draftImage($value, $userId)
                : (is_scalar($value) ? trim((string) $value) : '');
        }

        // Partner & Brand disimpan bersama Draft halaman, bukan langsung ke cms_partners.
        if (isset($content['partners']) && is_array($content['partners'])) {
            $draft['partners'] = [];

            foreach ($content['partners'] as $partner) {
                if (! is_array($partner)) {
                    continue;
                }

                $name = trim((string) ($partner['partner_name'] ?? ''));
                $logo = $this->draftImage($partner['logo_url'] ?? '', $userId);

                if ($name === '' || mb_strlen($name) > 191) {
                    throw new \InvalidArgumentException('Nama partner wajib diisi dan maksimal 191 karakter.');
                }
                if ($logo === '') {
                    throw new \InvalidArgumentException('Logo partner "'.$name.'" wajib diunggah.');
                }

                $draft['partners'][] = [
                    'partner_id' => isset($partner['partner_id']) && filter_var($partner['partner_id'], FILTER_VALIDATE_INT)
                        ? (int) $partner['partner_id']
                        : null,
                    'partner_name' => $name,
                    'website_url' => $this->normalizeWebsite($partner['website_url'] ?? ''),
                    'logo_url' => $logo,
                    'display_order' => max(0, (int) ($partner['display_order'] ?? 0)),
                    'is_active' => (int) (($partner['is_active'] ?? 1) == 1),
                ];
            }
        }

        return $draft;
    }

    /** Terapkan daftar partner Draft ke tabel aktif hanya saat Publish. */
    private function syncPartners(array $partners, int $userId): void
    {
        $existing = CmsPartner::whereNull('deleted_at')->get()->keyBy('partner_id');
        $keptIds = [];
        $oldMediaIds = [];

        foreach ($partners as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['partner_name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 191) {
                throw new \InvalidArgumentException('Nama partner wajib diisi dan maksimal 191 karakter.');
            }

            $mediaId = $this->resolveMedia($row['logo_url'] ?? '', $userId);
            if (! $mediaId) {
                throw new \InvalidArgumentException('Logo partner "'.$name.'" tidak valid. Unggah ulang logo tersebut.');
            }

            $partnerId = isset($row['partner_id']) && filter_var($row['partner_id'], FILTER_VALIDATE_INT)
                ? (int) $row['partner_id']
                : null;

            $data = [
                'media_id' => $mediaId,
                'partner_name' => $name,
                'website_url' => $this->normalizeWebsite($row['website_url'] ?? ''),
                'display_order' => max(0, (int) ($row['display_order'] ?? ($index + 1))),
                'is_active' => (int) (($row['is_active'] ?? 1) == 1),
            ];

            if ($partnerId) {
                $partner = $existing->get($partnerId);
                if (! $partner) {
                    throw new \InvalidArgumentException('Partner yang akan diperbarui tidak ditemukan atau sudah berada di Sampah CMS. Muat ulang halaman dan coba lagi.');
                }

                if ((int) $partner->media_id !== (int) $mediaId) {
                    $oldMediaIds[] = (int) $partner->media_id;
                }

                $this->persistPartner($data, $partner);
                $keptIds[] = $partnerId;
            } else {
                $created = $this->persistPartner($data, null);
                $keptIds[] = (int) $created->partner_id;
            }
        }

        // Partner yang dikeluarkan dari Draft baru masuk Sampah saat Publish.
        CmsPartner::whereNull('deleted_at')
            ->when(! empty($keptIds), fn ($query) => $query->whereNotIn('partner_id', $keptIds))
            ->update([
                'deleted_at' => now(),
                'deleted_by' => $userId,
                'deletion_reason' => 'Dihapus melalui pengelolaan Logo Brand CMS',
            ]);

        // Media logo lama hanya masuk Sampah jika sudah tidak direferensikan record CMS lain.
        $this->softDeleteUnusedMedia($oldMediaIds, $userId);
    }

    /** Hanya http(s); alamat tanpa skema dilengkapi https://. Kosong diperbolehkan. */
    private function normalizeWebsite($url): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        if (! preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
            $url = 'https://'.$url;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (mb_strlen($url) > 500 || ! in_array($scheme, ['http', 'https'], true) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Alamat website partner tidak valid. Gunakan format https://contoh.com.');
        }

        return $url;
    }

    /**
     * Simpan partner dengan memeriksa batasan unik tabel (nama & logo) lebih dulu,
     * agar pengguna menerima pesan yang jelas, bukan error 500.
     * Partner dengan nama sama yang berada di Sampah CMS dihidupkan kembali.
     */
    private function persistPartner(array $data, ?CmsPartner $partner): CmsPartner
    {
        $trashed = null;
        $ignoreId = $partner?->partner_id;

        if (! $partner) {
            $trashed = CmsPartner::whereNotNull('deleted_at')->where('partner_name', $data['partner_name'])->first();
            $ignoreId = $trashed?->partner_id;
        }

        $nameTaken = CmsPartner::whereNull('deleted_at')
            ->where('partner_name', $data['partner_name'])
            ->when($ignoreId, fn ($query) => $query->where('partner_id', '!=', $ignoreId))
            ->exists();
        if ($nameTaken) {
            throw new \InvalidArgumentException('Nama partner "'.$data['partner_name'].'" sudah dipakai partner lain.');
        }

        $logoTaken = CmsPartner::where('media_id', $data['media_id'])
            ->when($ignoreId, fn ($query) => $query->where('partner_id', '!=', $ignoreId))
            ->exists();
        if ($logoTaken) {
            throw new \InvalidArgumentException('Logo untuk "'.$data['partner_name'].'" sudah dipakai partner lain (termasuk yang ada di Sampah CMS). Unggah logo yang berbeda.');
        }

        if ($partner) {
            $partner->update($data);

            return $partner;
        }

        if ($trashed) {
            $trashed->update($data + ['deleted_at' => null, 'deleted_by' => null, 'deletion_reason' => null]);

            return $trashed;
        }

        return CmsPartner::create($data);
    }

    private function draftImage($value, $userId): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        if (str_starts_with($value, 'data:image/')) {
            $media = CmsMedia::find($this->storeDataUri($value, $userId));

            return $media ? CmsContentService::mediaUrl($media->file_path) : '';
        }

        // Kunci media lokal sampai Draft tersimpan agar tidak dihapus bersamaan.
        $path = $this->mediaPath($value);
        $media = CmsMedia::where(function ($query) use ($value, $path) {
            $query->where('file_path', $value)->orWhere('file_path', $path);
        })->lockForUpdate()->first();
        if ($media?->deleted_at || (! $media && str_starts_with($path, 'cms/'))) {
            throw new \InvalidArgumentException('Gambar sudah tidak tersedia. Pilih atau unggah kembali gambar.');
        }

        return $media ? CmsContentService::mediaUrl($media->file_path) : $value;
    }

    /**
     * Bersihkan list: hanya key yang diizinkan, gambar diubah menjadi media_id,
     * baris yang seluruhnya kosong dibuang.
     */
    private function cleanList($rows, array $rule, $userId): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $item = [];
            $filled = false;

            foreach ($rule['item'] as $key) {
                $raw = $row[$key] ?? '';

                if ($key === 'img') {
                    $mediaId = $this->resolveMedia($raw, $userId);
                    $item[$key] = $mediaId;
                    $filled = $filled || (bool) $mediaId;

                    continue;
                }

                $text = is_scalar($raw) ? trim((string) $raw) : '';
                if ($key === 'rating') {
                    $text = (string) CmsContentService::rating($raw);
                }
                $item[$key] = $text;

                if (! in_array($key, self::DEFAULT_ONLY_KEYS, true)) {
                    $filled = $filled || $text !== '';
                }
            }

            if ($filled) {
                if (isset($row['_item_id']) && filter_var($row['_item_id'], FILTER_VALIDATE_INT)) {
                    $item['_item_id'] = (int) $row['_item_id'];
                }
                $clean[] = $item;
            }
        }

        if (! empty($rule['max'])) {
            $clean = array_slice($clean, 0, (int) $rule['max']);
        }

        return $clean;
    }

    /**
     * Terima media_id, URL media yang sudah ada, atau data URI (unggahan baru).
     * Mengembalikan media_id atau null.
     */
    private function resolveMedia($value, $userId): ?int
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $id = (int) $value;

            return CmsMedia::where('media_id', $id)->whereNull('deleted_at')->exists() ? $id : null;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        // Unggahan baru (data URI).
        if (str_starts_with($value, 'data:image/')) {
            return $this->storeDataUri($value, $userId);
        }

        // URL gambar yang sudah tersimpan: cari kembali media_id-nya.
        $path = $this->mediaPath($value);
        $media = CmsMedia::whereNull('deleted_at')
            ->where(function ($query) use ($value, $path) {
                $query->where('file_path', $value)->orWhere('file_path', $path);
            })
            ->first();

        return $media ? (int) $media->media_id : null;
    }

    private function mediaPath(string $value): string
    {
        $path = parse_url($value, PHP_URL_PATH) ?: $value;
        $prefix = parse_url(Storage::disk('public')->url(''), PHP_URL_PATH) ?: '';
        if ($prefix !== '' && str_starts_with($path, $prefix)) {
            $path = substr($path, strlen($prefix));
        }

        return ltrim(rawurldecode($path), '/');
    }

    private function storeDataUri(string $dataUri, $userId): int
    {
        if (! preg_match('#^data:(image/(?:jpeg|png|webp));base64,(.+)$#s', $dataUri, $m)) {
            throw new \InvalidArgumentException('Format gambar harus JPG, PNG, atau WebP.');
        }

        $binary = base64_decode($m[2], true);
        if ($binary === false || $binary === '') {
            throw new \InvalidArgumentException('File gambar tidak dapat dibaca.');
        }
        if (strlen($binary) > self::MAX_IMAGE_BYTES) {
            throw new \InvalidArgumentException('Ukuran gambar maksimal 2 MB.');
        }

        $info = @getimagesizefromstring($binary);
        if (! $info || ! isset(self::IMAGE_MIMES[$info['mime']])) {
            throw new \InvalidArgumentException('File yang diunggah bukan gambar yang valid.');
        }

        $mime = $info['mime'];
        $fileName = Str::uuid().'.'.self::IMAGE_MIMES[$mime];
        $filePath = 'cms/'.$fileName;

        // Hanya berkas UUID baru milik transaksi ini yang dibersihkan saat rollback.
        $disk = Storage::disk('public');
        DB::afterRollBack(static function () use ($disk, $filePath) {
            try {
                if (! $disk->delete($filePath)) {
                    Log::warning('Gagal membersihkan unggahan CMS setelah rollback.', ['path' => $filePath]);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        });
        if (! $disk->put($filePath, $binary)) {
            throw new \RuntimeException('Gambar CMS gagal disimpan.');
        }

        $media = CmsMedia::create([
            'file_name' => $fileName,
            'file_path' => $filePath,
            'media_type' => $mime,
            'alt_text' => '',
            'file_size_kb' => (int) ceil(strlen($binary) / 1024),
            'width_px' => $info[0] ?? null,
            'height_px' => $info[1] ?? null,
            'uploaded_by' => $userId,
            'uploaded_at' => now(),
        ]);

        return (int) $media->media_id;
    }
}
