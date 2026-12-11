<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $documentTitle = trim($__env->yieldContent('title'));
        if ($documentTitle === '') {
            $documentTitle = trim($__env->yieldContent('page_title')) ?: 'Dashboard';
        }
    @endphp
    <title>{{ $documentTitle }} | Meditech</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="min-h-screen overflow-x-hidden bg-[#f7f8fb] font-sans text-neutral-800 antialiased">
    <div class="min-h-screen">
        <svg class="absolute h-0 w-0 overflow-hidden" aria-hidden="true" focusable="false"
            xmlns="http://www.w3.org/2000/svg">
            <defs>
                <symbol id="i-gin" viewBox="0 0 24 24">
          <path d="M4 15v4h16v-4M12 4v11m0 0-4-4m4 4 4-4" />
        </symbol>
                <symbol id="i-gout" viewBox="0 0 24 24">
          <path d="M4 15v4h16v-4M12 15V4m0 0-4 4m4-4 4 4" />
        </symbol>
                <symbol id="i-dashboard" viewBox="0 0 24 24">
                    <rect fill="currentColor" fill-opacity=".14" height="10" rx="2.5" width="8" x="3"
                        y="3"></rect>
                    <rect height="6" rx="2.5" width="8" x="13" y="3"></rect>
                    <rect fill="currentColor" fill-opacity=".14" height="10" rx="2.5" width="8" x="13"
                        y="11"></rect>
                    <rect height="6" rx="2.5" width="8" x="3" y="15"></rect>
                </symbol>
                <symbol id="i-quotation" viewBox="0 0 24 24">
                    <path d="M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" fill="currentColor"
                        fill-opacity=".14"></path>
                    <path d="M14 3v5h5M8 13h8M8 17h5"></path>
                </symbol>
                <symbol id="i-order" viewBox="0 0 24 24">
                    <rect fill="currentColor" fill-opacity=".14" height="16.5" rx="3" width="14" x="5"
                        y="4.5"></rect>
                    <rect fill="#fff" height="4" rx="1.5" width="7" x="8.5" y="2.5"></rect>
                    <path d="m9 14 2 2 4-4"></path>
                </symbol>
                <symbol id="i-invoice" viewBox="0 0 24 24">
                    <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z" fill="currentColor" fill-opacity=".14"></path>
                    <path d="M9 8h6M9 12h6"></path>
                </symbol>
                <symbol id="i-payment" viewBox="0 0 24 24">
                    <rect fill="currentColor" fill-opacity=".14" height="14" rx="3" width="18" x="3"
                        y="5"></rect>
                    <path d="M3 10h18M7 15h3"></path>
                </symbol>
                <symbol id="i-swap" viewBox="0 0 24 24">
                    <path d="M7 8h12l-3-3M17 16H5l3 3"></path>
                </symbol>
                <symbol id="i-inventory" viewBox="0 0 24 24">
                    <path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z" fill="currentColor" fill-opacity=".14"></path>
                    <path d="m3.5 7.5 8.5 4.5 8.5-4.5M12 12v9"></path>
                </symbol>
                <symbol id="i-database" viewBox="0 0 24 24">
                    <ellipse cx="12" cy="6" fill="currentColor" fill-opacity=".14" rx="8"
                        ry="3"></ellipse>
                    <path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"></path>
                </symbol>
                <symbol id="i-users" viewBox="0 0 24 24">
                    <circle cx="9" cy="8" fill="currentColor" fill-opacity=".14" r="3.5"></circle>
                    <path
                        d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.4c2 .7 3.5 2.6 3.5 5.6">
                    </path>
                </symbol>
                <symbol id="i-cms" viewBox="0 0 24 24">
                    <rect fill="currentColor" fill-opacity=".14" height="16" rx="3" width="18" x="3"
                        y="4"></rect>
                    <path d="M3 9h18"></path>
                    <circle cx="8" cy="14.5" r="1.5"></circle>
                    <path d="m11 18 3-3.5 3 3.5"></path>
                </symbol>
                <symbol id="i-audit" viewBox="0 0 24 24">
                    <path d="M12 3 4.5 6v5.5c0 4.4 3 8 7.5 9.5 4.5-1.5 7.5-5.1 7.5-9.5V6z" fill="currentColor"
                        fill-opacity=".14"></path>
                    <path d="m9 12 2.2 2.2L15.5 10"></path>
                </symbol>
                <symbol id="i-trend" viewBox="0 0 24 24">
                    <path d="M3 17 9 11l4 4 8-9"></path>
                    <path d="M15 6h6v6"></path>
                </symbol>
                <symbol id="i-guide" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M9.5 9a2.5 2.5 0 0 1 4.2 1.8c0 1.2-1.2 1.7-1.7 2.2-.3.3-.5.7-.5 1.2V15"></path>
                    <path d="M12 18h.01"></path>
                </symbol>
                <symbol id="i-chev" viewBox="0 0 24 24">
                    <path d="m6 9 6 6 6-6"></path>
                </symbol>
                <symbol id="i-plus" viewBox="0 0 24 24">
                    <path d="M12 5v14M5 12h14"></path>
                </symbol>
                <symbol id="i-search" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="6.5"></circle>
                    <path d="m16 16 4.5 4.5"></path>
                </symbol>
                <symbol id="i-download" viewBox="0 0 24 24">
                    <path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14"></path>
                </symbol>
                <symbol id="i-user" viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4" fill="currentColor" fill-opacity=".14"></circle>
                    <path d="M4.5 20c0-4 3.4-6.5 7.5-6.5s7.5 2.5 7.5 6.5"></path>
                </symbol>
                <symbol id="i-handshake" viewBox="0 0 24 24">
                    <path d="m3 12 4-4 4 2 3-2 4 4v4l-4 4-3-1-2 1-6-5z" fill="currentColor" fill-opacity=".14">
                    </path>
                    <path d="m8 15 2 2M11 14l2 2"></path>
                </symbol>
                <symbol id="i-tag" viewBox="0 0 24 24">
                    <path d="M3 12V4h8l10 10-8 8z" fill="currentColor" fill-opacity=".14"></path>
                    <circle cx="7.5" cy="8.5" r="1.3"></circle>
                </symbol>
                <symbol id="i-building" viewBox="0 0 24 24">
                    <path d="M3 10 12 4l9 6v10H3z" fill="currentColor" fill-opacity=".14"></path>
                    <path d="M8 20v-6h8v6"></path>
                </symbol>
                <symbol id="i-bank" viewBox="0 0 24 24">
                    <path d="M3 9.5 12 4l9 5.5M5 10v7M9.5 10v7M14.5 10v7M19 10v7M3 20h18"></path>
                </symbol>
                <symbol id="i-edit" viewBox="0 0 24 24">
                    <path d="M4 20h4L19 9a2.1 2.1 0 0 0-4-4L4 16z" fill="currentColor" fill-opacity=".14"></path>
                    <path d="m13.5 6.5 4 4"></path>
                </symbol>
                <symbol id="i-trash" viewBox="0 0 24 24">
                    <path d="M4 7h16M9 7V4h6v3M6.5 7l1 13h9l1-13M10 11v5M14 11v5"></path>
                </symbol>
                <symbol id="i-power" viewBox="0 0 24 24">
                    <path d="M12 3v8M6.5 6.5a8 8 0 1 0 11 0"></path>
                </symbol>
                <symbol id="i-check" viewBox="0 0 24 24">
                    <path d="m5 12.5 4.5 4.5L19 7.5"></path>
                </symbol>
            </defs>
        </svg>
        {{-- Input, sidebar, konten, dan overlay berada dalam satu level agar peer selector Tailwind bekerja. --}}
        <input id="sidebar-toggle" type="checkbox" class="peer/sidebar-toggle sr-only" aria-label="Toggle navigasi">
        <x-admin.sidebar-admin />
        <div class="flex min-h-screen min-w-0 flex-col min-[768px]:ml-[248px]">
            <x-admin.navbar-admin />
            <main
                class="mx-auto w-full max-w-[1600px] min-w-0 flex-1 px-[14px] pb-10 pt-[22px] sm:px-[22px] sm:pt-[27px] xl:px-[30px]">
                @if (session('info'))
                    <div role="status"
                        class="mb-4 rounded-lg border border-[#f7e5a9] bg-[#fdf9ec] px-4 py-3 text-[12px] font-medium text-[#836d25]">
                        {{ session('info') }}</div>
                @endif
                @if (session('success'))
                    <div role="status"
                        class="mb-4 flex items-start gap-3 rounded-lg border border-[#bfe5cf] bg-[#eaf7f0] px-4 py-3 text-[12px] font-medium text-[#16805d]">
                        <span>{{ session('success') }}</span></div>
                @endif
                @if (session('error') || session('error_access'))
                    <div role="alert"
                        class="mb-4 flex items-start gap-3 rounded-lg border border-[#f2c8c5] bg-[#fff0ef] px-4 py-3 text-[12px] font-medium text-[#b54740]">
                        <span>{{ session('error') ?? session('error_access') }}</span></div>
                @endif
                @if ($errors->any())
                    <div role="alert"
                        class="mb-4 rounded-lg border border-[#f2c8c5] bg-[#fff0ef] px-4 py-3 text-[11px] leading-relaxed text-[#b54740]">
                        <p class="font-bold">Periksa kembali data yang dimasukkan.</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
        <label for="sidebar-toggle"
            class="fixed inset-0 z-30 hidden cursor-pointer bg-[#111827]/40 peer-checked/sidebar-toggle:block min-[768px]:hidden"
            aria-label="Tutup navigasi"></label>
    </div>
    <dialog id="action-denied-dialog" class="ui-dialog max-w-md">
        <div class="px-5 py-5">
            <h2 class="text-[15px] font-bold text-neutral-900">Aksi tidak tersedia</h2>
            <p id="action-denied-message" class="mt-2 text-[12px] leading-relaxed text-neutral-600"></p>
            <div class="mt-4 flex justify-end">
                <button type="button" class="rounded-lg bg-neutral-100 px-4 py-2 text-[12px] font-semibold" data-action-denied-close>Mengerti</button>
            </div>
        </div>
    </dialog>
    <script>
        (() => {
            const dialog = document.getElementById('action-denied-dialog');
            const message = document.getElementById('action-denied-message');
            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-action-denied]');
                if (!button || !dialog) return;
                event.preventDefault();
                message.textContent = button.getAttribute('data-action-denied') || 'Kamu tidak dapat melakukan aksi ini.';
                dialog.showModal();
            });
            dialog?.querySelector('[data-action-denied-close]')?.addEventListener('click', () => dialog.close());

            const normalizeMoney = (value) => {
                const text = String(value ?? '').trim().replace(/[^\d.,]/g, '');
                if (text === '') return '';
                if (text.includes(',')) {
                    const [whole, fraction = ''] = text.split(',');
                    return `${whole.replace(/\./g, '')},${fraction.replace(/\D/g, '').slice(0, 2)}`;
                }
                const parts = text.split('.');
                if (parts.length > 1 && parts.at(-1).length !== 3) {
                    const fraction = parts.pop().slice(0, 2);
                    return `${parts.join('')},${fraction}`;
                }
                return parts.join('');
            };
            const formatMoney = (value) => {
                const cleaned = normalizeMoney(value);
                if (cleaned === '') return '';
                const [whole, fraction] = cleaned.split(',');
                const grouped = (whole.replace(/^0+(?=\d)/, '') || '0').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return fraction !== undefined ? `${grouped},${fraction}` : grouped;
            };
            const plainMoney = (value) => normalizeMoney(value).replace(',', '.');
            document.querySelectorAll('[data-money]').forEach((input) => { input.value = formatMoney(input.value); });
            document.addEventListener('input', (event) => {
                if (event.target.matches?.('[data-money]')) event.target.value = formatMoney(event.target.value);
            });
            document.addEventListener('submit', (event) => {
                event.target.querySelectorAll?.('[data-money]')?.forEach((input) => { input.value = plainMoney(input.value); });
            }, true);
        })();
    </script>
    @stack('scripts')
</body>

</html>
