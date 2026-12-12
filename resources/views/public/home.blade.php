@extends('layouts.public')

@php
    use App\Services\Cms\CmsContentService;

    /*
    |--------------------------------------------------------------------------
    | Company profile — seluruh teks, gambar, dan daftar dibaca dari CMS.
    |--------------------------------------------------------------------------
    | $cms disediakan View composer (AppServiceProvider -> CmsContentService).
    |   - halaman CMS Published     => isi dari database
    |   - halaman belum ada         => teks bawaan di bawah ini
    |   - halaman berstatus Draft   => section disembunyikan (kecuali mode pratinjau)
    | Key $cms: home, about, vm, products, projects, customers, partners, testi, contact.
    */
    $isPreview = !empty($isDraftPreview);
    $visible   = $cms['_visible'] ?? [];
    $show      = fn (string $key) => (bool) ($visible[$key] ?? true);

    // Section punya konten dari CMS? (logo partner & daftar partner bukan "konten halaman")
    $hasContent = fn (string $key) => collect($cms[$key] ?? [])->except(['logos', 'partners'])->isNotEmpty();

    // Nilai kosong yang disimpan untuk teks opsional sengaja menyembunyikan teks tersebut.
    $optionalText = static fn (string $key, string $field, string $default) =>
        trim((string) ($cms[$key][$field] ?? $default));

    // Judul dan label tetap memiliki nilai bawaan agar navigasi dapat dibaca.
    $t = function (string $key, string $field, string $default = '') use ($cms) {
        $value = data_get($cms, "$key.$field");

        return (is_scalar($value) && trim((string) $value) !== '') ? trim((string) $value) : $default;
    };

    // Daftar: bila halaman sudah punya konten dari CMS, daftar CMS dipakai apa adanya
    // (boleh kosong); teks bawaan hanya untuk halaman yang belum pernah diisi.
    $list = function (string $key, string $field, array $default = []) use ($cms, $hasContent) {
        if (!$hasContent($key)) {
            return $default;
        }

        return array_values(array_filter((array) data_get($cms, "$key.$field", []), 'is_array'));
    };

    $visibleAnchors = ['#top'];
    foreach (CmsContentService::SECTION_ANCHORS as $section => $anchor) {
        if ($show($section)) {
            $visibleAnchors[] = $anchor;
        }
    }

    // CTA hanya memakai tujuan yang tersedia.
    $href = static function (string $value) use ($visibleAnchors): string {
        if (str_starts_with($value, '#')) {
            return in_array($value, $visibleAnchors, true) ? $value : '';
        }

        return preg_match('#^(/(?!/)|https?://|mailto:|tel:)#i', $value) ? $value : '';
    };

    // Gambar aman: path relatif aplikasi atau http(s).
    $imgUrl = function (string $key, string $field) use ($cms) {
        $value = trim((string) data_get($cms, "$key.$field", ''));

        return ($value !== '' && preg_match('#^(/(?!/)|https?://)#i', $value)) ? $value : '';
    };

    $paragraphs = fn (string $text) => array_values(array_filter(preg_split('/\R{2,}|\R/', trim($text)) ?: []));

    /* ---------- Teks bawaan (isi company profile) ---------- */
    $dServices = [
        ['img' => '', 'title' => 'Jaringan gas medis & nurse call'],
        ['img' => '', 'title' => 'Mekanikal listrik tegangan rendah'],
        ['img' => '', 'title' => 'Jaringan networking (CCTV, access door, dll)'],
        ['img' => '', 'title' => 'Jaringan telekomunikasi'],
    ];
    $dHardware = [
        ['title' => 'Paket hardware', 'desc' => 'PC, laptop, notebook, dan server (HP, Dell, Lenovo, Asus, Epson, Acer, MSI, dll).'],
        ['title' => 'CCTV', 'desc' => 'Hikvision, Dahua, Uniview, dll.'],
        ['title' => 'Printer', 'desc' => 'HP, Epson, Canon, dll.'],
        ['title' => 'Projector', 'desc' => 'InFocus, Epson, NEC, dll.'],
    ];
    $dMisi = [
        ['text' => 'Menjadi perusahaan yang memiliki integritas, mitra terpercaya, profesional, competitive dengan pelayanan purna jual terbaik.'],
        ['text' => 'Menjalin kerja sama dengan jaminan purna jual.'],
        ['text' => 'Memberikan kualitas pekerjaan sesuai standarisasi pekerjaan.'],
        ['text' => 'Mengedepankan profesionalisme.'],
        ['text' => 'Menjadikan pelanggan sebagai mitra bisnis, yang harus dijaga hubungan baiknya untuk kelangsungan kerja samanya.'],
    ];
    $dSectors = [
        ['name' => 'Perbankan', 'icon' => 'bank'], ['name' => 'Perusahaan oli & gas', 'icon' => 'oilgas'],
        ['name' => 'Manufaktur', 'icon' => 'factory'], ['name' => 'Perusahaan distribusi', 'icon' => 'logistics'],
        ['name' => 'Rumah sakit', 'icon' => 'hospital'], ['name' => 'Retail', 'icon' => 'retail'],
        ['name' => 'Pendidikan', 'icon' => 'education'],
    ];

    /* ---------- Ikon sektor (sama dengan pilihan ikon di CMS) ---------- */
    $sectorIcons = [
        'bank'      => '<path d="M10 17l12-6 12 6M12 17v0h20M14 20v9M20 20v9M24 20v9M30 20v9M11 32h22"/>',
        'oilgas'    => '<path d="M22 10c5 6 8 10 8 14a8 8 0 0 1-16 0c0-4 3-8 8-14z M22 32c-2 0-3-1.5-3-3"/>',
        'factory'   => '<path d="M10 32V20l8 5v-5l8 5v-5l8 5v7z M14 32v-4M22 32v-4M30 32v-4"/>',
        'logistics' => '<path d="M9 14h16v14H9z M25 19h6l4 5v4H25z"/><circle cx="16" cy="30" r="2.5"/><circle cx="30" cy="30" r="2.5"/>',
        'hospital'  => '<path d="M12 12h20v20H12z M22 17v10M17 22h10"/>',
        'retail'    => '<path d="M12 17h20l-1.5 15h-17z M17 17v-2a5 5 0 0 1 10 0v2"/>',
        'education' => '<path d="M22 12l13 6-13 6-13-6z M15 21v6c0 2 3.5 4 7 4s7-2 7-4v-6 M35 18v8"/>',
        'general'   => '<path d="M12 32V18h12v14M24 32V22h8v10M10 32h24"/>',
    ];

    /* ---------- Nilai yang dipakai di banyak tempat ---------- */
    $contactEmail = $t('contact', 'email', 'info@meditech.co.id');
    $contactPhone = $t('contact', 'phone', '021 - 8908 - 8898');
    $contactAddr  = $t('contact', 'address', 'Jl. Neo Paloma II Blok S10 No 26 Cluster Garden Ville, Desa Ciakar, Kec. Panongan, Kab. Tangerang, Banten.');
    $contactHours = $t('contact', 'hours', '');
    $contactTel   = CmsContentService::telephoneLink($contactPhone);
    $contactMail  = CmsContentService::emailLink($contactEmail);

    $heroImg   = $imgUrl('home', 'heroImg');
    $stats     = array_slice(array_values(array_filter(
        $list('home', 'stats'),
        fn (array $row) => filled($row['value'] ?? null) && filled($row['label'] ?? null)
    )), 0, 4);
    $heroCta   = $href($t('home', 'ctaLink', '#kontak'));
    $heroCta2  = $href($t('home', 'cta2Link', '#produk'));
    $bannerSub = $optionalText('home', 'ctaSub', 'Ceritakan kebutuhan Anda, tim kami siap menyiapkan penawaran.');
    $bannerCta = $href($t('home', 'ctaBtnLink', '#kontak'));
    $partnerLogos = $cms['partners']['logos'] ?? [];

    // Kelas mengikuti HTML acuan company profile.
    $btnPrimary = 'public-action inline-flex w-fit shrink-0 items-center justify-center whitespace-nowrap rounded-[12px] bg-secondary-500 px-6 py-3 font-heading text-[15px] font-semibold text-neutral-900 transition hover:bg-secondary-300';
    $btnOutline = 'public-action inline-block rounded-xl bg-white px-6 py-3 font-heading text-[15px] font-semibold text-primary-500 ring-2 ring-inset ring-primary-500 hover:bg-primary-50';
    $h2   = 'font-heading text-3xl font-semibold leading-tight text-primary-500 md:text-4xl lg:text-5xl';
    $lead = 'max-w-[58ch] text-base text-neutral-600 md:text-lg';
    $wrap = 'mx-auto max-w-[1180px] px-5';

    // Latar section selang-seling (putih / abu-abu) hanya untuk section yang benar-benar tampil.
    $bandIndex = 0;
    $band = function () use (&$bandIndex) { return ($bandIndex++ % 2) ? 'bg-neutral-50' : ''; };
@endphp

@push('styles')
    <style>
        .meditech-hero {
            position: relative;
            isolation: isolate;
            display: grid;
            align-items: center;
            min-height: clamp(32rem, 64svh, 44rem);
            overflow: hidden;
            background: #172873;
        }

        .meditech-hero__image,
        .meditech-hero::after {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .meditech-hero__image {
            z-index: -2;
            object-fit: cover;
            object-position: center 52%;
            color: transparent;
        }

        .meditech-hero::after {
            z-index: -1;
            content: "";
            background: linear-gradient(
                90deg,
                rgb(23 40 115 / 96%) 0%,
                rgb(23 40 115 / 87%) 26%,
                rgb(23 40 115 / 58%) 50%,
                rgb(23 40 115 / 20%) 74%,
                transparent 100%
            );
        }

        .meditech-hero__inner,
        .meditech-stats {
            box-sizing: border-box;
            width: min(100% - 2.5rem, 72rem);
            margin-inline: auto;
        }

        .meditech-hero__inner {
            padding-block: 5.5rem;
        }

        .meditech-hero--stats .meditech-hero__inner {
            padding-bottom: 8.25rem;
        }

        .meditech-hero__title {
            max-width: 39rem;
            margin: 0;
            color: #fff;
            font-size: clamp(2.625rem, 4.5vw, 4.375rem);
            font-weight: 600;
            line-height: 1.09;
            letter-spacing: -.043em;
            overflow-wrap: anywhere;
            text-wrap: balance;
        }

        .meditech-hero__copy {
            max-width: 34rem;
            margin: 1.4rem 0 0;
            color: #e7eef8;
            font-size: clamp(1rem, 1.45vw, 1.16rem);
            line-height: 1.65;
            overflow-wrap: anywhere;
        }

        .meditech-hero__actions {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            margin-top: 1.85rem;
        }

        .meditech-hero__action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            max-width: 100%;
            box-sizing: border-box;
            padding: .68rem 1.25rem;
            border: 1px solid rgb(255 255 255 / 60%);
            border-radius: .65rem;
            background: rgb(7 23 46 / 38%);
            color: #fff;
            font-size: .9375rem;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            overflow-wrap: anywhere;
        }

        .meditech-hero__action:hover {
            background: #fff;
            color: #102643;
        }

        .meditech-hero__action--primary {
            border-color: #efc747;
            background: #efc747;
            color: #162237;
        }

        .meditech-hero__action--primary:hover {
            border-color: #ffde74;
            background: #ffde74;
            color: #162237;
        }

        .meditech-hero__action:focus-visible {
            outline: 2px solid #fff;
            outline-offset: 4px;
        }

        .meditech-stats {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: repeat(var(--meditech-stat-count), minmax(0, 1fr));
            gap: 1px;
            margin-block: -3.15rem 0;
            overflow: hidden;
            border: 1px solid #dde6ef;
            border-radius: 1.125rem;
            background: #e1e8f0;
            box-shadow: 0 18px 45px -25px rgb(14 40 75 / 42%);
        }

        .meditech-stats__item {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
            padding: clamp(1rem, 2.2vw, 1.7rem) clamp(.6rem, 1.6vw, 1.35rem);
            background: #fff;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .meditech-stats__label {
            margin-top: .35rem;
            color: #465973;
            font-size: .875rem;
            line-height: 1.35;
        }

        .meditech-stats__value {
            order: -1;
            margin: 0;
            font-size: clamp(1.875rem, 3vw, 2.55rem);
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            line-height: 1.08;
            letter-spacing: -.04em;
        }

        @media (max-width: 650px) {
            .meditech-hero {
                min-height: 0;
            }

            .meditech-hero__image {
                object-position: 62% center;
            }

            .meditech-hero::after {
                background: linear-gradient(
                    0deg,
                    rgb(23 40 115 / 97%) 0%,
                    rgb(23 40 115 / 89%) 38%,
                    rgb(23 40 115 / 56%) 63%,
                    transparent 100%
                );
            }

            .meditech-hero__inner {
                padding-block: clamp(9rem, 32vw, 13rem) 2.75rem;
            }

            .meditech-hero--stats .meditech-hero__inner {
                padding-bottom: 4.75rem;
            }

            .meditech-hero__title {
                font-size: clamp(2rem, 8vw, 3rem);
                text-wrap: initial;
            }

            .meditech-stats {
                grid-template-columns: repeat(min(2, var(--meditech-stat-count)), minmax(0, 1fr));
                margin-top: -1.75rem;
            }

            .meditech-stats__item:last-child:nth-child(3) {
                grid-column: 1 / -1;
            }

        }

        .partner-ticker {
            --partner-tile-width: clamp(12rem, 20vw, 15rem);
            --partner-tile-height: clamp(4.75rem, 9vw, 5.75rem);
            --partner-logo-height: clamp(2.875rem, 5vw, 3.5rem);
        }

        .partner-ticker__track {
            display: flex;
        }

        .partner-ticker__list {
            display: flex;
            flex: 0 0 auto;
            flex-wrap: wrap;
            justify-content: center;
            width: 100%;
            gap: clamp(.5rem, 1.5vw, .875rem);
            padding: .375rem .5rem;
            list-style: none;
        }

        .partner-ticker__list > li {
            flex: 0 1 var(--partner-tile-width);
            min-width: 0;
            height: var(--partner-tile-height);
        }

        .partner-ticker__logo {
            display: block;
            width: 100%;
            max-width: 100%;
            height: var(--partner-logo-height);
            object-fit: contain;
        }

        .partner-ticker__copy {
            display: none;
        }

        @keyframes partner-ticker-scroll {
            to { transform: translateX(-100%); }
        }

        @media (prefers-reduced-motion: no-preference) {
            .partner-ticker[data-ready]:not(:has(:focus-visible)) .partner-ticker__track {
                overflow: hidden;
            }

            .partner-ticker[data-ready]:not(:has(:focus-visible)) .partner-ticker__list {
                display: flex;
                flex-wrap: nowrap;
                justify-content: space-around;
                width: max-content;
                min-width: 100%;
                animation: partner-ticker-scroll var(--partner-ticker-duration, 32s) linear infinite;
            }

            .partner-ticker[data-ready]:not(:has(:focus-visible)) .partner-ticker__list > li {
                flex: 0 0 var(--partner-tile-width);
                width: var(--partner-tile-width);
            }

            .partner-ticker[data-ready]:not(:has(:focus-visible)) .partner-ticker__track:hover .partner-ticker__list {
                animation-play-state: paused;
            }
        }

        .contact-control[aria-invalid="true"] {
            border-color: #e7a2ad;
            background-color: #fffafa;
        }

        .contact-control:focus {
            outline: 2px solid #0d21a1;
            outline-offset: 2px;
        }

        .contact-control[aria-invalid="true"]:focus {
            border-width: 2px;
            border-color: #be123c;
            outline: none;
        }

        .contact-feedback {
            display: flex;
            align-items: flex-start;
            gap: .5rem;
            font-size: .875rem;
            line-height: 1.4;
        }

        .contact-feedback .contact-icon {
            display: none;
        }

        .contact-control[aria-invalid="true"] + .contact-feedback {
            margin-top: .625rem;
            border-radius: .625rem;
            padding: .5rem .625rem;
            color: #9f1239;
            background: #fff5f6;
        }

        .contact-control[aria-invalid="true"] + .contact-feedback .contact-icon,
        .contact-notice .contact-icon {
            display: inline-grid;
        }

        .contact-icon {
            width: 1.25rem;
            height: 1.25rem;
            flex: none;
            place-items: center;
            border: 1px solid currentColor;
            border-radius: 50%;
            font-size: .75rem;
            font-weight: 700;
            line-height: 1;
        }

        .contact-notice {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            border: 1px solid;
            border-radius: .875rem;
            padding: .875rem 1rem;
            font-size: .875rem;
            line-height: 1.5;
        }

        .contact-notice[hidden] {
            display: none;
        }

        .contact-notice:focus-visible {
            outline: 2px solid currentColor;
            outline-offset: 3px;
        }

        .contact-notice--success {
            color: #166534;
            border-color: #bbdfc8;
            background: #f0fdf4;
        }

        .contact-notice--preview {
            color: #854d0e;
            border-color: #f4d597;
            background: #fffbeb;
        }

        .contact-spinner {
            width: 1rem;
            height: 1rem;
            flex: none;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
        }

        @media (prefers-reduced-motion: no-preference) {
            .public-hero-enter:not(:focus-within),
            .public-section-enter:not(:focus-within) {
                animation: public-content-in 360ms ease-out;
            }

            .public-hero-image {
                animation: public-content-in 480ms ease-out;
            }

            .contact-notice--success:not([hidden]) {
                animation: public-content-in 240ms ease-out;
            }

            .contact-submit[aria-busy="true"] .contact-spinner {
                animation: contact-spin 800ms linear infinite;
            }

            .contact-control {
                transition: border-color 160ms ease, background-color 160ms ease, box-shadow 160ms ease;
            }
        }

        @media (hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference) {
            .public-card,
            .public-action {
                transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease;
            }

            .public-card:hover {
                transform: translateY(-2px);
                box-shadow: 0 12px 28px -18px rgb(13 33 161 / 35%);
            }

            .public-action:not(:disabled):hover {
                transform: translateY(-2px);
            }
        }

        @keyframes public-content-in {
            from { opacity: .86; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes contact-spin {
            to { transform: rotate(360deg); }
        }
    </style>
@endpush

@section('content')

    {{-- ===================== HERO + ANGKA PERUSAHAAN ===================== --}}
    @if($show('home'))
        <section class="meditech-hero {{ $stats ? 'meditech-hero--stats' : '' }}" aria-labelledby="meditech-hero-title">
            <img
                src="{{ $heroImg ?: asset('images/meditech-hero.webp') }}"
                alt="{{ $heroImg ? $t('home', 'heroImgAlt') : '' }}"
                class="meditech-hero__image"
                loading="eager"
                fetchpriority="high"
            >
            <div class="meditech-hero__inner">
                <h1 id="meditech-hero-title" class="meditech-hero__title">{{ $t('home', 'heroTitle', 'Mitra instalasi dan perlengkapan teknologi Anda') }}</h1>
                <p class="meditech-hero__copy">{{ $t('home', 'heroSub', 'Jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, elektrikal, elektronik, mesin kantor, dan komputer.') }}</p>
                @if($heroCta || $heroCta2)
                    <div class="meditech-hero__actions">
                        @if($heroCta)
                            <a href="{{ $heroCta }}" class="meditech-hero__action meditech-hero__action--primary">{{ $t('home', 'ctaLabel', 'Minta penawaran') }}</a>
                        @endif
                        @if($heroCta2)
                            <a href="{{ $heroCta2 }}" class="meditech-hero__action">{{ $t('home', 'cta2Label', 'Lihat produk') }}</a>
                        @endif
                    </div>
                @endif
            </div>
        </section>

        @if($stats)
            <dl class="meditech-stats" style="--meditech-stat-count: {{ count($stats) }}">
                @foreach($stats as $stat)
                    <div class="meditech-stats__item">
                        <dt class="meditech-stats__label">{{ $stat['label'] ?? '' }}</dt>
                        <dd class="meditech-stats__value text-primary-500">{{ $stat['value'] ?? '' }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    @endif

    {{-- ===================== TENTANG PERUSAHAAN ===================== --}}
    @if($show('about'))
        @php
            $aboutImg = $imgUrl('about', 'img');
            $aboutBody = $paragraphs($t('about', 'body', 'PT Meditech Cipta Inovasi didirikan pada 2 Juni 2025 sebagai perusahaan yang bergerak di bidang jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, elektrikal, elektronik, mesin kantor, komputer, dan lainnya.'));
            $aboutBody2 = $paragraphs($optionalText('about', 'body2', 'Kami berkomitmen memberikan pelayanan terbaik, dengan ketepatan waktu dan kerja sama untuk melayani semua kebutuhan pelanggan.'));
            $aboutParas = array_merge($aboutBody, $aboutBody2);
            $aboutQuote = $optionalText('about', 'quote', 'Great things are never done by one person. They’re done by a team.');
            // Kartu angka menumpuk ke section ini, jadi butuh ruang atas lebih besar.
            $aboutPad = ($show('home') && count($stats)) ? 'pb-[88px] pt-36' : 'py-[88px]';
        @endphp
        <section id="tentang" class="{{ $aboutPad }}">
            <div class="{{ $wrap }} grid items-center gap-14 {{ $aboutImg ? 'md:grid-cols-2' : '' }}">
                <div data-public-reveal>
                    <h2 class="{{ $h2 }} mb-4">{{ $t('about', 'title', 'Tentang perusahaan') }}</h2>
                    @foreach($aboutParas as $i => $paragraph)
                        <p class="{{ $i === 0 ? $lead : 'mt-3.5 text-neutral-600' }}">{{ $paragraph }}</p>
                    @endforeach
                    @if($aboutQuote !== '')
                        <div class="mt-7 rounded-r-2xl border-l-4 border-secondary-500 bg-secondary-50 px-5 py-4 font-heading font-medium leading-normal text-primary-500">{{ $aboutQuote }}</div>
                    @endif
                </div>
                @if($aboutImg)
                    <img src="{{ $aboutImg }}" alt="{{ $t('about', 'imgAlt', 'Foto perusahaan') }}" class="aspect-[4/3] w-full rounded-[32px] object-cover" loading="lazy">
                @endif
            </div>
        </section>
    @endif

    {{-- ===================== VISI & MISI ===================== --}}
    @if($show('vm'))
        @php
            $visi = $t('vm', 'visi', 'Menjadi perusahaan yang memiliki integritas, mitra terpercaya, profesional, competitive dengan pelayanan purna jual terbaik.');
            $misi = $list('vm', 'misi', $dMisi);
        @endphp
        <section id="visi" class="bg-primary-500 py-[88px] text-white">
            <div class="{{ $wrap }} grid items-start gap-9 md:grid-cols-[.9fr_1.1fr] md:gap-14">
                <div class="rounded-[28px] border-t-4 border-secondary-500 bg-white/10 p-7 md:p-9">
                    <h2 class="font-heading text-3xl font-semibold text-white md:text-4xl lg:text-5xl">Visi</h2>
                    <p class="mt-5 font-heading text-xl font-medium leading-snug md:text-3xl">“{{ $visi }}”</p>
                </div>
                <div>
                    <h2 class="font-heading text-3xl font-semibold text-white md:text-4xl lg:text-5xl">Misi</h2>
                    @if(count($misi))
                        <ol class="mt-5">
                            @foreach($misi as $i => $point)
                                <li class="grid grid-cols-[40px_1fr] items-start gap-4 border-t border-white/20 py-4 {{ $loop->last ? 'border-b' : '' }}">
                                    <b class="grid h-10 w-10 place-items-center rounded-full bg-secondary-500 font-heading font-semibold text-neutral-900">{{ $i + 1 }}</b>
                                    <p class="pt-1.5 text-primary-50">{{ $point['text'] ?? '' }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== PRODUK & LAYANAN ===================== --}}
    @if($show('products'))
        @php
            $services   = $list('products', 'services', $dServices);
            $serviceTag = $optionalText('products', 'serviceTag', 'Instalasi jasa');
            $hardware   = $list('products', 'hardware', $dHardware);
            $mtTitle    = $t('products', 'mtTitle', 'Maintenance');
            $mtDesc     = $optionalText('products', 'mtDesc', 'Layanan perawatan berkala agar perangkat dan instalasi tetap berfungsi optimal.');
        @endphp
        <section id="produk" class="{{ $band() }} py-[88px]">
            <div class="{{ $wrap }}">
                <div class="mb-11 max-w-2xl" data-public-reveal>
                    <h2 class="{{ $h2 }}">{{ $t('products', 'title', 'Produk & layanan') }}</h2>
                    <p class="{{ $lead }} mt-3">{{ $t('products', 'intro', 'Instalasi jasa untuk fasilitas kesehatan dan perkantoran, ditambah perangkat keras dan layanan perawatan.') }}</p>
                </div>

                @if(count($services))
                    <div class="grid items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach($services as $service)
                            <article class="public-card flex h-full flex-col overflow-hidden rounded-[20px] border border-neutral-200 bg-white">
                                @if(!empty($service['img']))
                                    <img src="{{ $service['img'] }}" alt="{{ $service['title'] ?? '' }}" class="aspect-[16/10] w-full flex-none object-cover" loading="lazy">
                                @else
                                    <div class="aspect-[16/10] w-full flex-none bg-primary-50" aria-hidden="true"></div>
                                @endif
                                <div class="flex-1 p-5">
                                    @if($serviceTag !== '')
                                        <span class="mb-2 inline-block rounded-full bg-secondary-500 px-2.5 py-0.5 font-heading text-xs font-semibold text-neutral-900">{{ $serviceTag }}</span>
                                    @endif
                                    <h3 class="font-heading text-xl font-semibold leading-snug text-primary-500">{{ $service['title'] ?? '' }}</h3>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <div class="mt-5 grid items-stretch gap-5 md:grid-cols-[1.2fr_.8fr]">
                    <div class="public-card h-full overflow-hidden rounded-[20px] border border-neutral-200 bg-white p-6 sm:p-7">
                        <h3 class="mb-4 font-heading text-xl font-semibold text-primary-500">{{ $t('products', 'hwTitle', 'Hardware') }}</h3>
                        @if(count($hardware))
                            <dl class="grid gap-3 sm:grid-cols-2">
                                @foreach($hardware as $item)
                                    <div class="min-w-0 rounded-xl bg-neutral-50 px-4 py-3">
                                        <dt class="font-heading text-sm font-semibold text-primary-500">{{ $item['title'] ?? '' }}</dt>
                                        <dd class="text-[15px] leading-relaxed text-neutral-600">{{ $item['desc'] ?? '' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                    <div class="public-card flex h-full flex-col rounded-[20px] border border-neutral-200 bg-primary-50 p-6 sm:p-7">
                        <svg class="mb-3.5 h-12 w-12 flex-none" viewBox="0 0 48 48" fill="none" stroke="#0D21A1" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M30 8a9 9 0 0 0-7 12L9 34l5 5 14-14a9 9 0 0 0 12-7l-6 5-4-1-1-4z"/></svg>
                        <h3 class="font-heading text-2xl font-semibold leading-tight text-primary-500">{{ $mtTitle }}</h3>
                        @if($mtDesc !== '')
                            <p class="mt-2 max-w-prose text-[15px] leading-relaxed text-neutral-600">{{ $mtDesc }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== PROYEK TERBARU ===================== --}}
    @if($show('projects'))
        @php $projects = $list('projects', 'items'); @endphp
        <section id="proyek" class="{{ $band() }} py-[88px]">
            <div class="{{ $wrap }}">
                <div class="mb-11 max-w-2xl" data-public-reveal>
                    <h2 class="{{ $h2 }}">{{ $t('projects', 'title', 'Proyek terbaru') }}</h2>
                    <p class="{{ $lead }} mt-3">{{ $t('projects', 'intro', 'Beberapa pekerjaan yang telah kami selesaikan.') }}</p>
                </div>
                @if(count($projects))
                    <div class="grid gap-5 md:grid-cols-3">
                        @foreach($projects as $project)
                            <div class="overflow-hidden rounded-[20px] border border-neutral-200 bg-white p-6">
                                @if(!empty($project['tag']))
                                    <span class="mb-2 inline-block rounded-full bg-secondary-500 px-2.5 py-0.5 font-heading text-xs font-semibold text-neutral-900">{{ $project['tag'] }}</span>
                                @endif
                                <h3 class="font-heading text-xl font-semibold leading-snug text-primary-500">{{ $project['title'] ?? '' }}</h3>
                                @if(!empty($project['meta']))
                                    <small class="mt-2.5 block text-[13px] text-neutral-600">{{ $project['meta'] }}</small>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ===================== SEKTOR PELANGGAN ===================== --}}
    @if($show('customers'))
        @php $sectors = $list('customers', 'sectors', $dSectors); @endphp
        <section id="pelanggan" class="{{ $band() }} py-[88px]">
            <div class="{{ $wrap }}">
                <div class="mx-auto mb-11 max-w-2xl text-center" data-public-reveal>
                    <h2 class="{{ $h2 }}">{{ $t('customers', 'title', 'Dipercaya berbagai sektor') }}</h2>
                    <p class="{{ $lead }} mx-auto mt-3">{{ $t('customers', 'intro', 'Kami membangun kemitraan yang erat dengan pelanggan dalam mencapai tujuan mereka, terutama di bidang teknologi.') }}</p>
                </div>
                @if(count($sectors))
                    <div class="flex flex-wrap justify-center gap-5">
                        @foreach($sectors as $sector)
                            @php $iconPaths = $sectorIcons[$sector['icon'] ?? ''] ?? $sectorIcons['general']; @endphp
                            <div class="min-w-0 basis-[calc(50%-10px)] rounded-[20px] border border-neutral-200 bg-white px-3 py-5 text-center transition hover:border-secondary-500 hover:shadow-[0_12px_28px_-12px_rgba(13,33,161,.25)] sm:min-w-[200px] sm:basis-[calc(25%-15px)] sm:px-5 sm:py-7">
                                <svg class="mx-auto mb-4 block h-[60px] w-[60px]" viewBox="0 0 44 44" fill="none" aria-hidden="true">
                                    <rect width="44" height="44" rx="14" fill="#e7e9f6"/>
                                    <g stroke="#0D21A1" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">{!! $iconPaths !!}</g>
                                </svg>
                                <h3 class="font-heading text-base font-semibold leading-snug text-primary-500">{{ $sector['name'] ?? '' }}</h3>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ===================== PARTNER & BRAND ===================== --}}
    @if($show('partners') && count($partnerLogos))
        <section id="partner" class="{{ $band() }} py-[88px]">
            <div class="{{ $wrap }}">
                <div class="mx-auto mb-11 max-w-2xl text-center" data-public-reveal>
                    <h2 class="{{ $h2 }}">{{ $t('partners', 'title', 'Brand yang bekerja sama dengan kami') }}</h2>
                    <p class="{{ $lead }} mx-auto mt-3">{{ $t('partners', 'intro', 'Kami memasok perangkat dari brand ternama dan mitra resmi.') }}</p>
                </div>
                <div class="partner-ticker" data-partner-ticker>
                    <div class="partner-ticker__track">
                        <ul class="partner-ticker__list" aria-label="Logo partner">
                            @foreach($partnerLogos as $partner)
                                <li class="grid place-items-center rounded-2xl border border-neutral-200 bg-white">
                                    @if(!empty($partner['url']))
                                        <a href="{{ $partner['url'] }}" target="_blank" rel="noopener noreferrer"
                                           aria-label="Kunjungi {{ $partner['name'] }}"
                                           class="grid h-full w-full place-items-center rounded-2xl px-2 hover:ring-1 hover:ring-inset hover:ring-secondary-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500">
                                            <img src="{{ $partner['logo'] }}" alt="{{ $partner['name'] }}" class="partner-ticker__logo" loading="lazy">
                                        </a>
                                    @else
                                        <img src="{{ $partner['logo'] }}" alt="{{ $partner['name'] }}" class="partner-ticker__logo px-2" loading="lazy">
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== TESTIMONI ===================== --}}
    @if($show('testi'))
        @php $testimonials = $list('testi', 'items'); @endphp
        @if(count($testimonials))
            <section id="testimoni" class="{{ $band() }} py-[88px]">
                <div class="{{ $wrap }}">
                    <div class="mx-auto mb-11 max-w-2xl text-center" data-public-reveal>
                        <h2 class="{{ $h2 }}">{{ $t('testi', 'title', 'Kata pelanggan kami') }}</h2>
                    </div>
                    <div class="grid gap-5 md:grid-cols-3">
                        @foreach($testimonials as $testimonial)
                            @php $rating = CmsContentService::rating($testimonial['rating'] ?? null); @endphp
                            <div class="overflow-hidden rounded-[20px] border border-neutral-200 bg-white p-[26px]">
                                @if($rating !== null)
                                    <svg viewBox="0 0 80 14" width="80" height="14" role="img" aria-label="Rating {{ $rating }} dari 5">
                                        @for($star = 0; $star < 5; $star++)
                                            <path transform="translate({{ $star * 16 }},0)" fill="{{ $star < $rating ? '#EEC643' : '#e5e5e5' }}" d="M7 0l2 5 5 .5-4 3.5 1.2 5L7 11 2.8 14 4 9 0 5.5 5 5z"/>
                                        @endfor
                                    </svg>
                                @endif
                                <p class="mb-4 mt-3 text-[15px] text-neutral-600">“{{ $testimonial['quote'] ?? '' }}”</p>
                                <b class="font-heading text-sm font-semibold text-primary-500">{{ $testimonial['name'] ?? '' }}</b>
                                <small class="block text-[13px] text-neutral-600">{{ $testimonial['role'] ?? '' }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endif

    {{-- ===================== BANNER AJAKAN ===================== --}}
    @if($show('home') && $bannerCta)
        <section aria-label="Ajakan" class="bg-primary-500 py-[88px] text-center text-white">
            <div class="{{ $wrap }}" data-public-reveal>
                <h2 class="mb-3 font-heading text-3xl font-semibold text-white md:text-4xl lg:text-5xl">{{ $t('home', 'ctaTitle', 'Butuh instalasi atau perangkat baru?') }}</h2>
                @if($bannerSub !== '')
                    <p class="mx-auto mb-7 max-w-[58ch] text-base text-primary-100 md:text-lg">{{ $bannerSub }}</p>
                @endif
                <a href="{{ $bannerCta }}" class="{{ $btnPrimary }}">{{ $t('home', 'ctaBtnLabel', 'Hubungi kami') }}</a>
            </div>
        </section>
    @endif

    {{-- ===================== KONTAK ===================== --}}
    @if($show('contact'))
        @php
            $fieldClass = 'contact-control w-full min-w-0 rounded-xl border border-neutral-200 bg-neutral-50 px-3.5 py-3 text-base text-neutral-900 disabled:cursor-not-allowed disabled:opacity-60';
            $contactErrors = $errors->getBag('contact');
        @endphp
        <section id="kontak" class="py-[88px]">
            <div class="{{ $wrap }} grid items-start gap-14 md:grid-cols-2">
                <div>
                    <div data-public-reveal>
                        <h2 class="{{ $h2 }}">{{ $t('contact', 'title', 'Hubungi kami') }}</h2>
                        <p class="{{ $lead }} mt-3">{{ $t('contact', 'intro', 'Kirim pesan atau datang langsung ke kantor kami.') }}</p>
                    </div>
                    <div class="mt-7 grid gap-4 text-neutral-600">
                        <div class="border-l-4 border-secondary-500 pl-3.5"><b class="block font-heading text-sm font-semibold text-primary-500">Alamat</b>{{ $contactAddr }}</div>
                        <div class="border-l-4 border-secondary-500 pl-3.5">
                            <b class="block font-heading text-sm font-semibold text-primary-500">Telepon</b>
                            @if($contactTel)
                                <a href="{{ $contactTel }}" class="hover:text-primary-500">{{ $contactPhone }}</a>
                            @else
                                <span>{{ $contactPhone }}</span>
                            @endif
                        </div>
                        <div class="min-w-0 break-words border-l-4 border-secondary-500 pl-3.5">
                            <b class="block font-heading text-sm font-semibold text-primary-500">Email</b>
                            @if($contactMail)
                                <a href="{{ $contactMail }}" class="hover:text-primary-500">{{ $contactEmail }}</a>
                            @else
                                <span>{{ $contactEmail }}</span>
                            @endif
                        </div>
                        @if($contactHours !== '')
                            <div class="border-l-4 border-secondary-500 pl-3.5"><b class="block font-heading text-sm font-semibold text-primary-500">Jam operasional</b>{{ $contactHours }}</div>
                        @endif
                    </div>
                </div>

                <form id="contact-form" method="POST" action="{{ $isPreview ? '#' : route('contact.send') }}" aria-labelledby="contact-form-title" class="grid min-w-0 gap-5 rounded-3xl border border-neutral-200 bg-white p-5 shadow-sm sm:p-7">
                    @csrf
                    {{-- Honeypot anti-spam: disembunyikan dari pengguna, jangan diisi. --}}
                    <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                        <label>Jangan diisi<input type="text" name="company_website" tabindex="-1" autocomplete="off"></label>
                    </div>
            
                    @if($isPreview)
                        <div class="contact-notice contact-notice--preview">
                            <span aria-hidden="true" class="contact-icon">i</span>
                            <p>Formulir hanya dapat dikirim dari halaman publik.</p>
                        </div>
                    @elseif(session('contact_status'))
                        <div id="contact-success" role="status" tabindex="-1" class="contact-notice contact-notice--success">
                            <span aria-hidden="true" class="contact-icon">✓</span>
                            <div>
                                <p class="font-semibold">Pesan berhasil dikirim</p>
                                <p class="mt-0.5">{{ session('contact_status') }}</p>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="contact-name" class="mb-1.5 block text-sm font-semibold">Nama</label>
                        <input id="contact-name" name="name" required autocomplete="name"
                               value="{{ old('name') }}" @disabled($isPreview) class="{{ $fieldClass }}"
                               aria-describedby="contact-name-error" aria-invalid="{{ $contactErrors->has('name') ? 'true' : 'false' }}"
                               data-max-length="120" data-required-message="Nama wajib diisi.">
                        <div class="contact-feedback">
                            <span aria-hidden="true" class="contact-icon">!</span>
                            <p id="contact-name-error" aria-live="polite" aria-atomic="true">{{ $contactErrors->first('name') }}</p>
                        </div>
                    </div>
                    <div>
                        <label for="contact-email" class="mb-1.5 block text-sm font-semibold">Email</label>
                        <input id="contact-email" type="email" name="email" required autocomplete="email"
                               value="{{ old('email') }}" @disabled($isPreview) class="{{ $fieldClass }}"
                               aria-describedby="contact-email-error contact-email-hint" aria-invalid="{{ $contactErrors->has('email') ? 'true' : 'false' }}"
                               data-max-length="191" data-required-message="Email wajib diisi.">
                        <div class="contact-feedback">
                            <span aria-hidden="true" class="contact-icon">!</span>
                            <p id="contact-email-error" aria-live="polite" aria-atomic="true">{{ $contactErrors->first('email') }}</p>
                        </div>
                        <p id="contact-email-hint" class="mt-1.5 text-sm text-neutral-600">Balasan akan kami kirim ke alamat ini.</p>
                    </div>
                    <div>
                        <label for="contact-message" class="mb-1.5 block text-sm font-semibold">Kebutuhan Anda</label>
                        <textarea id="contact-message" name="message" rows="4" required minlength="10"
                                  @disabled($isPreview) class="{{ $fieldClass }} block resize-y"
                                  aria-describedby="contact-message-error contact-message-hint" aria-invalid="{{ $contactErrors->has('message') ? 'true' : 'false' }}"
                                  data-max-length="3000" data-required-message="Pesan wajib diisi.">{{ old('message') }}</textarea>
                        <div class="contact-feedback">
                            <span aria-hidden="true" class="contact-icon">!</span>
                            <p id="contact-message-error" aria-live="polite" aria-atomic="true">{{ $contactErrors->first('message') }}</p>
                        </div>
                        <p id="contact-message-hint" class="mt-1.5 text-sm text-neutral-600">Tulis sedikitnya 10 karakter agar kami bisa memahami kebutuhan Anda.</p>
                    </div>
                    <button id="contact-submit" type="submit" @disabled($isPreview)
                            class="contact-submit public-action flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl bg-primary-500 px-6 py-3 font-heading text-[15px] font-semibold text-white hover:bg-primary-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500 disabled:cursor-not-allowed disabled:opacity-70">
                        <span class="contact-spinner" aria-hidden="true" hidden></span>
                        <span data-contact-submit-label>Kirim pesan</span>
                    </button>
                </form>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            const ticker = document.querySelector('[data-partner-ticker]');
            if (!ticker) return;

            const list = ticker.querySelector('.partner-ticker__list');
            if (list.children.length < 2) return;

            const copy = list.cloneNode(true);
            copy.classList.add('partner-ticker__copy');
            copy.setAttribute('aria-hidden', 'true');
            copy.removeAttribute('aria-label');
            copy.querySelectorAll('a').forEach(link => link.tabIndex = -1);
            list.after(copy);

            const duration = Math.max(28, list.children.length * 4.4);
            ticker.style.setProperty('--partner-ticker-duration', duration + 's');
            ticker.dataset.ready = '';
        })();

        (function () {
            if (!('IntersectionObserver' in window)
                || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('public-section-enter');
                    observer.unobserve(entry.target);
                });
            }, { threshold: 0.2 });

            document.querySelectorAll('[data-public-reveal]').forEach(function (element) {
                observer.observe(element);
            });
        })();

        (function () {
            const form = document.getElementById('contact-form');
            const button = document.getElementById('contact-submit');
            if (!form || !button || button.disabled) return;

            const fields = Array.from(form.querySelectorAll('[data-required-message]'));
            const success = document.getElementById('contact-success');
            const label = button.querySelector('[data-contact-submit-label]');
            const spinner = button.querySelector('.contact-spinner');
            const buttonLabel = label.textContent;
            form.noValidate = true;

            function setSending(sending) {
                button.disabled = sending;
                button.setAttribute('aria-busy', String(sending));
                label.textContent = sending ? 'Mengirim…' : buttonLabel;
                spinner.hidden = !sending;
            }

            function validateField(field) {
                // Form HTML mengirim baris baru sebagai CRLF, termasuk dari textarea.
                const value = field.value.replace(/\r?\n/g, '\r\n').trim();
                const length = Array.from(value).length;
                const maxLength = Number(field.dataset.maxLength);
                let message = '';

                if (length === 0) {
                    message = field.dataset.requiredMessage;
                } else if (length > maxLength) {
                    const label = field.name === 'message' ? 'Pesan' : field.labels[0].textContent;
                    message = label + ' maksimal ' + maxLength + ' karakter.';
                } else if (field.type === 'email' && field.validity.typeMismatch) {
                    message = 'Format email tidak valid. Contoh: nama@perusahaan.com.';
                } else if (field.minLength > 0 && length < field.minLength) {
                    message = 'Pesan terlalu singkat (minimal ' + field.minLength + ' karakter).';
                }

                const error = document.getElementById(field.id + '-error');
                if (error.textContent !== message) error.textContent = message;
                field.setAttribute('aria-invalid', String(message !== ''));

                return message === '';
            }

            fields.forEach(function (field) {
                field.addEventListener('input', function () {
                    if (success) success.hidden = true;
                    validateField(field);
                });
            });

            form.addEventListener('submit', function (event) {
                if (button.disabled) {
                    event.preventDefault();
                    return;
                }

                const invalidFields = fields.filter(function (field) {
                    return !validateField(field);
                });
                if (invalidFields.length > 0) {
                    event.preventDefault();
                    invalidFields[0].focus();
                    return;
                }

                setSending(true);
            });

            window.addEventListener('pageshow', function (event) {
                if (!event.persisted) return;
                setSending(false);
            });

            if (success) success.focus();
        })();
    </script>
@endpush
