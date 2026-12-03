@php
    use App\Services\Cms\CmsContentService;

    // $cms dibagikan oleh View composer (AppServiceProvider). Teks bawaan = isi company profile.
    $contact = $cms['contact'] ?? [];
    $fill = static fn ($value, $default) => is_scalar($value) && trim((string) $value) !== ''
        ? trim((string) $value)
        : $default;

    $siteTitle   = $fill($cms['home']['seoTitle'] ?? null, 'PT Meditech Cipta Inovasi');
    $siteDesc    = $fill($cms['home']['seoDesc'] ?? null, 'Jasa konstruksi dan instalasi, serta perdagangan perlengkapan alat kesehatan, elektrikal, elektronik, mesin kantor, dan komputer.');
    $companyName = $fill($contact['companyName'] ?? null, 'PT Meditech Cipta Inovasi');
    $tagline     = $fill($contact['tagline'] ?? null, 'Motivation Creative Innovation With Technology');
    $address     = $fill($contact['address'] ?? null, 'Jl. Neo Paloma II Blok S10 No 26 Cluster Garden Ville, Desa Ciakar, Kec. Panongan, Kab. Tangerang, Banten.');
    $phone       = $fill($contact['phone'] ?? null, '021 - 8908 - 8898');
    $email       = $fill($contact['email'] ?? null, 'info@meditech.co.id');
    $hours       = $fill($contact['hours'] ?? null, '');
    $siteName    = $fill($contact['siteName'] ?? null, 'MediTech');
    $headerLogo  = $fill($contact['headerLogo'] ?? null, asset('images/meditech-logo.jpg'));
    $headerAlt   = $fill($contact['headerLogoAlt'] ?? null, 'Logo Meditech');
    $copyright   = $fill($contact['copyright'] ?? null, '© ' . date('Y') . ' ' . $companyName);

    $visible = $cms['_visible'] ?? [];
    $navLabels = [
        'about'     => 'Tentang',
        'vm'        => 'Visi & Misi',
        'products'  => 'Produk',
        'projects'  => 'Proyek',
        'customers' => 'Pelanggan',
        'partners'  => 'Partner',
        'testi'     => 'Testimoni',
    ];
    $navItems = collect($navLabels)
        ->filter(fn ($label, $section) => $visible[$section] ?? true)
        ->map(fn ($label, $section) => ['href' => CmsContentService::SECTION_ANCHORS[$section], 'label' => $label]);

    $showHome = $visible['home'] ?? true;
    $showContact = $visible['contact'] ?? true;
    $showFooterMenu = $navItems->isNotEmpty() || $showContact;
    $telHref = CmsContentService::telephoneLink($phone);
    $emailHref = CmsContentService::emailLink($email);
    $isPreview = !empty($isDraftPreview);
@endphp
<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', $siteTitle)</title>
    <meta name="description" content="@yield('meta_description', $siteDesc)">
    @if($isPreview)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Poppins:wght@500;600&display=swap" rel="stylesheet">
    <style>
        html {
            --public-header-offset: {{ $isPreview ? 112 : 72 }}px;
            scroll-padding-top: var(--public-header-offset);
        }
        #mobile-menu {
            max-height: calc(100vh - var(--public-header-offset));
            max-height: calc(100dvh - var(--public-header-offset));
        }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-white font-sans text-base leading-relaxed text-neutral-900 antialiased">
    <a href="#top" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-primary-700 focus:ring-2 focus:ring-primary-500">Lewati ke konten utama</a>
    <header class="sticky top-0 z-20 border-b border-neutral-200 bg-white">
        @if($isPreview)
            <div class="flex h-10 items-center justify-center gap-2 bg-amber-400 px-4 text-center text-sm font-semibold text-amber-950" role="status">
                MODE PRATINJAU - DRAFT
                <span class="hidden font-normal md:inline">· Hanya terlihat oleh pengguna CMS yang berwenang</span>
            </div>
        @endif
        <div class="mx-auto flex h-[68px] max-w-[1180px] items-center justify-between gap-2 px-3 sm:gap-4 sm:px-5">
            <a href="#top" class="flex min-w-0 items-center gap-1.5 sm:gap-2.5">
                <img src="{{ $headerLogo }}" alt="{{ $headerAlt }}" class="h-8 max-w-[42px] shrink-0 object-contain sm:h-[42px] sm:max-w-[56px]" onerror="this.style.display='none'">
                <span class="truncate font-heading text-lg font-semibold text-secondary-600 sm:text-[22px]">
                    @if(preg_match('/^(Medi)(Tech)$/i', $siteName, $logoParts))
                        {{ $logoParts[1] }}<b class="text-primary-500">{{ $logoParts[2] }}</b>
                    @else
                        <span class="text-primary-500">{{ $siteName }}</span>
                    @endif
                </span>
            </a>
            <nav aria-label="Menu utama" class="hidden shrink-0 gap-4 text-sm font-medium text-neutral-600 lg:flex xl:gap-5">
                @foreach($navItems as $item)
                    <a href="{{ $item['href'] }}" class="hover:text-primary-500">{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <div class="flex shrink-0 items-center gap-2">
                @if($showContact)
                    <a href="#kontak" class="inline-block rounded-xl bg-secondary-500 px-3 py-3 font-heading text-sm font-semibold text-neutral-900 transition hover:bg-secondary-300 sm:px-6 sm:text-[15px]">Hubungi kami</a>
                @endif
                @if($navItems->isNotEmpty())
                    <button type="button" id="menu-toggle" class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-neutral-200 text-neutral-900 lg:hidden" aria-controls="mobile-menu" aria-expanded="false" aria-label="Buka menu">
                        <svg id="menu-icon-open" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        <svg id="menu-icon-close" class="hidden h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                @endif
            </div>
        </div>
        @if($navItems->isNotEmpty())
            <nav id="mobile-menu" aria-label="Menu seluler" class="hidden overflow-y-auto border-t border-neutral-200 bg-white lg:hidden">
                <div class="mx-auto flex max-w-[1180px] flex-col px-5 py-2 text-sm font-medium text-neutral-600">
                    @foreach($navItems as $item)
                        <a href="{{ $item['href'] }}" data-menu-link class="border-b border-neutral-200 py-3 last:border-0 hover:text-primary-500">{{ $item['label'] }}</a>
                    @endforeach
                </div>
            </nav>
        @endif
    </header>

    <main id="top" tabindex="-1">
        @unless($showHome)
            <h1 class="sr-only">{{ $companyName }}</h1>
        @endunless
        @yield('content')
    </main>

    <footer class="bg-[#011638] pb-6 pt-14 text-sm text-primary-100">
        <div class="mx-auto max-w-[1180px] px-5">
            <div class="grid gap-10 {{ $showContact ? 'md:grid-cols-[1.4fr_1fr_1.4fr]' : 'md:grid-cols-2' }}">
                <div class="min-w-0 break-words">
                    <h2 class="mb-3.5 font-heading font-semibold text-white">{{ $companyName }}</h2>
                    <p>{{ $tagline }}</p>
                </div>
                @if($showFooterMenu)
                    <nav aria-label="Menu footer">
                        <h2 class="mb-3.5 font-heading font-semibold text-white">Menu</h2>
                        @foreach($navItems as $item)
                            <a href="{{ $item['href'] }}" class="block py-0.5 hover:text-white">{{ $item['label'] }}</a>
                        @endforeach
                        @if($showContact)
                            <a href="#kontak" class="block py-0.5 hover:text-white">Kontak</a>
                        @endif
                    </nav>
                @endif
                @if($showContact)
                    <div class="min-w-0 break-words">
                        <h2 class="mb-3.5 font-heading font-semibold text-white">Kontak</h2>
                        <p>{{ $address }}</p>
                        <p class="mt-2">
                            @if($telHref)
                                <a href="{{ $telHref }}" class="hover:text-white">{{ $phone }}</a>
                            @else
                                <span>{{ $phone }}</span>
                            @endif
                            &middot;
                            @if($emailHref)
                                <a href="{{ $emailHref }}" class="hover:text-white">{{ $email }}</a>
                            @else
                                <span>{{ $email }}</span>
                            @endif
                        </p>
                        @if($hours)
                            <p class="mt-2">{{ $hours }}</p>
                        @endif
                    </div>
                @endif
            </div>
            <div class="mt-9 flex flex-wrap justify-between gap-3 border-t border-white/15 pt-5">
                <span>{{ $copyright }}</span>
                <span>Hak cipta dilindungi</span>
            </div>
        </div>
    </footer>

    <script>
        // Menu seluler: buka/tutup, tutup otomatis saat tautan dipilih atau tombol Escape ditekan.
        (function () {
            var toggle = document.getElementById('menu-toggle');
            var menu = document.getElementById('mobile-menu');
            if (!toggle || !menu) return;
            var iconOpen = document.getElementById('menu-icon-open');
            var iconClose = document.getElementById('menu-icon-close');

            function setOpen(open) {
                menu.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
                iconOpen.classList.toggle('hidden', open);
                iconClose.classList.toggle('hidden', !open);
            }

            toggle.addEventListener('click', function () {
                setOpen(menu.classList.contains('hidden'));
            });
            menu.addEventListener('click', function (event) {
                var link = event.target.closest('[data-menu-link]');
                if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

                var section = document.getElementById(link.hash.slice(1));
                setOpen(false);
                if (section) {
                    section.setAttribute('tabindex', '-1');
                    section.focus({ preventScroll: true });
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !menu.classList.contains('hidden')) {
                    setOpen(false);
                    toggle.focus();
                }
            });
            window.addEventListener('resize', function () {
                if (window.innerWidth >= 1024) setOpen(false);
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
