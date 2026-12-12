@extends('admin.layouts.layout')

@section('title', 'CMS Content')
@section('page_title', 'CMS Content')

@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Storage;

    /*
    |--------------------------------------------------------------------------
    | Normalisasi data CMS dari CmsController yang saat ini digunakan.
    | Controller mengirim $pageData dengan key berupa slug database.
    |--------------------------------------------------------------------------
    */
    $cmsPageDefinitions = [
        ['k' => 'home', 'slug' => 'home', 'label' => 'Beranda', 'icon' => 'globe', 'anchor' => '#top', 'desc' => 'Hero, angka perusahaan, banner ajakan, dan judul tab browser.'],
        ['k' => 'about', 'slug' => 'about-us', 'label' => 'Tentang perusahaan', 'icon' => 'building', 'anchor' => '#tentang', 'desc' => 'Profil perusahaan, kutipan, dan foto.'],
        ['k' => 'vm', 'slug' => 'visi-misi', 'label' => 'Visi & misi', 'icon' => 'eye', 'anchor' => '#visi', 'desc' => 'Pernyataan visi dan daftar misi bernomor.'],
        ['k' => 'products', 'slug' => 'produk-layanan', 'label' => 'Produk & layanan', 'icon' => 'inventory', 'anchor' => '#produk', 'desc' => 'Kartu instalasi jasa, blok hardware, dan maintenance.'],
        ['k' => 'projects', 'slug' => 'proyek-terbaru', 'label' => 'Proyek terbaru', 'icon' => 'order', 'anchor' => '#proyek', 'desc' => 'Kartu proyek yang telah diselesaikan.'],
        ['k' => 'customers', 'slug' => 'sektor-pelanggan', 'label' => 'Sektor pelanggan', 'icon' => 'users', 'anchor' => '#pelanggan', 'desc' => 'Sektor industri yang menjadi pelanggan, lengkap dengan ikon.'],
        ['k' => 'partners', 'slug' => 'partner-brand', 'label' => 'Partner & brand', 'icon' => 'handshake', 'anchor' => '#partner', 'desc' => 'Judul bagian dan logo brand pemasok.'],
        ['k' => 'testi', 'slug' => 'testimoni', 'label' => 'Testimoni', 'icon' => 'user', 'anchor' => '#testimoni', 'desc' => 'Kutipan dari pelanggan.'],
        ['k' => 'contact', 'slug' => 'kontak', 'label' => 'Kontak & footer', 'icon' => 'mail', 'anchor' => '#kontak', 'desc' => 'Alamat, telepon, email, jam operasional, dan footer.'],
        ['k' => 'media', 'slug' => null, 'label' => 'Pustaka media', 'icon' => 'image', 'anchor' => '', 'desc' => ''],
    ];

    // Tombol Edit/Simpan/Publish hanya aktif untuk pengguna dengan izin tulis CMS.
    $cmsCanUpdate = (bool) (auth()->user()?->can('cms.update'));
    $cmsUnreadMessages = (int) ($unreadMessages ?? 0);
    $cmsDraftPages = collect($cmsNormalized ?? [])->where('has_draft', true)->count();

    $cmsSiteUrl = rtrim(Route::has('home') ? route('home') : url('/'), '/');
    $cmsUpdateUrl = Route::has('cms.pages.update')
        ? route('cms.pages.update', ['slug' => '__SLUG__'], false)
        : null;
    $cmsDraftPreviewUrl = Route::has('cms.pages.preview') ? route('cms.pages.preview') : null;

    $mediaRows = DB::table('cms_media')->whereNull('deleted_at')->orderByDesc('uploaded_at')->get();
    $mediaById = $mediaRows->keyBy('media_id');
    $mediaUrl = static function ($mediaId) use ($mediaById) {
        if (!$mediaId || !$mediaById->has($mediaId)) return '';
        $path = $mediaById->get($mediaId)->file_path ?? '';
        if (!$path) return '';
        return str_starts_with($path, 'data:') || str_starts_with($path, 'http')
            ? $path
            : '/storage/' . ltrim($path, '/');
    };

    $cmsNormalized = [];
    $slugToKey = [
        'home' => 'home', 'about-us' => 'about', 'visi-misi' => 'vm',
        'produk-layanan' => 'products', 'proyek-terbaru' => 'projects',
        'sektor-pelanggan' => 'customers', 'partner-brand' => 'partners',
        'testimoni' => 'testi', 'kontak' => 'contact',
    ];

    foreach (($pageData ?? []) as $slug => $record) {
        $key = $slugToKey[$slug] ?? null;
        if (!$key) continue;

        $content = [];
        foreach (($record['fields'] ?? []) as $fieldKey => $field) {
            $value = $field->field_value ?? '';
            // Hanya daftar lama yang perlu di-decode. Nomor telepon tetap berupa teks.
            if (is_string($value) && str_starts_with(ltrim($value), '[')) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) $value = $decoded;
            }
            if (!empty($field->media_id)) {
                $value = $mediaUrl($field->media_id);
            } elseif (is_array($value)) {
                $walkMedia = function (&$node, $nodeKey = null) use (&$walkMedia, $mediaUrl) {
                    if (is_array($node)) {
                        foreach ($node as $childKey => &$child) $walkMedia($child, $childKey);
                        unset($child);
                    } elseif ($nodeKey === 'img' && is_numeric($node)) {
                        $node = $mediaUrl((int) $node);
                    }
                };
                $walkMedia($value);
            }
            $content[$fieldKey] = $value;
        }

        // cms_items menjadi sumber utama list setelah migrasi.
        foreach (($record['items'] ?? []) as $section => $rows) {
            if (count($rows)) {
                $content[$section] = collect($rows)->map(function ($item) use ($mediaUrl) {
                    $payload = json_decode((string) ($item->description ?? ''), true);
                    if (!is_array($payload)) {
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
                        $payload['img'] = $mediaUrl((int) $payload['img']);
                    } elseif (!array_key_exists('img', $payload) && !empty($item->media_id)) {
                        $payload['img'] = $mediaUrl($item->media_id);
                    }
                    $payload['_item_id'] = (int) $item->item_id;
                    return $payload;
                })->values()->all();
            }
        }

        // Draft tersimpan menimpa nilai yang sedang tayang agar editor melanjutkan draft terakhir.
        $draft = $record['draft'] ?? null;
        if (is_array($draft)) $content = array_replace($content, $draft);

        $cmsNormalized[$key] = [
            'has_draft' => is_array($draft),
            'draft_at' => $record['draft_at'] ?? null,
            'content' => $content,
            'status' => $record['status'] ?? 'Draft',
            'updated_at' => $record['updated_at'] ?? null,
            'updated_by' => $record['updated_by'] ?? 'System',
            'page_id' => $record['page']->page_id ?? null,
        ];
    }

    $cmsPartners = DB::table('cms_partners as p')
        ->leftJoin('cms_media as m', 'm.media_id', '=', 'p.media_id')
        ->whereNull('p.deleted_at')
        ->select('p.partner_id', 'p.partner_name', 'p.website_url', 'p.display_order', 'p.is_active', 'p.category_id', 'm.file_path', 'm.file_name')
        ->orderBy('p.display_order')->get()
        ->map(function ($p) {
            $p->logo_url = empty($p->file_path) ? '' : (str_starts_with($p->file_path, 'data:') || str_starts_with($p->file_path, 'http') ? $p->file_path : '/storage/' . ltrim($p->file_path, '/'));
            return $p;
        });

    $cmsMedia = $mediaRows->map(function ($m) {
        $m->url = empty($m->file_path) ? '' : (str_starts_with($m->file_path, 'data:') || str_starts_with($m->file_path, 'http') ? $m->file_path : '/storage/' . ltrim($m->file_path, '/'));
        return $m;
    });
@endphp

@push('styles')
<style>
/* ==========================================================================
   Meditech design system (Default.tokens.json + Moodboard + Molecules)
   Heading: Montserrat 600 · Body: Inter 400 · Semantic: tingkat 500
   ========================================================================== */
.cms-content {
    --primary-50:#e7e9f6; --primary-100:#b4bae2; --primary-200:#9099d4; --primary-300:#5d6ac0; --primary-400:#3d4db4;
    --primary-500:#0d21a1; --primary-600:#0c1e93; --primary-700:#091772; --primary-800:#071259; --primary-900:#050e44;
    --secondary-50:#fdf9ec; --secondary-100:#faedc5; --secondary-500:#eec643; --secondary-600:#d9b43d; --secondary-700:#a98d30; --secondary-800:#836d25;
    --neutral-50:#fafafa; --neutral-100:#f5f5f5; --neutral-200:#e5e5e5; --neutral-300:#d4d4d4; --neutral-400:#a1a1a1;
    --neutral-500:#737373; --neutral-600:#525252; --neutral-700:#404040; --neutral-800:#262626; --neutral-900:#171717;
    --success-50:#f0fdf4; --success-500:#00c951; --success-700:#008236;
    --warning-50:#fefce8; --warning-500:#efb100; --warning-700:#a65f00;
    --error-50:#fef2f2; --error-500:#fb2c36; --error-700:#c10007;
    --r-sm:4px; --r-md:6px; --r-lg:8px; --r-xl:12px; --r-2xl:16px; --r-full:9999px;
    --shadow-xs:0 1px 2px 0 rgb(0 0 0 / .05);
    --shadow-sm:0 1px 3px 0 rgb(0 0 0 / .1), 0 1px 2px -1px rgb(0 0 0 / .1);
    --shadow-lg:0 10px 15px -3px rgb(0 0 0 / .1), 0 4px 6px -4px rgb(0 0 0 / .1);
    --font-heading:'Montserrat',ui-sans-serif,system-ui,sans-serif;
    --font-body:'Inter',ui-sans-serif,system-ui,sans-serif;
    font-family:var(--font-body); font-weight:400; font-size:14px; line-height:20px; color:var(--neutral-800);
}
.cms-content *,.cms-content *::before,.cms-content *::after { box-sizing:border-box; }
.cms-content button,.cms-content input,.cms-content select,.cms-content textarea { font-family:var(--font-body); }

/* Typography — Headline (Montserrat Semi Bold) & Body (Inter Regular) */
.cms-title { font-family:var(--font-heading); color:var(--neutral-900); font-size:20px; line-height:28px; font-weight:600; }            /* Headline 3 Mobile */
.panel-title,.field-section b { font-family:var(--font-heading); font-size:16px; line-height:21px; font-weight:600; color:var(--neutral-900); } /* Headline 4 Mobile */
.field-section b { color:var(--primary-500); }
.cms-eyebrow { font-family:var(--font-body); color:var(--primary-500); font-size:12px; line-height:16px; font-weight:600; letter-spacing:.8px; text-transform:uppercase; margin-bottom:6px; }
.cms-description { color:var(--neutral-500); font-size:14px; line-height:20px; margin-top:8px; max-width:850px; }   /* Body 3 Desktop */
@media(min-width:1024px){ .cms-title { font-size:31px; line-height:44px; } }                                        /* Headline 4 Desktop */

.cms-header { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:24px; }
.cms-actions { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.btn-icon { width:42px; padding-left:0; padding-right:0; }
.btn .nbadge { display:inline-flex; align-items:center; justify-content:center; min-width:20px; height:20px; padding:0 6px; border-radius:var(--r-full); background:var(--secondary-500); color:var(--neutral-900); font-size:11px; line-height:1; font-weight:700; }
.btn .caret { width:14px; height:14px; margin-right:-2px; transition:transform .15s; }
.am { position:relative; }
.am.open .caret { transform:rotate(180deg); }
.am-menu { display:none; position:absolute; right:0; top:calc(100% + 8px); z-index:40; width:300px; max-width:calc(100vw - 32px); padding:6px; background:#fff; border:1px solid var(--neutral-200); border-radius:var(--r-xl); box-shadow:var(--shadow-lg); }
.am.open .am-menu { display:block; }
.am-item { display:flex; align-items:flex-start; gap:12px; padding:10px 12px; border-radius:var(--r-lg); color:var(--neutral-900); text-decoration:none; }
.am-item:hover,.am-item:focus-visible { background:var(--primary-50); outline:none; }
.am-item .ic { margin-top:1px; color:var(--primary-500); }
.am-item b { display:flex; align-items:center; gap:8px; font-family:var(--font-heading); font-size:14px; line-height:20px; font-weight:600; }
.am-item small { display:block; margin-top:2px; font-size:12px; line-height:16px; color:var(--neutral-500); }
.am-sep { height:1px; margin:6px 4px; background:var(--neutral-200); }
@media(max-width:720px) { .cms-actions { width:100%; } .cms-actions .am-main { flex:1; } .cms-actions .am-main > .btn { width:100%; } }
.cms-layout { display:block; width:100%; }

/* Dropdown halaman */
.cms-dd { position:relative; width:100%; max-width:320px; margin-bottom:16px; }
.cms-dd-label { font-size:12px; line-height:16px; font-weight:500; color:var(--neutral-600); margin-bottom:6px; }
.cms-dd-btn { width:100%; display:flex; align-items:center; gap:10px; background:var(--neutral-50); border:1px solid var(--neutral-400); border-radius:var(--r-xl); padding:10px 14px; font-size:14px; line-height:20px; font-weight:500; color:var(--neutral-900); cursor:pointer; text-align:left; }
.cms-dd-btn:hover { border-color:var(--primary-300); }
.cms-dd-btn[aria-expanded=true],.cms-dd-btn:focus-visible { border-color:var(--primary-500); box-shadow:0 0 0 3px var(--primary-50); outline:none; }
.cms-dd-cur { display:flex; align-items:center; gap:10px; flex:1; min-width:0; }
.panel.cms-dd-menu {display: none; position: absolute; left: 0; right: 0; top: calc(100% + 6px); z-index: 30; max-height: min(480px, 70dvh); overflow-y: auto; box-shadow: var(--shadow-lg);}
.cms-dd.open .cms-dd-menu { display:block; }
.cms-tabs { display:block; padding:8px; }
.cms-tab { display:flex; align-items:center; gap:10px; width:100%; text-align:left; border:0; background:transparent; border-radius:var(--r-lg); padding:10px 12px; color:var(--neutral-600); font-size:14px; line-height:20px; margin:2px 0; cursor:pointer; }
.cms-tab:hover { background:var(--neutral-100); }
.cms-tab.active { background:var(--primary-50); color:var(--primary-500); font-weight:600; }
.cms-tab .ic { width:18px; height:18px; }
.sdot { margin-left:auto; width:8px; height:8px; border-radius:var(--r-full); flex:none; background:var(--warning-500); }
.sdot.published { background:var(--success-500); }

/* Panel / card */
.panel { background:#fff; border:1px solid var(--neutral-200); border-radius:var(--r-2xl); box-shadow:var(--shadow-xs); overflow:hidden; }
.panel-head { display:flex; justify-content:space-between; align-items:center; padding:20px 24px; border-bottom:1px solid var(--neutral-200); gap:12px; }
.panel-sub { font-size:12px; line-height:16px; color:var(--neutral-500); margin-top:4px; }
.panel-body { padding:24px; }

/* Mode lihat dan edit CMS */
.cms-editor-fieldset {
    border: 0;
    padding: 0;
    margin: 0;
    min-width: 0;
    width: 100%;
}

/* MODE LIHAT: field tanpa stroke */
.cms-editor-fieldset:disabled input,
.cms-editor-fieldset:disabled select,
.cms-editor-fieldset:disabled textarea {
    background: transparent !important;
    border-color: transparent !important;
    box-shadow: none !important;
    outline: none !important;
    opacity: 1;
    color: var(--neutral-700);
    cursor: default;
    padding: 12px 14px !important;
    box-sizing: border-box;
}

/* MODE LIHAT: hilangkan tampilan interaktif */
/* VIEW MODE: fill tetap abu-abu, tanpa garis tepi */
/* VIEW MODE: background abu-abu, tanpa outline */
.cms-editor-fieldset:disabled input,
.cms-editor-fieldset:disabled select,
.cms-editor-fieldset:disabled textarea {
    background-color: #f9fafb !important;
    border: 1px solid transparent !important;
    outline: none !important;
    box-shadow: none !important;
    opacity: 1 !important;
    cursor: default;
}

/* Hilangkan efek hover dan focus */
.cms-editor-fieldset:disabled input:hover,
.cms-editor-fieldset:disabled select:hover,
.cms-editor-fieldset:disabled textarea:hover,
.cms-editor-fieldset:disabled input:focus,
.cms-editor-fieldset:disabled select:focus,
.cms-editor-fieldset:disabled textarea:focus {
    background-color: #f9fafb !important;
    border-color: transparent !important;
    outline: none !important;
    box-shadow: none !important;
}

/* MODE EDIT: tampilkan stroke field */
.cms-editor-fieldset:not(:disabled) input,
.cms-editor-fieldset:not(:disabled) select,
.cms-editor-fieldset:not(:disabled) textarea {
    border: 1px solid var(--neutral-300);
    background: var(--surface, #fff);
    box-shadow: none;
}

/* Kursor mengetik untuk field teks */
.cms-editor-fieldset:not(:disabled) input:not([type="file"]):not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]),
.cms-editor-fieldset:not(:disabled) textarea {
    cursor: text;
}

/* Kursor pointer untuk dropdown */
.cms-editor-fieldset:not(:disabled) select {
    cursor: pointer;
    appearance: auto;
    -webkit-appearance: menulist;
    padding-right: 36px !important;
}

/* Kursor pointer untuk upload gambar */
.cms-editor-fieldset:not(:disabled) input[type="file"],
.cms-editor-fieldset:not(:disabled) .dropzone {
    cursor: pointer;
}

/* MODE EDIT: stroke lebih jelas ketika field difokuskan */
.cms-editor-fieldset:not(:disabled) input:focus,
.cms-editor-fieldset:not(:disabled) select:focus,
.cms-editor-fieldset:not(:disabled) textarea:focus {
    border-color: var(--primary-500, #3b82f6);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
    outline: none;
}

.cms-editor-fieldset:disabled .dropzone {
    pointer-events: none;
    cursor: default;
}

.cms-editor-fieldset:disabled .dropzone {
    pointer-events: none;
    cursor: default;
}
.panel-foot { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:16px 24px; border-top:1px solid var(--neutral-200); background:var(--neutral-50); flex-wrap:wrap; }
.panel-foot-actions { display:flex; gap:8px; }
.panel-head-r { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }

/* Form — label, input, select, textarea (Molecules: radius 12, bg neutral-50, border neutral-400) */
.field { min-width:0; margin-bottom:16px; }
.field label,.field-label { display:block; font-size:14px; line-height:20px; font-weight:500; color:var(--neutral-800); margin-bottom:6px; }
.field input:not([type=file]),.field select,.field textarea { border:1px solid var(--neutral-400); border-radius:var(--r-xl); padding:10px 14px; background:var(--neutral-50); color:var(--neutral-900); outline:none; font-size:14px; line-height:20px; width:100%; transition:border-color .15s, box-shadow .15s; }
.field select { appearance:none; -webkit-appearance:none; padding-right:40px; cursor:pointer; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23171717' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; background-size:18px; }
.field input:hover,.field select:hover,.field textarea:hover { border-color:var(--neutral-500); }
.field input:focus,.field select:focus,.field textarea:focus { border-color:var(--primary-500); box-shadow:0 0 0 3px var(--primary-50); background:#fff; }
.field input::placeholder,.field textarea::placeholder { color:var(--neutral-400); }
.field textarea { min-height:88px; resize:vertical; }
.field.full { grid-column:1/-1; }
.field-grid { display:grid; grid-template-columns:1fr 1fr; gap:0 16px; }
.rq { color:var(--error-500); font-style:normal; }
.hint { font-size:12px; line-height:16px; color:var(--neutral-500); margin-top:6px; }
.muted { color:var(--neutral-500); font-size:12px; line-height:16px; }
.check { display:flex; gap:8px; align-items:center; font-size:14px; color:var(--neutral-700); }
.field-section { grid-column:1/-1; margin:20px 0 12px; padding-top:20px; border-top:1px solid var(--neutral-200); }
.field-section:first-child { margin-top:0; padding-top:0; border-top:0; }
.field-section span { display:block; font-size:12px; line-height:16px; color:var(--neutral-500); margin-top:4px; }
.lfields .field-section { margin:0; }

/* Dropzone / upload */
.dropzone { border:1.5px dashed var(--primary-100); border-radius:var(--r-xl); background:var(--primary-50); display:flex; align-items:center; justify-content:center; text-align:center; height:180px; min-height:0; cursor:pointer; color:var(--neutral-500); position:relative; overflow:hidden; margin:0; transition:border-color .15s, background .15s; }
.dropzone:hover,.dropzone:focus-visible { border-color:var(--primary-500); background:#f3f4fb; outline:none; }
.dropzone img { position:absolute; inset:0; width:100%; height:100%; object-fit:contain; padding:12px; z-index:1; }
.dropzone.fit-cover img { object-fit:cover; padding:0; }
.dropzone.fit-contain img { object-fit:contain; padding:12px; background:#fff; }
.dz-in { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; width:100%; padding:14px; position:relative; z-index:2; pointer-events:none; }
.dz-in b { color:var(--neutral-800); font-size:14px; line-height:20px; font-weight:600; }
.dz-in small { color:var(--neutral-500); font-size:12px; line-height:16px; }
.dz-upload-btn { margin-top:4px; pointer-events:none; }
.dropzone.has .dz-in { opacity:0; position:absolute; inset:0; background:rgba(5,14,68,.62); color:#fff; transition:opacity .15s; }
.dropzone.has .dz-in b { color:#fff; }
.dropzone.has:hover .dz-in { opacity:1; }
.dropzone.compact .dz-in { gap:4px; padding:6px; }
.dropzone.compact .dz-in b { font-size:12px; }
.dropzone.compact .ic { width:16px; height:16px; }

/* List editor */
.lblock { margin-top:8px; }
.litem { display:flex; gap:16px; align-items:flex-start; padding:16px 0; border-top:1px solid var(--neutral-200); }
.lthumb { width:145px; flex:0 0 145px; }
.lthumb .dropzone { min-height:105px; }
.lfields { flex:1; min-width:0; }
.lfields.two { display:grid; grid-template-columns:1fr 1fr; gap:0 12px; }
.lfields .field { margin-bottom:10px; }
.lctl { display:flex; flex-direction:column; gap:2px; }
.list-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:8px; }
.list-head label { margin:0; }

/* Khusus daftar layanan instalasi */
.lblock[data-list-block="services"] .litem { display:grid; grid-template-columns:168px minmax(0,1fr) auto; gap:16px; align-items:start; padding:20px 0; }
.lblock[data-list-block="services"] .lthumb { width:168px; min-width:0; }
.lblock[data-list-block="services"] .lthumb .dropzone { width:100%; min-height:0; }
.lblock[data-list-block="services"] .lfields { min-width:0; }
.lblock[data-list-block="services"] .lctl { display:flex; flex-direction:column; gap:6px; }

/* Button — Molecules: Primary (blue 500, hover 700), Secondary/alternative, Danger, radius 12, Montserrat label */
.btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border-radius:var(--r-xl); padding:10px 16px; font-family:var(--font-heading); font-size:14px; line-height:20px; font-weight:600; border:1px solid transparent; transition:background .15s, border-color .15s, color .15s; white-space:nowrap; cursor:pointer; text-decoration:none; }
.btn:focus-visible { outline:2px solid var(--primary-300); outline-offset:2px; }
.btn-primary { background:var(--primary-500); color:#fff; }
.btn-primary:hover { background:var(--primary-700); }
.btn-primary:active { background:var(--primary-900); }
.btn-secondary { background:#fff; border-color:var(--primary-500); color:var(--primary-500); }
.btn-secondary:hover { background:var(--primary-50); }
.btn-secondary:active { background:var(--primary-100); }
.btn-accent { background:var(--secondary-500); color:var(--neutral-900); }
.btn-accent:hover { background:var(--secondary-600); }
.btn-danger { background:var(--error-500); color:#fff; }
.btn-danger:hover { background:var(--error-700); }
.btn-sm { padding:6px 12px; font-size:12px; line-height:16px; }
.btn:disabled { background:var(--neutral-200); border-color:var(--neutral-200); color:var(--neutral-400); cursor:not-allowed; }

/* Icons */
.ic { width:18px; height:18px; fill:none; stroke:currentColor; stroke-width:1.7; stroke-linecap:round; stroke-linejoin:round; flex-shrink:0; }
.ic.big { width:26px; height:26px; }
.btn .ic { width:16px; height:16px; }
.icon-act { width:32px; height:32px; border:0; background:transparent; border-radius:var(--r-lg); color:var(--neutral-500); display:inline-grid; place-items:center; cursor:pointer; transition:background .15s, color .15s; }
.icon-act:hover { background:var(--primary-50); color:var(--primary-500); }
.icon-act.danger:hover { background:var(--error-50); color:var(--error-500); }
.icon-act:focus-visible { outline:2px solid var(--primary-300); }

/* Badge / status — pill, tint 50 + semantic 500 (teks tetap tampil, bukan hanya warna) */
.status { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:var(--r-full); font-size:12px; line-height:16px; font-weight:600; white-space:nowrap; }
.status:before { content:""; width:6px; height:6px; border-radius:var(--r-full); background:currentColor; }
.s-approved { background:var(--success-50); color:var(--success-700); }
.s-approved:before { background:var(--success-500); }
.s-pending { background:var(--warning-50); color:var(--warning-700); }
.s-pending:before { background:var(--warning-500); }
.s-neutral { background:var(--neutral-100); color:var(--neutral-600); }
.s-neutral:before { background:var(--neutral-400); }

/* Empty state */
.q-empty { display:grid; place-items:center; gap:4px; text-align:center; padding:24px; margin-top:12px; border:1px dashed var(--neutral-300); border-radius:var(--r-xl); background:var(--neutral-50); color:var(--neutral-500); font-size:14px; line-height:20px; }
.sect-title { font-family:var(--font-heading); font-size:16px; line-height:21px; font-weight:600; margin:8px 0 12px; color:var(--neutral-900); }

/* Partner & media */
.prow { display:flex; align-items:center; gap:16px; padding:12px 0; border-bottom:1px solid var(--neutral-200); }
.prow:last-child { border:0; }
.prow .plogo { width:120px; height:34px; object-fit:contain; object-position:left; }
.prow .pinfo { flex:1; min-width:0; }
.prow .pinfo b { font-size:14px; font-weight:600; color:var(--neutral-900); }
.prow .cell-sub { font-size:12px; color:var(--neutral-500); margin-top:2px; }
.prow.off .plogo { opacity:.35; filter:grayscale(1); }
.partner-strip { display:flex; flex-wrap:wrap; align-items:center; justify-content:center; gap:24px 48px; padding:24px 20px; background:var(--neutral-50); border-radius:var(--r-xl); }
.partner-strip img { height:30px; max-width:130px; width:auto; object-fit:contain; filter:grayscale(1); opacity:.7; }
.partner-grid { list-style:none; margin:0; padding:0; display:grid; grid-template-columns:repeat(auto-fill,minmax(130px,1fr)); gap:12px; }
.partner-grid li { height:76px; display:grid; place-items:center; border:1px solid var(--neutral-200); border-radius:var(--r-xl); background:#fff; padding:10px; }
.partner-grid img { max-height:44px; max-width:100%; width:auto; object-fit:contain; }
.mgrid { display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:20px 16px; }
.mitem img { width:100%; aspect-ratio:4/3; object-fit:cover; border-radius:var(--r-xl); background:var(--neutral-100); display:block; }
.mitem img.logo { object-fit:contain; padding:16px; background:#fff; border:1px solid var(--neutral-200); }
.mitem b { display:block; font-size:12px; line-height:16px; font-weight:600; color:var(--neutral-800); margin-top:8px; }
.mitem span { font-size:12px; line-height:16px; color:var(--neutral-500); }
.sel-icon { display:flex; align-items:center; gap:12px; }
.sel-icon select { flex:1; min-width:0; }
.icon-prev { width:40px; height:40px; flex:none; }
.icon-prev svg { width:100%; height:100%; display:block; }

/* Toast — elemen ini berada DI LUAR .cms-content, sehingga variabel --neutral-900 dkk
   tidak tersedia di sini. Gunakan warna literal agar latar tidak menjadi transparan. */
.toast { position:fixed; right:24px; bottom:24px; display:none; max-width:min(480px, calc(100vw - 48px)); background-color:#171717; color:#fff; padding:12px 16px; border-radius:12px; box-shadow:0 10px 15px -3px rgb(0 0 0 / .2), 0 4px 6px -4px rgb(0 0 0 / .2); font-family:'Inter',ui-sans-serif,system-ui,sans-serif; font-size:14px; line-height:20px; font-weight:500; overflow-wrap:anywhere; z-index:9999; cursor:pointer; }
.toast.show { display:block; animation:cms-toast-in .2s ease-out; }
.toast-success { background-color:#008236; }
.toast-error { background-color:#c10007; }
@keyframes cms-toast-in { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }

/* Modal tambah item list */
.cms-modal { position:fixed; inset:0; width:min(720px, calc(100% - 32px)); max-width:none; max-height:calc(100dvh - 32px); margin:auto; padding:0; overflow:hidden; background:#fff; color:var(--neutral-900); border:1px solid var(--neutral-200); border-radius:16px; box-shadow:0 20px 48px rgb(0 0 0 / .22); }
.cms-modal:not([open]) { display:none; }
.cms-modal::backdrop { background:rgb(23 23 23 / .52); }
.cms-modal-card { display:flex; flex-direction:column; max-height:inherit; }
.cms-modal-feedback { padding:0 22px 12px; margin:0; font-size:13px; }
.cms-modal-feedback:empty { padding:0; }
.cms-modal-feedback[data-type="error"] { color:#b91c1c; }
.cms-modal-head { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:18px 22px; border-bottom:1px solid var(--neutral-200); }
.cms-modal-title { font-family:var(--font-heading); font-size:17px; line-height:24px; font-weight:600; color:var(--neutral-900); }
.cms-modal-body { min-height:0; overflow-y:auto; padding:22px; }
.cms-modal-foot { display:flex; justify-content:flex-end; gap:10px; padding:16px 22px; border-top:1px solid var(--neutral-200); background:#fff; }
.cms-modal-body .field-grid { gap:16px; }

.cms-rating {
    display: flex;
    gap: 4px;
}

.cms-rating .cms-rating-choice {
    position: relative;
    display: grid;
    place-items: center;
    width: 40px;
    min-height: 44px;
    margin: 0;
    border-radius: 8px;
    cursor: pointer;
}

.cms-rating .cms-rating-choice:has(input:disabled) {
    cursor: default;
}

.field .cms-rating input[type="radio"] {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    clip-path: inset(50%);
    overflow: hidden;
}

.cms-rating-star {
    color: #ffd900;
    font-size: 28px;
    line-height: 1;
}

.cms-rating-choice:has(input:checked) ~ .cms-rating-choice .cms-rating-star {
    color: #cbd5e1;
}

.cms-rating:not(:has(input:checked)) .cms-rating-star {
    color: #cbd5e1;
}

.cms-rating-input:focus-visible + .cms-rating-star {
    outline: 2px solid var(--primary-500, #0d21a1);
    outline-offset: 4px;
    border-radius: 3px;
}

@media(max-width:720px) { .cms-modal-head,.cms-modal-body,.cms-modal-foot,.cms-modal-feedback { padding-left:16px; padding-right:16px; } .cms-modal-feedback:empty { padding:0; } }
@media(max-width:720px) {
    .lblock[data-list-block="services"] .litem { grid-template-columns:1fr; gap:12px; }
    .lblock[data-list-block="services"] .lthumb { width:100%; max-width:240px; }
    .lblock[data-list-block="services"] .lctl { flex-direction:row; }}
@media(max-width:1050px) { .cms-dd { max-width:100%; } }
@media(max-width:720px) { .field-grid { grid-template-columns:1fr; } .litem { flex-wrap:wrap; } .lthumb { width:100%; flex-basis:100%; } .lctl { flex-direction:row; } .panel-head,.panel-body,.panel-foot { padding-left:16px; padding-right:16px; } .toast { left:16px; right:16px; max-width:none; } }

</style>
@endpush

@section('content')
<div class="cms-content">
    <div class="cms-header">
        <div>
            <p class="mb-2 text-xs font-bold text-primary-600">Konten website</p>
            <h1 class="ui-page-title">CMS Company Profile</h1>
            <p class="mt-1.5 max-w-3xl text-xs leading-relaxed text-neutral-500">Kelola teks, gambar, layanan, proyek, sektor pelanggan, testimoni, dan logo partner yang tampil di website company profile. Perubahan baru tampil setelah dipublikasikan.</p>
        </div>
        <div class="cms-actions">
            @if(Route::has('cms.messages.index'))
                <a href="{{ route('cms.messages.index') }}" class="btn btn-secondary">
                    <svg class="ic" aria-hidden="true"><use href="#cms-i-mail"></use></svg>
                    Pesan masuk
                    @if($cmsUnreadMessages > 0)<span class="nbadge" aria-label="{{ $cmsUnreadMessages }} pesan belum dibaca">{{ $cmsUnreadMessages }}</span>@endif
                </a>
            @endif

            {{-- Aksi utama: melihat hasil di website --}}
            <div class="am am-main" data-am>
                <button type="button" class="btn btn-primary" data-am-toggle aria-haspopup="menu" aria-expanded="false">
                    <svg class="ic" aria-hidden="true"><use href="#cms-i-eye"></use></svg>
                    Pratinjau
                    <svg class="ic caret" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="am-menu" role="menu">
                    @if($cmsDraftPreviewUrl)
                        <a role="menuitem" class="am-item" href="{{ $cmsDraftPreviewUrl }}" target="_blank" rel="noopener">
                            <svg class="ic" aria-hidden="true"><use href="#cms-i-eye"></use></svg>
                            <span>
                                <b>Pratinjau Draft @if($cmsDraftPages > 0)<span class="nbadge">{{ $cmsDraftPages }}</span>@endif</b>
                                <small>{{ $cmsDraftPages > 0 ? $cmsDraftPages . ' halaman punya perubahan yang belum dipublikasikan.' : 'Belum ada draft. Menampilkan versi yang sedang tayang.' }}</small>
                            </span>
                        </a>
                    @endif
                    <a role="menuitem" class="am-item" href="{{ $cmsSiteUrl }}/" target="_blank" rel="noopener">
                        <svg class="ic" aria-hidden="true"><use href="#cms-i-globe"></use></svg>
                        <span><b>Buka Website</b><small>Tampilan yang saat ini dilihat pengunjung.</small></span>
                    </a>
                </div>
            </div>

            {{-- Menu lainnya: aksi yang jarang dipakai --}}
            <div class="am" data-am>
                <button type="button" class="btn btn-secondary btn-icon" data-am-toggle aria-haspopup="menu" aria-expanded="false" aria-label="Menu lainnya" title="Menu lainnya">
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/></svg>
                </button>
                <div class="am-menu" role="menu">
                    <a role="menuitem" class="am-item" href="{{ Route::has('cms.trash.index') ? route('cms.trash.index') : url('/cms/trash') }}">
                        <svg class="ic" aria-hidden="true"><use href="#cms-i-trash"></use></svg>
                        <span><b>Sampah CMS</b><small>Pulihkan atau hapus permanen konten yang sudah dihapus.</small></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="cms-layout">
        <aside class="cms-dd" id="cms-dd">
            <div class="cms-dd-label">Pilih halaman konten</div>
            <button type="button" class="cms-dd-btn" id="cms-dd-btn" aria-haspopup="listbox" aria-expanded="false">
                <span class="cms-dd-cur" id="cms-dd-cur">Pilih halaman</span>
                <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
            </button>
            <div class="panel cms-dd-menu" id="cms-dd-menu" role="listbox">
                <div class="cms-tabs" id="cms-tabs"></div>
            </div>
        </aside>
        <section id="cms-editor" style="min-width:0" aria-live="polite"></section>
    </div>
</div>
<div class="toast" id="cms-toast" role="status" aria-live="polite"></div>
@endsection

@push('scripts')
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="cms-i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></symbol>
        <symbol id="cms-i-building" viewBox="0 0 24 24"><path d="M3 10 12 4l9 6v10H3z"/><path d="M8 20v-6h8v6"/></symbol>
        <symbol id="cms-i-eye" viewBox="0 0 24 24"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/></symbol>
        <symbol id="cms-i-inventory" viewBox="0 0 24 24"><path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="m3.5 7.5 8.5 4.5 8.5-4.5M12 12v9"/></symbol>
        <symbol id="cms-i-swap" viewBox="0 0 24 24"><path d="M7 8h12l-3-3M17 16H5l3 3"/></symbol>
        <symbol id="cms-i-order" viewBox="0 0 24 24"><rect x="5" y="4.5" width="14" height="16.5" rx="3"/><path d="m9 14 2 2 4-4"/></symbol>
        <symbol id="cms-i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.4c2 .7 3.5 2.6 3.5 5.6"/></symbol>
        <symbol id="cms-i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4.5 20c0-4 3.4-6.5 7.5-6.5s7.5 2.5 7.5 6.5"/></symbol>
        <symbol id="cms-i-handshake" viewBox="0 0 24 24"><path d="m3 12 4-4 4 2 3-2 4 4v4l-4 4-3-1-2 1-6-5z"/><path d="m8 15 2 2M11 14l2 2"/></symbol>
        <symbol id="cms-i-image" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.7"/><path d="m4 18 5-5 4 4 3-3 4 4"/></symbol>
        <symbol id="cms-i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 8 8 5.5L20 8"/></symbol>
        <symbol id="cms-i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="cms-i-upload" viewBox="0 0 24 24"><path d="M12 16V5m0 0 4 4m-4-4-4 4M5 20h14"/></symbol>
        <symbol id="cms-i-trash" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6.5 7l1 13h9l1-13M10 11v5M14 11v5"/></symbol>
        <symbol id="cms-i-up" viewBox="0 0 24 24"><path d="M12 19V5m-6 6 6-6 6 6"/></symbol>
        <symbol id="cms-i-down" viewBox="0 0 24 24"><path d="M12 5v14m-6-6 6 6 6-6"/></symbol>
    </defs>
</svg>
<script>
(() => {
    'use strict';

    const CMS_PAGES = @json($cmsPageDefinitions);
    const CMS_DATA = Object.assign({}, @json($cmsNormalized));
    let CMS_PARTNERS = @json($cmsPartners);
    const CMS_MEDIA = @json($cmsMedia);
    const CMS_UPDATE_URL = @json($cmsUpdateUrl);
    const CMS_SITE_URL = @json($cmsSiteUrl);
    const CMS_CAN_UPDATE = @json($cmsCanUpdate);
    const CMS_HAS_UPDATE_ROUTE = !!CMS_UPDATE_URL && CMS_CAN_UPDATE;
    const editorPage = @json(request()->route('page'));
    const viewUrl = @json(route('cms.pages.index'));
    const editUrl = {{ Illuminate\Support\Js::from(route('cms.pages.edit', ['page' => '__PAGE__'])) }};
    const cmsPageParam = editorPage || new URLSearchParams(location.search).get('cms_page');
    let cmsCur = CMS_PAGES.some(page => page.k === cmsPageParam) ? cmsPageParam : 'home';

    let cmsIsEditing = false;
    let cmsEditSnapshot = null;
    let cmsModalListKey = null;
    let cmsModalItem = {};

    // Konten kosong dari PHP bisa berupa [] (bukan {}); samakan agar aman di-JSON-kan.
    Object.keys(CMS_DATA).forEach(key => {
        if (!CMS_DATA[key].content || Array.isArray(CMS_DATA[key].content)) CMS_DATA[key].content = {};
    });
    const cmsDraft = JSON.parse(JSON.stringify(CMS_DATA));

    // Gunakan daftar partner dari Draft jika tersedia; jika belum, mulai dari data Published.
    if (Array.isArray(cmsDraft.partners?.content?.partners)) {
        CMS_PARTNERS = cmsDraft.partners.content.partners;
    } else {
        getInitialPartners();
    }

    function getInitialPartners() {
        if (!cmsDraft.partners) cmsDraft.partners = {content:{},status:'Draft'};
        if (!cmsDraft.partners.content || Array.isArray(cmsDraft.partners.content)) cmsDraft.partners.content = {};
        cmsDraft.partners.content.partners = CMS_PARTNERS.map(partner => ({...partner}));
    }

    const $ = (selector, root = document) => root.querySelector(selector);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'
    })[char]);
    const ic = name => `<svg class="ic" aria-hidden="true"><use href="#cms-i-${esc(name)}"></use></svg>`;
    // type: 'success' (hijau) | 'error' (merah) | kosong (gelap). Klik untuk menutup.
    // Token CSRF: dari <meta name="csrf-token"> bila ada, jika tidak dari cookie XSRF-TOKEN (Laravel).
    const csrfHeaders = () => {
        const meta = $('meta[name="csrf-token"]')?.content;
        if (meta) return {'X-CSRF-TOKEN': meta};
        const cookie = document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='));
        return cookie ? {'X-XSRF-TOKEN': decodeURIComponent(cookie.split('=').slice(1).join('='))} : {};
    };
    const toast = (message, type = '') => {
        const feedback = $('.cms-modal[open] .cms-modal-feedback');
        if (feedback) {
            feedback.dataset.type = type;
            feedback.textContent = message;
            return;
        }
        const el = $('#cms-toast');
        if (!el) return;
        el.textContent = message;
        el.className = 'toast' + (type ? ` toast-${type}` : '');
        void el.offsetWidth; // mulai ulang animasi bila toast muncul beruntun
        el.classList.add('show');
        clearTimeout(window.__cmsToastTimer);
        window.__cmsToastTimer = setTimeout(() => el.classList.remove('show'), type === 'error' ? 8000 : 3500);
        el.onclick = () => el.classList.remove('show');
    };
    const statusBadge = (status, hasDraft = false) => {
        const published = String(status).toLowerCase() === 'published';

        if (published && hasDraft) {
            return `<span class="status s-pending">Draft belum dipublikasikan</span>`;
        }

        return published
            ? `<span class="status s-approved">Published</span>`
            : `<span class="status s-pending">Draft</span>`;
    };
    const pageDot = key => {
        const data = CMS_DATA[key];
        const live = (data?.status || 'Draft') === 'Published';
        return `<i class="sdot ${live && !data?.has_draft ? 'published' : ''}" title="${esc(live ? (data?.has_draft ? 'Published · ada draft' : 'Published') : 'Draft')}"></i>`;
    };

    /* ------------------------------------------------------------------
     | Opsi bersama
     ------------------------------------------------------------------ */
    // Tombol di website hanya menuju section pada halaman yang sama (anchor).
    const LINK_OPTS = [
        {v:'#kontak',l:'Hubungi kami (formulir kontak)'}, {v:'#produk',l:'Produk & layanan'},
        {v:'#tentang',l:'Tentang perusahaan'}, {v:'#visi',l:'Visi & misi'}, {v:'#proyek',l:'Proyek terbaru'},
        {v:'#pelanggan',l:'Sektor pelanggan'}, {v:'#partner',l:'Partner & brand'}, {v:'#testimoni',l:'Testimoni'}
    ];

    // Ikon kartu sektor pelanggan (sama dengan SVG pada company profile).
    const SECTOR_ICONS = {
        bank:      {l:'Perbankan',        svg:'<path d="M10 17l12-6 12 6M12 17v0h20M14 20v9M20 20v9M24 20v9M30 20v9M11 32h22"/>'},
        oilgas:    {l:'Oli & gas',        svg:'<path d="M22 10c5 6 8 10 8 14a8 8 0 0 1-16 0c0-4 3-8 8-14z M22 32c-2 0-3-1.5-3-3"/>'},
        factory:   {l:'Manufaktur',       svg:'<path d="M10 32V20l8 5v-5l8 5v-5l8 5v7z M14 32v-4M22 32v-4M30 32v-4"/>'},
        logistics: {l:'Distribusi',       svg:'<path d="M9 14h16v14H9z M25 19h6l4 5v4H25z"/><circle cx="16" cy="30" r="2.5"/><circle cx="30" cy="30" r="2.5"/>'},
        hospital:  {l:'Rumah sakit',      svg:'<path d="M12 12h20v20H12z M22 17v10M17 22h10"/>'},
        retail:    {l:'Retail',           svg:'<path d="M12 17h20l-1.5 15h-17z M17 17v-2a5 5 0 0 1 10 0v2"/>'},
        education: {l:'Pendidikan',       svg:'<path d="M22 12l13 6-13 6-13-6z M15 21v6c0 2 3.5 4 7 4s7-2 7-4v-6 M35 18v8"/>'},
        general:   {l:'Umum / lainnya',   svg:'<path d="M12 32V14h12v18M24 32V22h8v10M10 32h24"/>'}
    };
    const SECTOR_ICON_OPTS = Object.keys(SECTOR_ICONS).map(k => ({v:k,l:SECTOR_ICONS[k].l}));
    const iconSvg = key => {
        const icon = SECTOR_ICONS[key] || SECTOR_ICONS.general;
        return `<svg viewBox="0 0 44 44" fill="none" aria-hidden="true"><rect width="44" height="44" rx="14" fill="#E7E9F6"/><g stroke="#0D21A1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${icon.svg}</g></svg>`;
    };

    /* ------------------------------------------------------------------
     | Definisi field per halaman — mengikuti section pada company profile.
     |
     | t     : text (default) | textarea | select | image | list | section
     | req   : wajib diisi sebelum publish
     | ph    : placeholder (contoh isi dari company profile)
     | hint  : petunjuk singkat di bawah field
     | max   : batas karakter (text) / jumlah item (list)
     | full  : lebar penuh (default: setengah lebar, textarea selalu penuh)
     | ratio : rasio pratinjau gambar sesuai tampilan di website
     | w     : lebar maksimum pratinjau gambar (px)
     | fit   : cover (dipotong mengikuti kotak) | contain (utuh)
     ------------------------------------------------------------------ */
    const CMS_FIELDS = {
        home: [
            {t:'section',l:'Hero',d:'Judul dan tombol tampil di atas foto latar selebar halaman.'},
            {k:'heroTitle',l:'Judul utama',req:1,full:1,max:90,ph:'Mitra instalasi dan perlengkapan teknologi Anda'},
            {k:'heroSub',t:'textarea',l:'Sub judul',max:240,ph:'Jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, …'},
            {k:'ctaLabel',l:'Teks tombol utama',max:30,ph:'Minta penawaran'},
            {k:'ctaLink',t:'select',l:'Tombol utama menuju',opts:LINK_OPTS,def:'#kontak'},
            {k:'cta2Label',l:'Teks tombol kedua',max:30,ph:'Lihat produk'},
            {k:'cta2Link',t:'select',l:'Tombol kedua menuju',opts:LINK_OPTS,def:'#produk'},
            {k:'heroImg',t:'image',l:'Gambar hero',ratio:'16 / 9',w:560,hint:'Disarankan foto lanskap 16:9. Tepi foto dapat terpotong mengikuti ukuran layar. Jika kosong, website memakai foto bawaan. JPG, PNG, atau WebP · maks. 2 MB.'},
            {k:'heroImgAlt',l:'Deskripsi gambar hero',full:1,max:120,ph:'Gedung perkantoran modern',hint:'Dibaca oleh pembaca layar dan mesin pencari.'},

            {t:'section',l:'Angka perusahaan',d:'Kartu angka yang menempel di bawah hero. Maksimal 4 (2 kolom di ponsel, 4 kolom di desktop).'},
            {k:'stats',t:'list',l:'Daftar angka',add:'Tambah angka',max:4,item:[
                {k:'value',l:'Angka',max:12,ph:'150+'},
                {k:'label',l:'Keterangan',max:40,ph:'Proyek terselesaikan'}
            ]},

            {t:'section',l:'Banner ajakan',d:'Banner penutup sebelum bagian kontak.'},
            {k:'ctaTitle',l:'Judul banner',full:1,max:80,ph:'Butuh instalasi atau perangkat baru?'},
            {k:'ctaSub',t:'textarea',l:'Teks pendukung',max:200,ph:'Ceritakan kebutuhan Anda, tim kami siap menyiapkan penawaran.'},
            {k:'ctaBtnLabel',l:'Teks tombol banner',max:30,ph:'Hubungi kami'},
            {k:'ctaBtnLink',t:'select',l:'Tombol banner menuju',opts:LINK_OPTS,def:'#kontak'},

            {t:'section',l:'Judul tab browser & mesin pencari',d:'Tidak tampil di halaman, tetapi muncul di tab browser dan hasil Google.'},
            {k:'seoTitle',l:'Judul website',full:1,max:70,ph:'PT Meditech Cipta Inovasi'},
            {k:'seoDesc',t:'textarea',l:'Deskripsi website',max:160,hint:'Disarankan 120–160 karakter.',ph:'Jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, …'}
        ],
        about: [
            {t:'section',l:'Teks',d:'Kolom kiri pada bagian “Tentang perusahaan”.'},
            {k:'title',l:'Judul bagian',full:1,max:60,ph:'Tentang perusahaan'},
            {k:'body',t:'textarea',rows:5,l:'Profil perusahaan',req:1,hint:'Cantumkan tanggal berdiri dan bidang usaha di paragraf ini.',ph:'PT Meditech Cipta Inovasi didirikan pada …'},
            {k:'body2',t:'textarea',rows:3,l:'Paragraf kedua (opsional)',ph:'Kami berkomitmen memberikan pelayanan terbaik, …'},
            {k:'quote',t:'textarea',l:'Kutipan (kotak dengan garis kuning)',rows:2,max:160,ph:'Great things are never done by one person. They’re done by a team.'},
            {t:'section',l:'Foto',d:'Kolom kanan.'},
            {k:'img',t:'image',l:'Foto perusahaan',ratio:'4 / 3',w:420,hint:'Rasio 4:3. JPG, PNG, atau WebP · maks. 2 MB.'},
            {k:'imgAlt',l:'Deskripsi foto',full:1,max:120,ph:'Staf tersenyum sambil memeriksa dokumen'}
        ],
        vm: [
            {t:'section',l:'Visi',d:'Tampil dalam tanda kutip pada kartu di sisi kiri.'},
            {k:'visi',t:'textarea',l:'Pernyataan visi',req:1,rows:4,ph:'Menjadi perusahaan yang memiliki integritas, …'},
            {t:'section',l:'Misi',d:'Tampil sebagai daftar bernomor di sisi kanan. Nomor mengikuti urutan di bawah.'},
            {k:'misi',t:'list',l:'Poin misi',add:'Tambah poin misi',item:[{k:'text',t:'textarea',l:'Isi poin misi',req:1,rows:2}]}
        ],
        products: [
            {t:'section',l:'Judul bagian'},
            {k:'title',l:'Judul',full:1,max:60,ph:'Produk & layanan'},
            {k:'intro',t:'textarea',l:'Pengantar',rows:2,ph:'Instalasi jasa untuk fasilitas kesehatan dan perkantoran, …'},

            {t:'section',l:'Instalasi jasa',d:'Deretan kartu bergambar (4 kolom di desktop).'},
            {k:'serviceTag',l:'Label kartu (lencana kuning)',max:30,ph:'Instalasi jasa',hint:'Sama untuk semua kartu instalasi.'},
            {k:'services',t:'list',l:'Daftar layanan instalasi',add:'Tambah layanan instalasi',item:[
                {k:'img',t:'image',l:'Foto',ratio:'16 / 10',hint:'Rasio 16:10'},
                {k:'title',l:'Nama layanan',max:70,ph:'Jaringan gas medis & nurse call'}
            ]},

            {t:'section',l:'Hardware',d:'Kartu daftar kategori perangkat keras. Logo di ticker dikelola melalui Partner & brand.'},
            {k:'hwTitle',l:'Judul blok',max:40,ph:'Hardware'},
            {k:'hardware',t:'list',l:'Kategori hardware',add:'Tambah kategori hardware',item:[
                {k:'title',l:'Nama kategori',full:1,max:50,ph:'Paket hardware'},
                {k:'desc',t:'textarea',l:'Isi / brand',rows:2,ph:'PC, laptop, notebook, dan server (HP, Dell, Lenovo, …).'}
            ]},

            {t:'section',l:'Maintenance',d:'Kartu biru di kanan bawah.'},
            {k:'mtTitle',l:'Judul',max:40,ph:'Maintenance'},
            {k:'mtDesc',t:'textarea',l:'Deskripsi',rows:2,ph:'Layanan perawatan berkala agar perangkat dan instalasi tetap berfungsi optimal.'}
        ],
        projects: [
            {t:'section',l:'Judul bagian'},
            {k:'title',l:'Judul',full:1,max:60,ph:'Proyek terbaru'},
            {k:'intro',t:'textarea',l:'Pengantar',rows:2,ph:'Beberapa pekerjaan yang telah kami selesaikan.'},
            {t:'section',l:'Kartu proyek',d:'Tampil 3 kolom di desktop, urutan mengikuti daftar.'},
            {k:'items',t:'list',l:'Daftar proyek',add:'Tambah proyek',item:[
                {k:'tag',l:'Kategori (lencana kuning)',max:30,ph:'Gas medis & nurse call'},
                {k:'title',l:'Judul proyek',max:70,ph:'Instalasi ruang rawat inap'},
                {k:'meta',l:'Klien · lokasi · tahun',full:1,max:90,ph:'RS Contoh Sehat · Tangerang · 2025',hint:'Pisahkan dengan titik tengah ( · ).'}
            ]}
        ],
        customers: [
            {t:'section',l:'Judul bagian'},
            {k:'title',l:'Judul',full:1,max:60,ph:'Dipercaya berbagai sektor'},
            {k:'intro',t:'textarea',l:'Pengantar',rows:2,ph:'Kami membangun kemitraan yang erat dengan pelanggan …'},
            {t:'section',l:'Kartu sektor',d:'Setiap kartu menampilkan ikon dan nama sektor.'},
            {k:'sectors',t:'list',l:'Daftar sektor pelanggan',add:'Tambah sektor',item:[
                {k:'name',l:'Nama sektor',max:40,ph:'Perbankan'},
                {k:'icon',t:'select',l:'Ikon',opts:SECTOR_ICON_OPTS,def:'general',icons:true}
            ]}
        ],
        partners: [
            {t:'section',l:'Judul bagian'},
            {k:'title',l:'Judul',full:1,max:70,ph:'Brand yang bekerja sama dengan kami'},
            {k:'intro',t:'textarea',l:'Pengantar',rows:2,ph:'Kami memasok perangkat dari brand ternama dan mitra resmi.'}
        ],
        testi: [
            {t:'section',l:'Judul bagian'},
            {k:'title',l:'Judul',full:1,max:60,ph:'Kata pelanggan kami'},
            {t:'section',l:'Kartu testimoni',d:'Tampil 3 kolom di desktop dengan rating sesuai penilaian pelanggan.'},
            {k:'items',t:'list',l:'Testimoni pelanggan',add:'Tambah testimoni',item:[
                {k:'name',l:'Nama',max:60,ph:'Budi Santoso'},
                {k:'role',l:'Jabatan & instansi',max:80,ph:'Manajer Fasilitas, RS Contoh Sehat'},
                {k:'rating', t:'rating', l:'Rating pelanggan', def:'', req:1, full:1},
                {k:'quote',t:'textarea',l:'Kutipan',rows:2,max:220,ph:'Instalasi selesai tepat waktu dan timnya responsif saat ada kendala.'}
            ]}
        ],
        contact: [
            {t:'section',l:'Bagian "Hubungi kami"',d:'Judul di samping formulir pesan.'},
            {k:'title',l:'Judul',max:40,ph:'Hubungi kami'},
            {k:'intro',t:'textarea',l:'Pengantar',rows:2,ph:'Kirim pesan atau datang langsung ke kantor kami.'},

            {t:'section',l:'Informasi kontak',d:'Dipakai di bagian kontak dan di footer.'},
            {k:'address',t:'textarea',l:'Alamat kantor',req:1,rows:3,ph:'Jl. Neo Paloma II Blok S10 No 26 …'},
            {k:'phone',l:'Telepon',req:1,ph:'021 - 8908 - 8898',hint:'Tautan telepon dibuat otomatis dari angka ini.'},
            {k:'email',l:'Email',req:1,type:'email',ph:'info@meditech.co.id',hint:'Juga menjadi tujuan formulir pesan.'},
            {k:'hours',l:'Jam operasional',full:1,ph:'Senin–Jumat, 08.00–17.00 WIB'},

            {t:'section',l:'Footer',d:'Kolom perusahaan dan baris hak cipta di bagian paling bawah.'},
            {k:'companyName',l:'Nama perusahaan',ph:'PT Meditech Cipta Inovasi'},
            {k:'tagline',l:'Tagline',ph:'Motivation Creative Innovation With Technology'},
            {k:'copyright',l:'Teks hak cipta',full:1,ph:'© 2026 PT Meditech Cipta Inovasi'},

            {t:'section',l:'Header (Navbar)',d:'Logo dan nama situs yang tampil di header seluruh halaman.'},
            {k:'siteName',l:'Nama situs (header)',max:40,ph:'MediTech',hint:'Teks yang tampil di sebelah logo di header.'},
            {k:'headerLogo',t:'image',l:'Logo header',ratio:'1 / 1',w:120,hint:'Rasio 1:1 (persegi). JPG, PNG, atau WebP · maks. 2 MB.'},
            {k:'headerLogoAlt',l:'Deskripsi logo header',full:1,max:120,ph:'Logo Meditech'}
        ]
    };

    /* ------------------------------------------------------------------
     | Data & path (path relatif terhadap konten halaman, mis. "stats.0.label")
     ------------------------------------------------------------------ */
    function getPage(key) { return CMS_PAGES.find(page => page.k === key); }
    function getContent(key) {
        if (!cmsDraft[key]) cmsDraft[key] = {content:{},status:'Draft'};
        if (!cmsDraft[key].content || Array.isArray(cmsDraft[key].content)) cmsDraft[key].content = {};
        return cmsDraft[key].content;
    }
    function setAtPath(path, value) {
        const parts = path.split('.');
        let node = getContent(cmsCur);
        for (let i=0;i<parts.length-1;i++) {
            const part = parts[i];
            if (node[part] == null) node[part] = /^\d+$/.test(parts[i+1]) ? [] : {};
            node = node[part];
        }
        node[parts[parts.length-1]] = value;
    }
    function applyDefaults(pageKey) {
        const content = getContent(pageKey);
        (CMS_FIELDS[pageKey]||[]).forEach(field => {
            if (field.def && !content[field.k]) content[field.k] = field.def;
        });
    }

    let cmsPartnerEditingId = null;
    let cmsPartnerEditingIndex = null;
    let cmsPartnerLogoValue = '';

    function openPartnerModal(partner = null, index = null) {
        if (!cmsIsEditing) { toast('Klik Edit terlebih dahulu untuk mengelola partner.', 'error'); return; }
        cmsPartnerEditingIndex = Number.isInteger(index) ? index : null;
        cmsPartnerEditingId = partner?.partner_id ? Number(partner.partner_id) : null;
        cmsPartnerLogoValue = partner?.logo_url || '';
        $('#cms-partner-modal-title').textContent = partner ? 'Edit Partner' : 'Tambah Partner';
        $('#cms-partner-name').value = partner?.partner_name || '';
        $('#cms-partner-website').value = partner?.website_url || '';
        $('#cms-partner-order').value = partner?.display_order ?? (CMS_PARTNERS.length + 1);
        $('#cms-partner-active').value = String(partner?.is_active ?? 1);
        const preview = $('#cms-partner-preview');
        const dropzone = $('#cms-partner-dropzone');
        preview.src = cmsPartnerLogoValue;
        preview.style.display = cmsPartnerLogoValue ? 'block' : 'none';
        dropzone.classList.toggle('has', !!cmsPartnerLogoValue);
        $('#cms-partner-image-label').textContent = cmsPartnerLogoValue ? 'Ganti logo partner' : 'Unggah logo partner';
        $('#cms-partner-logo-file').value = '';
        const modal = $('#cms-partner-modal');
        if (!modal.open) modal.showModal();
        $('#cms-partner-name').focus();
    }

    function closePartnerModal() {
        const modal = $('#cms-partner-modal');
        if (modal?.open) modal.close();
        const feedback = modal?.querySelector('.cms-modal-feedback');
        if (feedback) feedback.textContent = '';
        cmsPartnerEditingId = null;
        cmsPartnerEditingIndex = null;
        cmsPartnerLogoValue = '';
    }

    function savePartner() {
        const name = $('#cms-partner-name').value.trim();
        if (!name) { toast('Nama partner wajib diisi.', 'error'); $('#cms-partner-name').focus(); return; }
        if (!cmsPartnerLogoValue) { toast('Logo partner wajib diunggah.', 'error'); return; }
        if (name.length > 191) { toast('Nama partner maksimal 191 karakter.', 'error'); return; }

        const payload = {
            partner_id:cmsPartnerEditingId,
            partner_name:name,
            website_url:$('#cms-partner-website').value.trim(),
            logo_url:cmsPartnerLogoValue,
            display_order:Number($('#cms-partner-order').value || 0),
            is_active:Number($('#cms-partner-active').value)
        };
        const rows = getContent('partners').partners;

        if (cmsPartnerEditingIndex !== null) {
            rows[cmsPartnerEditingIndex] = {...rows[cmsPartnerEditingIndex],...payload};
        } else {
            rows.push(payload);
        }

        CMS_PARTNERS = rows;
        closePartnerModal();
        renderPage();
        toast('Perubahan partner tersimpan sementara. Klik Simpan Draft atau Publish untuk menerapkannya.', 'success');
    }

    function deletePartner(index) {
        if (!cmsIsEditing) return;

        const rows = getContent('partners').partners;
        const position = Number(index);
        const partner = Array.isArray(rows) && Number.isInteger(position) ? rows[position] : null;
        if (!partner || !window.confirm(
            `Hapus partner “${partner.partner_name}” dari daftar? Website publik akan diperbarui setelah Publish.`
        )) return;

        rows.splice(position, 1);
        CMS_PARTNERS = rows;
        renderPage();
        toast('Partner dihapus dari Draft. Website belum berubah sampai Publish.');
    }

    /* ------------------------------------------------------------------
     | Render field
     ------------------------------------------------------------------ */
    const hintHtml = field => field.hint ? `<div class="hint">${esc(field.hint)}</div>` : '';
    const labelHtml = field => `<label>${esc(field.l)}${field.req?' <i class="rq">*</i>':''}</label>`;

    function mediaField(field, path, value, compact = false) {
        const hasImage = !!value;
        const fit = field.fit === 'contain' ? 'contain' : 'cover';
        const ratio = field.ratio || '4 / 3';
        const maxW = !compact && field.w ? `max-width:${field.w}px;` : '';
        const inner = compact
            ? `<span class="dz-in">${ic('image')}<b>${hasImage?'Ganti':'Pilih foto'}</b></span>`
            : `<span class="dz-in">
                    ${ic('image')}
                    <b>${hasImage?'Gambar sudah diunggah':'Unggah gambar'}</b>
                    <small>${esc(field.hint || 'Format JPG, PNG, WebP · Maks. 2 MB')}</small>
                    <span class="btn btn-primary dz-upload-btn">${ic('upload')} ${hasImage?'Ganti gambar':'Pilih gambar'}</span>
                </span>`;
        return `<div class="field full"><label>${esc(field.l)}</label>
            <label class="dropzone fit-${fit} ${hasImage?'has':''} ${compact?'compact':''}" style="height:auto;aspect-ratio:${ratio};${maxW}" tabindex="0">
                ${hasImage?`<img src="${esc(value)}" alt="Pratinjau ${esc(field.l)}">`:''}
                ${inner}
                <input type="file" accept="image/jpeg,image/png,image/webp" hidden data-cms-image="${esc(path)}">
            </label></div>`;
    }
    function selectField(field, path, value) {
        const current = value || field.def || '';
        const opts = field.opts.slice();
        if (current && !opts.some(opt => opt.v === current)) opts.push({v:current,l:`Kustom: ${current}`});
        const select = `<select data-cms-path="${esc(path)}" ${field.icons?'data-icon-select':''}>${opts.map(opt=>`<option value="${esc(opt.v)}" ${opt.v===current?'selected':''}>${esc(opt.l)}</option>`).join('')}</select>`;
        const body = field.icons ? `<div class="sel-icon"><span class="icon-prev">${iconSvg(current)}</span>${select}</div>` : select;
        return `<div class="field${field.full?' full':''}">${labelHtml(field)}${body}${hintHtml(field)}</div>`;
    }
    function renderField(field, path, value) {
        if (field.t === 'section') return `<div class="field-section"><b>${esc(field.l)}</b>${field.d?`<span>${esc(field.d)}</span>`:''}</div>`;
        if (field.t === 'image') return mediaField(field,path,value,!!field.compact);
        if (field.t === 'select') return selectField(field,path,value);
        if (field.t === 'rating') {
            const rating = /^[1-5]$/.test(String(value ?? '')) ? Number(value) : 0;

            const stars = [1, 2, 3, 4, 5].map(star => `
                <label class="cms-rating-choice">
                    <input
                        type="radio"
                        class="cms-rating-input"
                        name="cms-rating-${esc(path)}"
                        data-cms-path="${esc(path)}"
                        value="${star}"
                        aria-label="${star} dari 5 bintang"
                        ${star === rating ? 'checked' : ''}
                    >
                    <span class="cms-rating-star" aria-hidden="true">★</span>
                </label>
            `).join('');

            return `<div class="field full">
                <span class="field-label">${esc(field.l)}</span>
                <div class="cms-rating" role="radiogroup" aria-label="${esc(field.l)}">
                    ${stars}
                </div>
            </div>`;
        }
        const max = field.max ? ` maxlength="${field.max}"` : '';
        const ph = field.ph ? ` placeholder="${esc(field.ph)}"` : '';
        if (field.t === 'textarea') return `<div class="field full">${labelHtml(field)}<textarea rows="${field.rows || 3}"${max}${ph} data-cms-path="${esc(path)}">${esc(value)}</textarea>${hintHtml(field)}</div>`;
        return `<div class="field${field.full?' full':''}">${labelHtml(field)}<input type="${field.type || 'text'}" value="${esc(value)}"${max}${ph} data-cms-path="${esc(path)}">${hintHtml(field)}</div>`;
    }
    function renderBlock(field, content) {
        if (field.t !== 'list') return renderField(field, field.k, content[field.k]);
        const rows = Array.isArray(content[field.k]) ? content[field.k] : [];
        const imageField = field.item.find(sub => sub.t === 'image');
        const otherFields = field.item.filter(sub => sub !== imageField);
        const atMax = field.max && rows.length >= field.max;
        return `<div class="field full lblock" data-list-block="${esc(field.k)}">
            <div class="list-head"><label>${esc(field.l)}${field.max?` <span class="muted">· ${rows.length}/${field.max}</span>`:''}</label>
                <button type="button" class="btn btn-secondary btn-sm" data-list-add="${esc(field.k)}" ${atMax?'disabled':''}>${ic('plus')}${esc(field.add || 'Tambah item')}</button></div>
            ${rows.map((item,index)=>`<div class="litem">
                ${imageField?`<div class="lthumb">${mediaField({...imageField,compact:true},`${field.k}.${index}.${imageField.k}`,item?.[imageField.k]||'',true)}</div>`:''}
                <div class="lfields ${otherFields.length>1?'two':''}">
                    ${otherFields.map(sub=>renderField(sub,`${field.k}.${index}.${sub.k}`,item?.[sub.k] ?? '')).join('')}
                </div>
                <div class="lctl">
                    <button type="button" class="icon-act" data-list-up="${esc(field.k)}:${index}" title="Naikkan" aria-label="Naikkan">${ic('up')}</button>
                    <button type="button" class="icon-act" data-list-down="${esc(field.k)}:${index}" title="Turunkan" aria-label="Turunkan">${ic('down')}</button>
                    <button type="button" class="icon-act danger" data-list-remove="${esc(field.k)}:${index}" title="Hapus item" aria-label="Hapus item">${ic('trash')}</button>
                </div>
            </div>`).join('') || `<div class="q-empty">Belum ada item. Klik “${esc(field.add || 'Tambah item')}”.</div>`}
        </div>`;
    }

    function renderTabs() {
        $('#cms-tabs').innerHTML = CMS_PAGES.map(page=>{
            const status = CMS_DATA[page.k]?.status || 'Draft';
            return `<button type="button" class="cms-tab ${page.k===cmsCur?'active':''}" data-cms-page="${page.k}" role="option" aria-selected="${page.k===cmsCur?'true':'false'}">${ic(page.icon)}<span>${esc(page.label)}</span>${page.k!=='media'?pageDot(page.k):''}</button>`;
        }).join('');
    }
    function partnersBlock() {
        const active = CMS_PARTNERS.filter(p=>Number(p.is_active)===1);
        return `<div class="field full" style="margin-top:6px">
            <div class="field-section"><b>Logo brand</b><span>Daftar logo yang tampil di website (hanya yang berstatus aktif). Urutan mengikuti display order.</span></div>
            <ul class="partner-grid" style="margin-top:12px">${active.map(p=>p.logo_url?`<li><img src="${esc(p.logo_url)}" alt="${esc(p.partner_name)}"></li>`:`<li class="muted">${esc(p.partner_name)}</li>`).join('') || '<li class="muted" style="grid-column:1/-1;border:0">Belum ada logo yang ditampilkan.</li>'}</ul>
            <div class="sect-title" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:20px"><span>Semua partner <span class="muted">· ${CMS_PARTNERS.length} terdaftar</span></span><button type="button" class="btn btn-primary btn-sm" data-partner-add>${ic('plus')} Tambah Partner</button></div>
            ${CMS_PARTNERS.map((p,index)=>`<div class="prow ${Number(p.is_active)!==1?'off':''}">${p.logo_url?`<img class="plogo" src="${esc(p.logo_url)}" alt="Logo ${esc(p.partner_name)}">`:'<div class="plogo muted">Tanpa logo</div>'}<div class="pinfo"><b>${esc(p.partner_name)}</b><div class="cell-sub">${esc(p.website_url || 'Tanpa website')}</div></div><span class="status ${Number(p.is_active)===1?'s-approved':'s-neutral'}">${Number(p.is_active)===1?'Aktif':'Nonaktif'}</span><div style="display:flex;gap:6px"><button type="button" class="btn btn-secondary btn-sm" data-partner-edit="${index}">Edit</button><button type="button" class="btn btn-danger btn-sm" data-partner-delete="${index}">Hapus</button></div></div>`).join('') || '<div class="q-empty">Belum ada partner pada database.</div>'}
            <p class="muted" style="margin-top:12px">Partner yang dihapus dari Draft akan dipindahkan ke Sampah CMS setelah Publish dan dapat dipulihkan.</p>
            <dialog class="cms-modal" id="cms-partner-modal" aria-labelledby="cms-partner-modal-title"><div class="cms-modal-card"><div class="cms-modal-head"><div class="cms-modal-title" id="cms-partner-modal-title">Tambah Partner</div><button type="button" class="icon-act" data-partner-close aria-label="Tutup">&times;</button></div><div class="cms-modal-body"><div class="field-grid"><div class="field full"><label for="cms-partner-name">Nama partner <i class="rq">*</i></label><input id="cms-partner-name" type="text" maxlength="191" placeholder="Nama brand"></div><div class="field full"><label>Logo partner <i class="rq">*</i></label><label class="dropzone fit-contain" id="cms-partner-dropzone" style="height:auto;aspect-ratio:16/5;max-width:100%"><img id="cms-partner-preview" alt="Pratinjau logo" style="display:none;object-fit:contain"><span class="dz-in"><span>${ic('image')}</span><b id="cms-partner-image-label">Unggah logo partner</b><small>Format JPG, PNG, WebP · Maks. 2 MB</small><span class="btn btn-primary dz-upload-btn">${ic('upload')} Pilih gambar</span></span><input id="cms-partner-logo-file" type="file" accept="image/jpeg,image/png,image/webp" hidden></label></div><div class="field full"><label for="cms-partner-website">Website partner</label><input id="cms-partner-website" type="url" maxlength="500" placeholder="https://example.com"></div><div class="field"><label for="cms-partner-order">Urutan tampilan</label><input id="cms-partner-order" type="number" min="0" value="${CMS_PARTNERS.length+1}"></div><div class="field"><label for="cms-partner-active">Status</label><select id="cms-partner-active"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div></div></div><div class="cms-modal-feedback" role="status"></div><div class="cms-modal-foot"><button type="button" class="btn btn-secondary" data-partner-close>Batal</button><button type="button" class="btn btn-primary" id="cms-partner-save">Simpan Partner</button></div></div></dialog>
        </div>`;
    }
    function renderMedia() {
        $('#cms-editor').innerHTML = `<div class="panel"><div class="panel-head"><div><div class="panel-title">Pustaka media</div><div class="panel-sub">${CMS_MEDIA.length} file media tersimpan. Ganti gambar melalui field pada halaman terkait.</div></div></div><div class="panel-body"><div class="mgrid">
            ${CMS_MEDIA.map(media=>`<div class="mitem">${media.url?`<img src="${esc(media.url)}" alt="${esc(media.alt_text || media.file_name)}" class="${String(media.media_type||'').includes('svg')?'logo':''}">`:'<div class="q-empty">Pratinjau tidak tersedia</div>'}<b>${esc(media.file_name)}</b><span>${esc(media.alt_text || 'Media website')}</span></div>`).join('') || '<div class="q-empty">Pustaka media masih kosong.</div>'}
        </div></div></div>`;
    }

    function hasUnsavedChanges() {
        return cmsIsEditing && JSON.stringify(getContent(cmsCur)) !== JSON.stringify(cmsEditSnapshot);
    }

    function confirmLeavingEditor(event) {
        if (!hasUnsavedChanges()) return;
        event.preventDefault();
        event.returnValue = true;
    }

    function startEdit() {
        // Simpan kondisi konten sebelum mulai diedit
        cmsEditSnapshot = JSON.parse(
            JSON.stringify(getContent(cmsCur))
        );

        cmsIsEditing = true;
        window.addEventListener('beforeunload', confirmLeavingEditor);
        renderPage();
    }

    function discardEditChanges() {
        if (cmsEditSnapshot) {
            cmsDraft[cmsCur].content = JSON.parse(
                JSON.stringify(cmsEditSnapshot)
            );
        }

        if (cmsCur === 'partners') {
            CMS_PARTNERS = getContent('partners').partners || [];
        }

        cmsIsEditing = false;
        cmsEditSnapshot = null;
        window.removeEventListener('beforeunload', confirmLeavingEditor);

        renderPage();
    }

    function cancelEdit() {
        if (hasUnsavedChanges() && !window.confirm(
            'Perubahan yang belum disimpan akan dibuang. Lanjutkan?'
        )) {
            return;
        }

        discardEditChanges();
        location.assign(viewUrl + '?cms_page=' + encodeURIComponent(cmsCur));
    }

    function renderPage() {
        const page = getPage(cmsCur);
        if (!page) return;
        renderTabs();
        const status = CMS_DATA[cmsCur]?.status || 'Draft';
        $('#cms-dd-cur').innerHTML = `${ic(page.icon)}<span>${esc(page.label)}</span>${pageDot(page.k)}`;
        $('#cms-dd').classList.remove('open');
        $('#cms-dd-btn').setAttribute('aria-expanded','false');
        if (cmsCur === 'media') return renderMedia();

        applyDefaults(cmsCur);
        const content = getContent(cmsCur);
        const fields = CMS_FIELDS[cmsCur] || [];
        const updated = CMS_DATA[cmsCur]?.updated_at ? new Date(CMS_DATA[cmsCur].updated_at).toLocaleString('id-ID') : 'belum pernah';
        const editor = fields.map(field=>renderBlock(field,content)).join('') + (cmsCur === 'partners' ? partnersBlock() : '');
        
        const modeLabel = cmsIsEditing
            ? '<span class="status s-pending">Sedang Diedit</span>'
            : '<span class="status s-neutral">Mode Lihat</span>';

        $('#cms-editor').innerHTML = `<div class="panel">
            <div class="panel-head">
                <div>
                    <div class="panel-title">${esc(page.label)}</div>
                    <div class="panel-sub">${esc(page.desc || '')}</div>
                    <div class="panel-sub">
                        Diperbarui ${esc(updated)} · ${esc(CMS_DATA[cmsCur]?.updated_by || 'System')}
                    </div>
                </div>
                <div class="panel-head-r">
                    ${statusBadge(status, !!CMS_DATA[cmsCur]?.has_draft)}
                    ${modeLabel}
                </div>
            </div>

            <div class="panel-body">
                <fieldset class="cms-editor-fieldset" ${cmsIsEditing ? '' : 'disabled'}>
                    <div class="field-grid">
                        ${editor || '<div class="q-empty">Belum ada definisi field untuk halaman ini.</div>'}
                    </div>
                </fieldset>
            </div>

            <div class="panel-foot">
                <span class="muted">
                    ${cmsIsEditing
                        ? 'Anda sedang mengedit konten. Simpan sebagai Draft atau Publish untuk menerapkan perubahan.'
                        : 'Konten sedang ditampilkan dalam mode lihat. Klik Edit untuk melakukan perubahan.'}
                </span>

                <div class="panel-foot-actions">
                    ${cmsIsEditing ? `
                        <button type="button" class="btn btn-secondary" id="cms-cancel">
                            Batal
                        </button>
                        <button type="button" class="btn btn-secondary" id="cms-save"
                            ${CMS_HAS_UPDATE_ROUTE ? '' : 'disabled'}>
                            Simpan Draft
                        </button>
                        <button type="button" class="btn btn-primary" id="cms-publish"
                            ${CMS_HAS_UPDATE_ROUTE ? '' : 'disabled'}>
                            ${ic('upload')}Publish
                        </button>
                    ` : `
                        <button type="button" class="btn btn-primary" id="cms-edit"
                            ${CMS_CAN_UPDATE ? '' : 'disabled title="Anda tidak memiliki izin mengubah konten CMS."'}>
                            Edit
                        </button>
                    `}
                </div>
            </div>

            ${CMS_HAS_UPDATE_ROUTE ? '' : `
                <div style="padding:0 24px 16px">
                    <p class="muted">
                        ${CMS_CAN_UPDATE
                            ? 'Penyimpanan belum aktif karena route <code>cms.pages.update</code> belum terdaftar.'
                            : 'Akun Anda hanya memiliki akses lihat. Hubungi administrator untuk izin mengubah konten CMS.'}
                    </p>
                </div>
            `}
        </div>
        <dialog class="cms-modal" id="cms-add-modal" aria-labelledby="cms-modal-title">
            <div class="cms-modal-card">
                <div class="cms-modal-head">
                    <div class="cms-modal-title" id="cms-modal-title">Tambah item</div>
                    <button type="button" class="icon-act" id="cms-modal-close" aria-label="Tutup">&times;</button>
                </div>
                <div class="cms-modal-body">
                    <div class="field-grid" id="cms-modal-fields"></div>
                </div>
                <div class="cms-modal-feedback" role="status"></div>
                <div class="cms-modal-foot">
                    <button type="button" class="btn btn-secondary" id="cms-modal-cancel">Batal</button>
                    <button type="button" class="btn btn-primary" id="cms-modal-submit">Tambah</button>
                </div>
            </div>
        </dialog>`;
    }

    /* ------------------------------------------------------------------
     | List
     ------------------------------------------------------------------ */
    function listField(listKey) { return (CMS_FIELDS[cmsCur]||[]).find(f=>f.k===listKey && f.t==='list'); }
    function openAddListModal(listKey) {
        const field = listField(listKey);
        if (!field || !cmsIsEditing) return;

        const rows = getContent(cmsCur)[listKey];
        const count = Array.isArray(rows) ? rows.length : 0;
        if (field.max && count >= field.max) {
            toast(`Maksimal ${field.max} item.`, 'error');
            return;
        }

        cmsModalListKey = listKey;
        cmsModalItem = {};
        field.item.forEach(sub => {
            cmsModalItem[sub.k] = sub.def ?? '';
        });

        $('#cms-modal-title').textContent = field.add || `Tambah ${field.l}`;
        $('#cms-modal-fields').innerHTML = field.item
            .map(sub => renderField(sub, `__modal.${sub.k}`, cmsModalItem[sub.k]))
            .join('');
        const modal = $('#cms-add-modal');
        if (!modal.open) modal.showModal();
        const firstInput = $('#cms-modal-fields input:not([type="file"]), #cms-modal-fields textarea, #cms-modal-fields select');
        firstInput?.focus();
    }

    function closeAddListModal() {
        const modal = $('#cms-add-modal');
        if (modal?.open) modal.close();
        const feedback = modal?.querySelector('.cms-modal-feedback');
        if (feedback) feedback.textContent = '';
        cmsModalListKey = null;
        cmsModalItem = {};
    }

    function saveAddListModal() {
        if (!cmsModalListKey) return;
        const field = listField(cmsModalListKey);
        if (!field) return closeAddListModal();

        for (const sub of field.item) {
            if (sub.req && !String(cmsModalItem[sub.k] ?? '').trim()) {
                toast(`Lengkapi “${sub.l}” terlebih dahulu.`, 'error');
                $(`[data-cms-path="__modal.${sub.k}"]`)?.focus();
                return;
            }
        }

        const content = getContent(cmsCur);
        const rows = Array.isArray(content[cmsModalListKey])
            ? content[cmsModalListKey]
            : (content[cmsModalListKey] = []);
        if (field.max && rows.length >= field.max) {
            toast(`Maksimal ${field.max} item.`, 'error');
            closeAddListModal();
            return;
        }

        rows.push(JSON.parse(JSON.stringify(cmsModalItem)));
        closeAddListModal();
        renderPage();
        toast('Item ditambahkan. Klik Simpan Draft atau Publish untuk menyimpan perubahan.');
    }
    function moveListItem(listKey,index,direction) {
        const rows = getContent(cmsCur)[listKey];
        const next = index + direction;
        if (!Array.isArray(rows) || next<0 || next>=rows.length) return;
        [rows[index],rows[next]]=[rows[next],rows[index]];
        renderPage();
    }
    function removeListItem(listKey, index) {
        if (!cmsIsEditing || !Number.isInteger(index)) return;

        const field = CMS_FIELDS[cmsCur]?.find(field => field.k === listKey && field.t === 'list');
        const rows = getContent(cmsCur)[listKey];
        const item = field && Array.isArray(rows) ? rows[index] : null;
        if (!item) return;

        const name = String(item.title || item.name || item.label || '').trim();
        const description = name ? `“${name}”` : `item nomor ${index + 1}`;
        if (!window.confirm(
            `Hapus ${description} dari ${field.l}? Website publik akan diperbarui setelah Publish.`
        )) return;

        rows.splice(index, 1);
        renderPage();
        toast('Item dihapus. Klik Simpan Draft atau Publish untuk menyimpan perubahan.');
    }

    /* ------------------------------------------------------------------
     | Validasi & simpan
     ------------------------------------------------------------------ */
    function validateRequired() {
        const content = getContent(cmsCur);
        for (const field of (CMS_FIELDS[cmsCur]||[])) {
            if (field.t === 'section') continue;
            if (field.t === 'list') {
                const rows = Array.isArray(content[field.k]) ? content[field.k] : [];
                for (let i=0;i<rows.length;i++) {
                    for (const sub of field.item) {
                        if (sub.req && !String(rows[i]?.[sub.k] ?? '').trim()) {
                            toast(`Lengkapi “${sub.l}” pada ${field.l} nomor ${i+1}.`, 'error');
                            $(`[data-cms-path="${field.k}.${i}.${sub.k}"]`)?.focus();
                            return false;
                        }
                    }
                }
                continue;
            }
            if (field.req && !String(content[field.k] ?? '').trim()) {
                toast(`Lengkapi “${field.l}” sebelum publish.`, 'error');
                $(`[data-cms-path="${field.k}"]`)?.focus();
                return false;
            }
        }
        return true;
    }
    async function saveCMS(publish) {
        if (!cmsIsEditing) {
            return toast('Klik Edit terlebih dahulu untuk mengubah konten.', 'error');}
        if (!CMS_HAS_UPDATE_ROUTE) return toast('Route penyimpanan CMS belum tersedia di backend.', 'error');
        const page = getPage(cmsCur);
        const slug = page?.slug;
        if (!slug) return toast('Halaman ini dikelola melalui modul khusus.');
        if (publish) {
            if (!validateRequired()) return;
            if (!window.confirm(
                `Publikasikan perubahan “${page.label}”? Konten website publik akan langsung diperbarui.`
            )) return;
        }

        const buttons = document.querySelectorAll('#cms-save,#cms-publish');
        buttons.forEach(button => button.disabled = true);
        try {
            const response = await fetch(CMS_UPDATE_URL.replace('__SLUG__', encodeURIComponent(slug)), {
                method:'PUT',
                credentials:'same-origin',
                headers:{
                    'Content-Type':'application/json',
                    'Accept':'application/json',
                    'X-Requested-With':'XMLHttpRequest',
                    ...csrfHeaders()
                },
                body:JSON.stringify({content:getContent(cmsCur),status:publish?'Published':'Draft'})
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                // Pesan 422 (validasi) aman ditampilkan; error server (5xx) tidak boleh membocorkan detail teknis.
                const message = response.status === 422 && result.message
                    ? result.message
                    : response.status === 403 ? 'Anda tidak memiliki izin untuk menyimpan konten CMS.'
                    : response.status === 419 ? 'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.'
                    : 'Gagal menyimpan konten. Silakan coba lagi atau hubungi administrator.';
                throw new Error(message);
            }
            window.removeEventListener('beforeunload', confirmLeavingEditor);
            toast(result.message || (publish ? 'Konten dipublikasikan.' : 'Draft tersimpan.'), 'success');
            setTimeout(() => location.assign(viewUrl + '?cms_page=' + encodeURIComponent(cmsCur)), 450);
        } catch (error) {
            toast(error.message || 'Terjadi kesalahan saat menyimpan.', 'error');
            buttons.forEach(button => button.disabled = false);
        }
    }

    /* ------------------------------------------------------------------
     | Event
     ------------------------------------------------------------------ */
    document.addEventListener('click', event => {
        const partnerAdd = event.target.closest('[data-partner-add]');
        if (partnerAdd) { openPartnerModal(); return; }
        const partnerEdit = event.target.closest('[data-partner-edit]');
        if (partnerEdit) { const index = Number(partnerEdit.dataset.partnerEdit); openPartnerModal(CMS_PARTNERS[index], index); return; }
        const partnerDelete = event.target.closest('[data-partner-delete]');
        if (partnerDelete) { deletePartner(partnerDelete.dataset.partnerDelete); return; }
        if (event.target.closest('[data-partner-close]')) { closePartnerModal(); return; }
        if (event.target.closest('#cms-partner-save')) { savePartner(); return; }
        if (event.target.id === 'cms-partner-modal') { closePartnerModal(); return; }
        if (event.target.closest('#cms-modal-close') || event.target.closest('#cms-modal-cancel')) {
            closeAddListModal();
            return;
        }
        if (event.target.closest('#cms-modal-submit')) {
            saveAddListModal();
            return;
        }
        if (event.target.id === 'cms-add-modal') {
            closeAddListModal();
            return;
        }
        if (event.target.closest('#cms-edit')) { location.assign(editUrl.replace('__PAGE__', cmsCur)); return; }
        if (event.target.closest('#cms-cancel')) {cancelEdit(); return;}
        const pageButton = event.target.closest('[data-cms-page]');
        if (pageButton) {
            if (cmsIsEditing) {
                if (hasUnsavedChanges() && !window.confirm(
                    'Perubahan belum disimpan. Tinggalkan halaman dan buang perubahan?'
                )) {
                    return;
                }

                discardEditChanges();
            }

            if (editorPage) {
                location.assign(viewUrl + '?cms_page=' + encodeURIComponent(pageButton.dataset.cmsPage));
                return;
            }
            cmsCur = pageButton.dataset.cmsPage;
            renderPage();
            return;
        }
        if (
            event.target.closest('[data-list-add]') ||
            event.target.closest('[data-list-up]') ||
            event.target.closest('[data-list-down]') ||
            event.target.closest('[data-list-remove]')
        ) {
            if (!cmsIsEditing) return;
        }
        const addButton = event.target.closest('[data-list-add]');
        if (addButton) { openAddListModal(addButton.dataset.listAdd); return; }
        const upButton = event.target.closest('[data-list-up]');
        if (upButton) { const [key,index]=upButton.dataset.listUp.split(':'); moveListItem(key,Number(index),-1); return; }
        const downButton = event.target.closest('[data-list-down]');
        if (downButton) { const [key,index]=downButton.dataset.listDown.split(':'); moveListItem(key,Number(index),1); return; }
        const removeButton = event.target.closest('[data-list-remove]');
        if (removeButton) { const [key,index]=removeButton.dataset.listRemove.split(':'); removeListItem(key,Number(index)); return; }
        if (event.target.closest('#cms-save')) { saveCMS(false); return; }
        if (event.target.closest('#cms-publish')) { saveCMS(true); return; }
        if (event.target.closest('#cms-dd-btn')) {
            const open = $('#cms-dd').classList.toggle('open');
            $('#cms-dd-btn').setAttribute('aria-expanded',String(open));
            return;
        }
        if (!event.target.closest('#cms-dd')) {
            $('#cms-dd')?.classList.remove('open');
            $('#cms-dd-btn')?.setAttribute('aria-expanded','false');
        }
    });
    document.addEventListener('input', event => {
        if (!cmsIsEditing) return;

        const path = event.target.dataset.cmsPath;
        if (!path) return;
        if (path.startsWith('__modal.')) {
            cmsModalItem[path.slice('__modal.'.length)] = event.target.value;
            if (event.target.matches('[data-icon-select]')) {
                const preview = event.target.closest('.sel-icon')?.querySelector('.icon-prev');
                if (preview) preview.innerHTML = iconSvg(event.target.value);
            }
            return;
        }
        setAtPath(path,event.target.value);
        if (event.target.matches('[data-icon-select]')) {
            const preview = event.target.closest('.sel-icon')?.querySelector('.icon-prev');
            if (preview) preview.innerHTML = iconSvg(event.target.value);
        }
    });
    document.addEventListener('change', event => {
        if (!cmsIsEditing) return;

        if (event.target.id === 'cms-partner-logo-file') {
            const file = event.target.files?.[0];
            if (!file) return;
            if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { toast('Format gambar harus JPG, PNG, atau WebP.', 'error'); event.target.value=''; return; }
            if (file.size > 2*1024*1024) { toast('Ukuran gambar maksimal 2 MB.', 'error'); event.target.value=''; return; }
            const reader = new FileReader();
            reader.onload = () => { cmsPartnerLogoValue = reader.result; $('#cms-partner-preview').src = reader.result; $('#cms-partner-preview').style.display = 'block'; $('#cms-partner-dropzone').classList.add('has'); $('#cms-partner-image-label').textContent = 'Ganti logo partner'; };
            reader.readAsDataURL(file);
            return;
        }

        const changedPath = event.target.dataset.cmsPath;
        if (changedPath?.startsWith('__modal.')) {
            cmsModalItem[changedPath.slice('__modal.'.length)] = event.target.value;
        } else if (changedPath) {
            setAtPath(changedPath, event.target.value);
        }

        const input = event.target.closest('input[type="file"][data-cms-image]');
        if (!input) return;
        const file = input.files?.[0];
        if (!file) return;
        if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { toast('Format gambar harus JPG, PNG, atau WebP.', 'error'); input.value=''; return; }
        if (file.size > 2*1024*1024) { toast('Ukuran gambar maksimal 2 MB.', 'error'); input.value=''; return; }
        const reader = new FileReader();
        reader.onload = () => {
            const imagePath = input.dataset.cmsImage;
            if (imagePath.startsWith('__modal.')) {
                cmsModalItem[imagePath.slice('__modal.'.length)] = reader.result;
            } else {
                setAtPath(imagePath,reader.result);
            }
            const wrapper = input.closest('.dropzone');
            let img = wrapper.querySelector('img');
            if (!img) { img=document.createElement('img'); img.alt='Pratinjau gambar'; wrapper.prepend(img); }
            img.src=reader.result;
            wrapper.classList.add('has');
            toast('Gambar siap diunggah. Klik Simpan draft atau Publish.');
        };
        reader.readAsDataURL(file);
    });
    document.addEventListener('cancel', event => {
        if (event.target.id === 'cms-add-modal') {
            event.preventDefault();
            closeAddListModal();
        } else if (event.target.id === 'cms-partner-modal') {
            event.preventDefault();
            closePartnerModal();
        }
    }, true);
    document.addEventListener('keydown', event => {
        if (event.key==='Escape' && !$('.cms-modal[open]')) {
            $('#cms-dd')?.classList.remove('open');
            $('#cms-dd-btn')?.setAttribute('aria-expanded','false');
        }
    });

    function readItemLocation() {
        const params = new URLSearchParams(location.search);
        const kind = params.get('form'), key = params.get('key');
        if (!editorPage || !kind) return;
        if (kind === 'item' && listField(key)) openAddListModal(key);
        if (kind === 'partner' && cmsCur === 'partners') {
            if (key === 'new') openPartnerModal();
            else if (/^\d+$/.test(key) && CMS_PARTNERS[Number(key)]) openPartnerModal(CMS_PARTNERS[Number(key)], Number(key));
        }
    }
    if (editorPage) startEdit(); else renderPage();
    readItemLocation();
})();
</script>
<script>
// Menu aksi di header CMS (Pratinjau, Menu lainnya): buka/tutup, klik di luar, Escape, panah atas/bawah.
(function () {
    const menus = [...document.querySelectorAll('[data-am]')];
    const close = (except) => menus.forEach(m => {
        if (m === except) return;
        m.classList.remove('open');
        m.querySelector('[data-am-toggle]')?.setAttribute('aria-expanded', 'false');
    });
    menus.forEach(menu => {
        const toggle = menu.querySelector('[data-am-toggle]');
        const items = () => [...menu.querySelectorAll('[role="menuitem"]')];
        const setOpen = (open, focusFirst) => {
            close(open ? menu : null);
            menu.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', String(open));
            if (open && focusFirst) items()[0]?.focus();
        };
        toggle.addEventListener('click', () => setOpen(!menu.classList.contains('open')));
        toggle.addEventListener('keydown', e => { if (e.key === 'ArrowDown') { e.preventDefault(); setOpen(true, true); } });
        menu.addEventListener('keydown', e => {
            const list = items(), i = list.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') { e.preventDefault(); list[(i + 1) % list.length]?.focus(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); list[(i - 1 + list.length) % list.length]?.focus(); }
            if (e.key === 'Escape') { setOpen(false); toggle.focus(); }
        });
        menu.addEventListener('click', e => { if (e.target.closest('[role="menuitem"]')) setOpen(false); });
    });
    document.addEventListener('click', e => { if (!e.target.closest('[data-am]')) close(null); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(null); });
})();
</script>
@endpush