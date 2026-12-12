<?php

namespace App\Services\Cms;

use App\Models\CMS\CmsField;
use App\Models\CMS\CmsItem;
use App\Models\CMS\CmsMedia;
use App\Models\CMS\CmsPage;
use App\Models\CMS\CmsPartner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Membaca konten CMS untuk website publik (company profile).
 *
 * Hasil all():
 *   [
 *     'home' => [...], 'about' => [...], 'vm' => [...], 'products' => [...],
 *     'projects' => [...], 'customers' => [...], 'partners' => [...],
 *     'testi' => [...], 'contact' => [...],
 *     '_visible' => ['home' => true, ...],
 *   ]
 *
 *   $cms['partners']['logos'] = [['name' => ..., 'logo' => url, 'url' => tautan|''], ...]
 *   berisi logo partner aktif (urut display_order) untuk section "Partner & brand".
 *
 * Aturan tampil per halaman (section):
 *   - halaman berstatus Published                => konten dibaca dari database
 *   - halaman belum ada di database              => tampil memakai teks bawaan di view
 *   - halaman ada tetapi bukan Published (Draft) => section disembunyikan
 */
class CmsContentService
{
    public const SLUG_KEYS = [
        'home' => 'home',
        'about-us' => 'about',
        'visi-misi' => 'vm',
        'produk-layanan' => 'products',
        'proyek-terbaru' => 'projects',
        'sektor-pelanggan' => 'customers',
        'partner-brand' => 'partners',
        'testimoni' => 'testi',
        'kontak' => 'contact',
    ];

    public const SECTION_ANCHORS = [
        'about' => '#tentang',
        'vm' => '#visi',
        'products' => '#produk',
        'projects' => '#proyek',
        'customers' => '#pelanggan',
        'partners' => '#partner',
        'testi' => '#testimoni',
        'contact' => '#kontak',
    ];

    private ?array $content = null;

    private ?array $draftContent = null;

    public function all(): array
    {
        return $this->content ??= $this->withRenderableSections($this->build());
    }

    /**
     * Konten khusus pratinjau admin: gunakan Published sebagai dasar,
     * lalu timpa hanya field yang memiliki Draft tersimpan.
     * Metode ini tidak mengubah cache all() maupun data Published.
     */
    public function allWithDrafts(): array
    {
        return $this->draftContent ??= $this->withRenderableSections($this->buildWithDrafts());
    }

    private function buildWithDrafts(): array
    {
        $result = $this->build();

        if (! Schema::hasTable('cms_page_drafts')) {
            // Preview tetap dapat dibuka dengan konten Published/fallback.
            $result['_preview'] = true;

            return $result;
        }

        $pages = CmsPage::whereNull('deleted_at')
            ->whereIn('slug', array_keys(self::SLUG_KEYS))
            ->get(['page_id', 'slug']);

        if ($pages->isEmpty()) {
            $result['_preview'] = true;

            return $result;
        }

        $drafts = DB::table('cms_page_drafts')
            ->whereIn('page_id', $pages->pluck('page_id'))
            ->get(['page_id', 'content'])
            ->keyBy('page_id');

        foreach ($pages as $page) {
            $draftRow = $drafts->get($page->page_id);
            if (! $draftRow) {
                continue; // Tidak ada Draft: pertahankan Published/fallback.
            }

            $key = self::SLUG_KEYS[$page->slug] ?? null;
            if (! $key) {
                continue;
            }

            $draftContent = json_decode($draftRow->content, true);
            if (! is_array($draftContent)) {
                continue;
            }

            $result[$key] = array_replace($result[$key] ?? [], $draftContent);
            $result['_visible'][$key] = true;
        }

        // Di mode Preview, section yang belum pernah dipublikasikan tetap
        // ditampilkan memakai fallback bawaan Blade jika belum ada Draft.
        foreach (array_values(self::SLUG_KEYS) as $key) {
            $result['_visible'][$key] = true;
        }

        // Logo partner pada pratinjau mengikuti daftar partner di Draft (bila ada).
        $draftPartners = $result['partners']['partners'] ?? null;
        if (is_array($draftPartners)) {
            $result['partners']['logos'] = collect($draftPartners)
                ->filter(fn ($row) => is_array($row) && (int) ($row['is_active'] ?? 1) === 1)
                ->sortBy(fn ($row) => (int) ($row['display_order'] ?? 0))
                ->map(fn ($row) => [
                    'name' => (string) ($row['partner_name'] ?? ''),
                    'logo' => self::safeAssetUrl($row['logo_url'] ?? ''),
                    'url' => self::safeLink($row['website_url'] ?? ''),
                ])
                ->filter(fn ($row) => $row['logo'] !== '')
                ->values()
                ->all();
        }

        $result['_preview'] = true;

        return $result;
    }

    /**
     * Logo partner/brand yang aktif, urut display_order.
     */
    public function partners(): Collection
    {
        return CmsPartner::active()->with('media')->get()
            ->filter(fn ($partner) => $partner->media && empty($partner->media->deleted_at))
            ->map(fn ($partner) => [
                'name' => $partner->partner_name,
                'logo' => self::mediaUrl($partner->media->file_path),
                'url' => self::safeLink($partner->website_url),
            ])
            ->values();
    }

    /** Form mengirim string, sedangkan JSON juga dapat memuat bilangan bulat. */
    public static function rating(mixed $value): ?int
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/^[1-5]$/D', (string) $value)) {
            return null;
        }

        return (int) $value;
    }

    public static function telephoneLink(string $phone): string
    {
        $number = preg_replace('/[\s().-]+/', '', $phone);

        return preg_match('/^\+?[0-9]+$/D', $number) ? 'tel:'.$number : '';
    }

    public static function emailLink(string $email): string
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$email : '';
    }

    /** Hanya http(s) yang boleh menjadi tautan keluar; selain itu dikosongkan. */
    public static function safeLink(?string $url): string
    {
        $url = trim((string) $url);

        return preg_match('#^https?://#i', $url) ? $url : '';
    }

    /** URL gambar yang aman: path relatif aplikasi atau http(s). */
    public static function safeAssetUrl(?string $url): string
    {
        $url = trim((string) $url);

        return ($url !== '' && preg_match('#^(/(?!/)|https?://)#i', $url)) ? $url : '';
    }

    public static function mediaUrl(?string $path): string
    {
        if (! $path) {
            return '';
        }

        // URL relatif (/storage/...) agar selalu mengikuti host yang sedang dibuka
        // (meditech.local / app.meditech.local), bukan APP_URL.
        return str_starts_with($path, 'data:') || str_starts_with($path, 'http')
            ? $path
            : '/storage/'.ltrim($path, '/');
    }

    private function build(): array
    {
        $result = ['_visible' => array_fill_keys(array_values(self::SLUG_KEYS), true)];
        foreach (self::SLUG_KEYS as $key) {
            $result[$key] = [];
        }

        $pages = CmsPage::whereNull('deleted_at')
            ->whereIn('slug', array_keys(self::SLUG_KEYS))
            ->get()
            ->keyBy('slug');

        $published = [];
        foreach ($pages as $slug => $page) {
            $key = self::SLUG_KEYS[$slug];
            if ($page->status === 'Published') {
                $published[$page->page_id] = $key;
            } else {
                $result['_visible'][$key] = false;
            }
        }

        if (! $published) {
            return $this->withPartnerLogos($result);
        }

        $pageIds = array_keys($published);

        $fieldsByPage = CmsField::whereIn('page_id', $pageIds)
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('page_id');

        $itemsByPage = CmsItem::whereIn('page_id', $pageIds)
            ->active()
            ->orderBy('sort_order')
            ->get()
            ->groupBy('page_id');

        // 1) Decode nilai dan kumpulkan semua media_id agar cukup satu query media.
        $decoded = [];
        $mediaIds = [];

        foreach ($published as $pageId => $key) {
            foreach ($fieldsByPage->get($pageId, collect()) as $field) {
                if (! empty($field->media_id)) {
                    $decoded[$key][$field->field_key] = ['__media' => (int) $field->media_id];
                    $mediaIds[] = (int) $field->media_id;

                    continue;
                }

                $value = $field->field_value;
                if (is_string($value) && preg_match('/^\s*[\[{]/', $value)) {
                    $json = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $value = $json;
                    }
                }

                if (is_array($value)) {
                    foreach ($value as $row) {
                        if (is_array($row) && isset($row['img']) && is_numeric($row['img'])) {
                            $mediaIds[] = (int) $row['img'];
                        }
                    }
                }

                $decoded[$key][$field->field_key] = $value;
            }

            foreach ($itemsByPage->get($pageId, collect()) as $item) {
                if (! empty($item->media_id)) {
                    $mediaIds[] = (int) $item->media_id;
                }
            }
        }

        $media = $mediaIds
            ? CmsMedia::whereIn('media_id', array_unique($mediaIds))->whereNull('deleted_at')->get()->keyBy('media_id')
            : collect();

        $url = fn ($id) => ($id && $media->has((int) $id)) ? self::mediaUrl($media->get((int) $id)->file_path) : '';

        // 2) Susun konten per halaman.
        foreach ($published as $pageId => $key) {
            $content = [];

            foreach ($decoded[$key] ?? [] as $fieldKey => $value) {
                if (is_array($value) && array_key_exists('__media', $value)) {
                    $content[$fieldKey] = $url($value['__media']);

                    continue;
                }

                if (is_array($value)) {
                    $value = array_values(array_map(function ($row) use ($url) {
                        if (is_array($row) && array_key_exists('img', $row)) {
                            $row['img'] = is_numeric($row['img']) ? $url($row['img']) : (string) $row['img'];
                        }

                        return $row;
                    }, $value));
                }

                $content[$fieldKey] = $value;
            }

            // Cadangan: list yang tersimpan sebagai baris cms_items.
            foreach ($itemsByPage->get($pageId, collect())->groupBy('section_key') as $section => $rows) {
                $content[$section] = $rows->map(function ($item) use ($url) {
                    $payload = json_decode((string) ($item->description ?? ''), true);
                    if (! is_array($payload)) {
                        $payload = [
                            'tag' => $item->subtitle ?? '',
                            'title' => $item->title ?? '',
                            'meta' => $item->meta ?? '',
                            'name' => $item->title ?? '',
                            'role' => $item->subtitle ?? '',
                            'quote' => $item->description ?? '',
                            'text' => $item->title ?? '',
                            'desc' => $item->description ?? '',
                            'value' => $item->item_value ?? '',
                            'label' => $item->subtitle ?? '',
                            'icon' => $item->meta ?? '',
                            'rating' => '',
                        ];
                    }
                    if (array_key_exists('img', $payload) && is_numeric($payload['img'])) {
                        $payload['img'] = $url((int) $payload['img']);
                    } elseif (! array_key_exists('img', $payload)) {
                        $payload['img'] = $url($item->media_id);
                    }

                    return $payload;
                })->values()->all();
            }

            $result[$key] = $content;
        }

        return $this->withPartnerLogos($result);
    }

    private function withRenderableSections(array $result): array
    {
        foreach ([
            'projects' => ['items', 'title'],
            'partners' => ['logos', 'logo'],
            'testi' => ['items', 'quote'],
        ] as $section => [$list, $requiredField]) {
            $rows = (array) ($result[$section][$list] ?? []);
            $items = array_values(array_filter($rows, static function ($row) use ($requiredField) {
                $value = is_array($row) ? ($row[$requiredField] ?? '') : '';

                return is_scalar($value) && trim((string) $value) !== '';
            }));

            $result[$section][$list] = $items;
            $result['_visible'][$section] = $result['_visible'][$section] && $items !== [];
        }

        return $result;
    }

    /** Sisipkan logo partner aktif dari tabel cms_partners ke konten section partner. */
    private function withPartnerLogos(array $result): array
    {
        $result['partners']['logos'] = $this->partners()
            ->filter(fn ($row) => $row['logo'] !== '')
            ->values()
            ->all();

        return $result;
    }
}
