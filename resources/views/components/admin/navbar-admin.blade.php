<header
    class="sticky top-0 z-20 flex h-[68px] shrink-0 items-center justify-between gap-3 border-b border-[#e8eaf0] bg-white px-[15px] sm:px-[22px] xl:px-[30px]">
    <div class="flex min-w-0 items-center gap-[13px]">
        <label for="sidebar-toggle"
            class="grid h-9 w-9 shrink-0 cursor-pointer place-items-center rounded-lg border border-neutral-200 bg-white text-neutral-500 transition hover:bg-neutral-50 hover:text-primary-500"
            aria-label="Tampilkan atau sembunyikan navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                stroke-linecap="round">
                <path d="M4 6h16M4 12h11M4 18h16" />
            </svg>
        </label>
        <div class="truncate text-xs text-neutral-400">Meditech System <span class="px-[7px]">/</span>
            <strong class="font-semibold text-neutral-700">@yield('page_title', $__env->yieldContent('title', 'Dashboard'))</strong>
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-2 sm:gap-3">

            <form action="{{ route('workspace.search') }}" method="GET"
                class="relative hidden w-[190px] lg:block xl:w-[240px]">
                <svg class="absolute left-[11px] top-1/2 h-[16px] w-[16px] -translate-y-1/2 text-[#a1a1a1]"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <circle cx="10.8" cy="10.8" r="6.8" />
                    <path d="m16 16 4.5 4.5" />
                </svg>
                <input type="search" name="q" value="{{ request('q') }}" required maxlength="120" placeholder="Cari data, transaksi…"
                    aria-label="Cari data"
                    class="h-[36px] w-full rounded-lg border border-[#e5e5e5] bg-[#fafafa] pl-[34px] pr-3 text-[11px] text-[#404040] outline-none transition placeholder:text-[#a1a1a1] focus:border-[#9099d4] focus:bg-white focus:ring-2 focus:ring-[#e7e9f6]">
            </form>


        <details class="relative">
            <summary class="relative grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg border border-neutral-200 bg-white text-neutral-600" aria-label="Notifikasi">
                <svg class="h-4 w-4 fill-none stroke-current [stroke-width:1.7]" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                @if(collect($workspaceAlerts)->contains(fn ($alert) => $alert['count'] > 0))
                    <i class="absolute top-2 right-2 h-2 w-2 rounded-full bg-[#eec643]"></i>
                @endif
            </summary>
            <section class="absolute right-0 z-50 mt-2 w-64 rounded-xl border border-neutral-200 bg-white p-4 text-xs shadow-lg">
                <h2 class="mb-2 font-bold">Notifikasi</h2>
                @forelse(collect($workspaceAlerts)->where('count', '>', 0) as $alert)
                    <a href="{{ $alert['url'] }}" class="block py-2 text-primary-700">{{ $alert['count'] }} {{ $alert['label'] }}</a>
                @empty
                    <p>Tidak ada transaksi yang memerlukan perhatian.</p>
                @endforelse
            </section>
        </details>

        <details class="group relative">
            <summary
                class="flex cursor-pointer list-none items-center gap-2 rounded-lg p-1 transition hover:bg-[#f5f6fb] [&::-webkit-details-marker]:hidden">
                <span class="hidden min-w-[150px] items-center justify-between gap-4 rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-semibold lg:flex">{{ auth()->user()->roles->pluck('role_name')->join(', ') }}
                    <svg class="size-3 fill-none stroke-current"><use href="#i-chev"/></svg>
                </span>
                <span
                    class="grid h-[34px] w-[34px] place-items-center rounded-full bg-[#e7e9f6] text-[12px] font-extrabold text-[#0d21a1]">{{ strtoupper(collect(explode(' ', trim(auth()->user()->name ?? 'User')))->filter()->take(2)->map(fn($part) => mb_substr($part, 0, 1))->implode('')) }}</span>
            </summary>
            <div
                class="absolute right-0 top-[calc(100%+10px)] z-50 w-52 overflow-hidden rounded-xl border border-[#e8eaf0] bg-white py-1 shadow-[0_12px_30px_rgba(20,27,55,0.12)]">
                <div class="border-b border-[#f0f1f5] px-4 py-3">
                    <p class="truncate text-[12px] font-bold text-[#262626]">{{ auth()->user()->name }}</p>
                    <p class="mt-1 truncate text-[10px] text-[#737373]">{{ auth()->user()->email }}</p>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="border-t border-[#f0f1f5]"
                    onsubmit="return window.confirm('Apakah kamu yakin ingin keluar dari aplikasi?')">@csrf<button
                        type="submit"
                        class="w-full px-4 py-2.5 text-left text-[12px] font-semibold text-[#b54740] hover:bg-[#fff0ef]">Keluar</button>
                </form>
            </div>
        </details>
    </div>
</header>
