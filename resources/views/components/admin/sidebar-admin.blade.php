<aside id="sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-[248px] -translate-x-full flex-col border-r border-neutral-200 bg-white transition-transform duration-200 ease-out peer-checked/sidebar-toggle:translate-x-0 min-[768px]:translate-x-0"
    aria-label="Navigasi utama">
    <a href="{{ route('dashboard') }}"
        class="flex shrink-0 items-center gap-[11px] border-b border-[#f0f1f5] px-5 pt-[22px] pb-[18px] no-underline">
        <img src="{{ asset('images/meditech-logo.jpg') }}" alt="Logo Meditech Cipta Inovasi"
            class="h-[40px] w-[62px] shrink-0 rounded-md object-contain">
        <span class="min-w-0">
            <span class="block font-heading text-[16px] leading-6 font-bold tracking-[-0.5px] text-neutral-900"><span
                    class="text-[#0d21a1]">Medi</span><span class="text-[#eec643]">Tech</span></span>
            <span class="mt-[2px] block text-[11px] font-bold text-neutral-500">Business System</span>
        </span>
    </a>

    @php
        $navigationGroups = [
            [
                'label' => 'Workspace',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'i-dashboard',
                        'permission' => 'dashboard.read',
                        'route' => 'dashboard',
                        'active' => ['dashboard'],
                    ],
                ],
            ],
            [
                'label' => 'Sales & finance',
                'items' => [
                    [
                        'label' => 'Quotation',
                        'icon' => 'i-quotation',
                        'permission' => 'quotations.read',
                        'route' => 'quotations.index',
                        'active' => ['quotations.*'],
                        'count' => $workspaceAlerts['quotations']['count'] ?? null,
                    ],
                    [
                        'label' => 'Customer PO',
                        'icon' => 'i-order',
                        'permission' => 'customer_pos.read',
                        'route' => 'customer-pos.index',
                        'active' => ['customer-pos.*'],
                    ],
                    [
                        'label' => 'Sales Order',
                        'icon' => 'i-order',
                        'permission' => 'sales_orders.read',
                        'route' => 'sales-orders.index',
                        'active' => ['sales-orders.*'],
                    ],
                    [
                        'label' => 'Invoice',
                        'icon' => 'i-invoice',
                        'permission' => 'invoices.read',
                        'route' => 'invoices.index',
                        'active' => ['invoices.*'],
                    ],
                    [
                        'label' => 'Payment',
                        'icon' => 'i-payment',
                        'permission' => 'payments.read',
                        'route' => 'payments.index',
                        'active' => ['payments.*'],
                    ],
                    [
                        'label' => 'Cash Flow',
                        'icon' => 'i-swap',
                        'permission' => 'cash_flow.read',
                        'route' => 'cash-flow.index',
                        'active' => ['cash-flow.*'],
                    ],
                    [
                        'label' => 'Petty Cash',
                        'icon' => 'i-payment',
                        'permission' => 'petty_cash.read',
                        'route' => 'petty-cash.index',
                        'active' => ['petty-cash.*'],
                    ],
                    [
                        'label' => 'Profit',
                        'icon' => 'i-trend',
                        'permission' => 'profit.read',
                        'route' => 'profit.index',
                        'active' => ['profit.*'],
                    ],
                    [
                        'label' => 'Aturan Komisi',
                        'icon' => 'i-users',
                        'permission' => 'commissions.read',
                        'route' => 'commissions.index',
                        'active' => ['commissions.*'],
                    ],
                ],
            ],
            [
                'label' => 'Purchasing',
                'items' => [
                    [
                        'label' => 'Supplier PO',
                        'icon' => 'i-order',
                        'permission' => 'supplier_pos.read',
                        'route' => 'supplier-pos.index',
                        'active' => ['supplier-pos.*'],
                    ],
                ],
            ],
            [
                'label' => 'Warehouse',
                'items' => [
                    [
                        'label' => 'Penerimaan Barang',
                        'icon' => 'i-gin',
                        'permission' => 'inventory.read',
                        'route' => 'goods-receipts.index',
                        'active' => ['goods-receipts.*'],
                    ],
                    [
                        'label' => 'Inventory',
                        'icon' => 'i-inventory',
                        'permission' => 'inventory.read',
                        'route' => 'inventory.index',
                        'active' => ['inventory.*'],
                    ],
                    [
                        'label' => 'Delivery Note',
                        'icon' => 'i-gout',
                        'permission' => 'view-delivery-notes',
                        'route' => 'delivery-notes.index',
                        'active' => ['delivery-notes.*'],
                    ],
                ],
            ],
            [
                'label' => 'Data & Reference',
                'items' => [
                    [
                        'label' => 'Master Data',
                        'icon' => 'i-database',
                        'permission' => 'master_data.read',
                        'access' => 'master-data',
                        'route' => 'master-data.index',
                        'active' => ['master-data.*'],
                    ],
                ],
            ],
            [
                'label' => 'Administration',
                'items' => [
                    [
                        'label' => 'User Management',
                        'icon' => 'i-users',
                        'permission' => 'users.read',
                        'route' => 'admin.users.index',
                        'active' => ['admin.users.*'],
                    ],
                    [
                        'label' => 'Manajemen Role',
                        'icon' => 'i-users',
                        'permission' => 'role_management.read',
                        'route' => 'admin.roles.index',
                        'active' => ['admin.roles.*'],
                    ],
                    [
                        'label' => 'Pengaturan Aplikasi',
                        'icon' => 'i-database',
                        'permission' => 'dashboard.read',
                        'route' => 'app-settings.index',
                        'active' => ['app-settings.*'],
                    ],
                    [
                        'label' => 'CMS Content',
                        'icon' => 'i-cms',
                        'permission' => 'cms.read',
                        'route' => 'cms.pages.index',
                        'active' => ['cms.*'],
                    ],
                    [
                        'label' => 'Audit Log',
                        'icon' => 'i-audit',
                        'permission' => 'audit.read',
                        'route' => 'admin.audit-logs.index',
                        'active' => ['admin.audit-logs.*'],
                    ],
                ],
            ],
            [
                'label' => 'Bantuan',
                'items' => [
                    [
                        'label' => 'Panduan',
                        'icon' => 'i-guide',
                        'access' => 'anyone',
                        'route' => 'guide.index',
                        'active' => ['guide.index'],
                    ],
                ],
            ],
        ];
    @endphp

    <nav class="flex-1 overflow-y-auto px-3 pt-[15px] pb-3 [&::-webkit-scrollbar]:w-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-[#d4d4d4]"
        aria-label="Menu aplikasi">
        @foreach ($navigationGroups as $group)
            @php
                $visibleItems = collect($group['items'])->filter(
                    fn ($item) => match ($item['access'] ?? null) {
                        'master-data' => \App\Support\MasterDataAccess::visible(auth()->user()),
                        'anyone' => auth()->check(),
                        default => auth()->user()?->can($item['permission']),
                    },
                );
            @endphp
            @if ($visibleItems->isNotEmpty())
                @if ($visibleItems->count() > 1)
                    <details name="navigation-group" class="group/nav my-[3px]" @if ($visibleItems->contains(fn ($item) => request()->routeIs(...$item['active']))) open @endif>
                        <summary class="flex cursor-pointer list-none items-center gap-3 rounded-lg px-[11px] py-[11px] text-[13px] font-[650] text-neutral-600 hover:bg-[#f5f6fb] group-open/nav:bg-[#f5f6fb] group-open/nav:text-[#0d21a1]">
                            <svg class="h-[18px] w-[18px] fill-none stroke-current [stroke-width:1.7]" aria-hidden="true"><use href="#{{ $group['label'] === 'Warehouse' ? 'i-inventory' : $group['items'][0]['icon'] }}"/></svg>
                            <span class="flex-1">{{ $group['label'] }}</span>
                            <svg class="h-[15px] w-[15px] fill-none stroke-current transition-transform group-open/nav:rotate-180" aria-hidden="true"><use href="#i-chev"/></svg>
                        </summary>
                        <div class="my-1 mb-2 ml-5 border-l border-[#e8eaf0] pl-[9px]">
                @endif
                @foreach ($visibleItems as $item)
                    @php
                        $isActive = request()->routeIs(...$item['active']);
                        $href = route($item['route']);
                    @endphp
                    <a href="{{ $href }}" {{ $isActive ? 'aria-current=page' : '' }}
                        class="relative mb-[2px] flex items-center rounded-lg py-[10px] {{ $visibleItems->count() > 1 ? 'gap-2 px-2 text-xs' : 'gap-3 px-[11px] text-[13px]' }} transition-colors duration-150 {{ $isActive ? 'bg-[#e7e9f6] font-bold text-[#0d21a1] before:absolute before:-left-3 before:top-[9px] before:bottom-[9px] before:w-[3px] before:rounded-r before:bg-[#eec643]' : 'font-medium text-[#525252] hover:bg-[#f5f6fb] hover:text-[#0d21a1]' }}">
                        <span class="grid h-5 w-5 shrink-0 place-items-center"><svg
                                class="h-[19px] w-[19px] fill-none stroke-current [stroke-width:1.7] [stroke-linecap:round] [stroke-linejoin:round]">
                                <use href="#{{ $item['icon'] }}"></use>
                            </svg></span>
                        <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                        @if (!empty($item['count']))
                            <span
                                class="rounded-[5px] bg-[#eec643] px-[6px] py-[2px] text-[10px] font-extrabold text-[#262626]">{{ $item['count'] }}</span>
                        @endif
                    </a>
                @endforeach
                @if ($visibleItems->count() > 1)
                        </div>
                    </details>
                @endif
            @endif
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-[#f0f1f5] p-[14px]">
        <details class="group/account">
            <summary class="flex cursor-pointer list-none items-center gap-[10px] rounded-lg p-2 hover:bg-[#f5f6fb] [&::-webkit-details-marker]:hidden">
                <span class="grid h-[34px] w-[34px] shrink-0 place-items-center rounded-full bg-[#e7e9f6] text-[12px] font-extrabold text-[#0d21a1]">{{ strtoupper(collect(explode(' ', trim(auth()->user()->name ?? 'User')))->filter()->take(2)->map(fn($part) => mb_substr($part, 0, 1))->implode('')) }}</span>
                <span class="min-w-0 flex-1"><span class="block truncate text-[12px] font-bold text-[#262626]">{{ auth()->user()->name ?? 'Pengguna' }}</span><span class="mt-[2px] block truncate text-[11px] text-[#737373]">{{ auth()->user()?->roles?->pluck('role_name')->join(', ') ?: 'Pengguna' }}</span></span>
                <svg class="h-4 w-4 shrink-0 fill-none stroke-current text-[#a1a1a1] transition-transform group-open/account:rotate-180 [stroke-width:1.7]" aria-hidden="true"><use href="#i-chev"></use></svg>
            </summary>
            <div class="mt-1 overflow-hidden rounded-lg border border-[#e8eaf0] bg-white">
                <p class="truncate px-3 py-2 text-[10px] text-[#737373]">{{ auth()->user()->email }}</p>
                <form action="{{ route('logout') }}" method="POST" onsubmit="return window.confirm('Apakah kamu yakin ingin keluar dari aplikasi?')">
                    @csrf
                    <button type="submit" class="w-full border-t border-[#f0f1f5] px-3 py-2 text-left text-[12px] font-semibold text-[#b54740] hover:bg-[#fff0ef]">Keluar</button>
                </form>
            </div>
        </details>
    </div>
    <script>
        (() => {
            const current = document.querySelector('#sidebar [aria-current="page"]');
            const nav = current?.closest('nav');
            if (!current || !nav) return;
            const top = current.offsetTop;
            const bottom = top + current.offsetHeight;
            if (top < nav.scrollTop) nav.scrollTop = top;
            else if (bottom > nav.scrollTop + nav.clientHeight) nav.scrollTop = bottom - nav.clientHeight;
        })();
    </script>
</aside>
