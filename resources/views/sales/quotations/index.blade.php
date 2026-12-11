@extends('admin.layouts.layout')
@section('page_title', 'Quotation')
@section('page_breadcrumb', 'Sales & finance')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="mb-2 text-xs font-bold text-primary-600">Sales workspace</p>
            <h1 class="ui-page-title">Quotation</h1>
            <p class="mt-1.5 max-w-3xl text-xs leading-relaxed text-neutral-500">Kelola penawaran, proses persetujuan, dan dokumen yang akan diteruskan menjadi Sales Order.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('quotations.trash') }}" class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50">Sampah</a>
            <a href="{{ route('quotations.create') }}" class="ui-create-action inline-flex items-center justify-center gap-2 rounded-lg bg-primary-700 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-800"><svg class="h-4 w-4 fill-none stroke-current" aria-hidden="true"><use href="#i-plus"></use></svg><span>Buat Quotation</span></a>
        </div>
    </div>

    @if(session('quotation_recovery_success'))
        <div role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">
            {{ session('quotation_recovery_success') }}
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([
            ['Total Quotation', $summary['total']],
            ['Draft', $summary['draft']],
            ['Pending Approval', $summary['pending']],
            ['Approved', $summary['approved']],
        ] as $stat)
            <div class="rounded-xl border border-neutral-200 bg-white p-5">
                <p class="text-sm text-neutral-500">{{ $stat[0] }}</p>
                <p class="mt-2 text-3xl font-bold text-neutral-900">{{ $stat[1] }}</p>
            </div>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-neutral-100 p-4 xl:flex-row xl:items-center xl:justify-between">
            <form id="quotation-filter-form" method="GET" action="{{ route('quotations.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <input id="quotation-search" type="search" name="search" value="{{ request('search') }}" autocomplete="off"
                       placeholder="Cari nomor atau customer..."
                       class="w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 sm:w-96">
                <select id="quotation-status" name="status" class="rounded-lg border border-neutral-200 px-3 py-2 text-sm outline-none focus:border-primary-500">
                    <option value="">Semua status</option>
                    @foreach(['Draft', 'Pending Approval', 'Approved', 'Rejected'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-[#0d21a1] px-4 py-2 text-sm font-semibold text-white hover:bg-[#091772] sm:w-auto">Filter</button>
            </form>

            <div class="flex flex-wrap items-center gap-2 xl:justify-end">
                <a id="quotation-export-csv" href="{{ route('quotations.export.csv', request()->only('search', 'status')) }}"
                   class="inline-flex w-full items-center justify-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-center text-sm font-semibold text-neutral-700 hover:bg-neutral-50 sm:w-auto">Ekspor Excel/CSV</a>
                <a id="quotation-export-pdf" href="{{ route('quotations.export.pdf', request()->only('search', 'status')) }}"
                   target="_blank" rel="noopener"
                   class="inline-flex w-full items-center justify-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-center text-sm font-semibold text-neutral-700 hover:bg-neutral-50 sm:w-auto">Cetak / Simpan PDF</a>
            </div>
        </div>

        <div class="flex items-center justify-between px-4 py-2 text-xs text-neutral-500">
            <span id="quotation-search-status" aria-live="polite">Data diperbarui berdasarkan filter.</span>
            <span id="quotation-loading" class="hidden font-semibold text-primary-600">Memuat...</span>
        </div>

        <div id="quotation-results">
            @include('sales.quotations._results', ['quotations' => $quotations])
        </div>
    </section>
</div>

<div id="quotation-modal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-neutral-950/50 p-3 sm:p-6" aria-modal="true" role="dialog"><div id="quotation-modal-content" class="w-full max-w-5xl"></div></div>

<script>
(() => {
    const form = document.getElementById('quotation-filter-form');
    const searchInput = document.getElementById('quotation-search');
    const statusInput = document.getElementById('quotation-status');
    const results = document.getElementById('quotation-results');
    const loading = document.getElementById('quotation-loading');
    const searchStatus = document.getElementById('quotation-search-status');
    const csvLink = document.getElementById('quotation-export-csv');
    const pdfLink = document.getElementById('quotation-export-pdf');

    if (!form || !results) return;

    let debounceTimer;
    let activeController;

    const params = () => {
        const query = new URLSearchParams();
        if (searchInput.value.trim()) query.set('search', searchInput.value.trim());
        if (statusInput.value) query.set('status', statusInput.value);
        const perPage = document.getElementById('quotation-per-page');
        query.set('per_page', perPage ? perPage.value : @json((string) $perPage));
        return query;
    };

    const updateExportLinks = () => {
        const query = params();
        query.delete('per_page');
        const suffix = query.toString();
        csvLink.href = @json(route('quotations.export.csv')) + (suffix ? '?' + suffix : '');
        // Open the report in a new tab and trigger the browser's native Print / Save as PDF dialog.
        const pdfQuery = new URLSearchParams(suffix);
        pdfQuery.set('autoprint', '1');
        pdfLink.href = @json(route('quotations.export.pdf')) + '?' + pdfQuery.toString();
    };

    const loadResults = async (target = null) => {
        if (activeController) activeController.abort();
        activeController = new AbortController();

        const query = params();
        const url = target || (form.action + (query.toString() ? '?' + query.toString() : ''));

        loading.classList.remove('hidden');
        searchStatus.textContent = 'Memperbarui hasil...';
        updateExportLinks();

        try {
            const response = await fetch(url, {
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html'},
                signal: activeController.signal
            });
            if (!response.ok) throw new Error('Request failed');

            results.innerHTML = await response.text();
            const parsed = new URL(url, window.location.origin);
            window.history.replaceState({}, '', parsed.pathname + parsed.search);
            searchStatus.textContent = 'Data diperbarui berdasarkan filter.';
            updateExportLinks();
        } catch (error) {
            if (error.name !== 'AbortError') searchStatus.textContent = 'Gagal memuat data. Coba kembali.';
        } finally {
            loading.classList.add('hidden');
        }
    };

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => loadResults(), 300);
    });

    statusInput.addEventListener('change', () => loadResults());

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        loadResults();
    });

    results.addEventListener('change', (event) => {
        if (event.target.id === 'quotation-per-page') loadResults();
    });

    results.addEventListener('click', (event) => {
        const button = event.target.closest('.quotation-page-button');
        if (!button || button.disabled || !button.dataset.pageUrl) return;
        loadResults(button.dataset.pageUrl);
    });

    const modal = document.getElementById('quotation-modal');
    const modalContent = document.getElementById('quotation-modal-content');
    let modalRequest;
    const closeModal = () => {
        modalRequest?.abort();
        modalRequest = null;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modalContent.replaceChildren();
        document.body.classList.remove('overflow-hidden');
    };
    const openModal = async (url) => {
        modalRequest?.abort();
        const request = new AbortController();
        modalRequest = request;
        modalContent.innerHTML = '<div class="rounded-xl bg-white p-8 text-center">Memuat...</div>';
        modal.classList.remove('hidden'); modal.classList.add('flex'); document.body.classList.add('overflow-hidden');
        try {
            const response = await fetch(url, {
                headers: {'X-Requested-With':'XMLHttpRequest', 'Accept':'text/html'},
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Gagal memuat modal');
            const content = await response.text();
            if (modalRequest === request) modalContent.innerHTML = content;
        } catch (error) {
            if (modalRequest === request && error.name !== 'AbortError') {
                modalContent.innerHTML = '<div class="rounded-xl bg-white p-6">Tidak dapat memuat konten. Silakan coba lagi. <button type="button" data-modal-close class="ml-3 underline">Tutup</button></div>';
            }
        }
    };
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-modal-url]');
        if (trigger) { event.preventDefault(); openModal(trigger.dataset.modalUrl); return; }
        if (event.target.closest('[data-modal-close]') || event.target === modal) closeModal();
    });
    modalContent.addEventListener('submit', async (event) => {
        const formEl = event.target.closest('form[data-quotation-items-form]');
        if (!formEl) return;
        event.preventDefault();
        const submit = formEl.querySelector('button[type="submit"]');
        if (submit?.disabled) return;
        const originalLabel = submit?.textContent;
        if (submit) { submit.disabled = true; submit.textContent = 'Menyimpan...'; }
        try {
            const response = await fetch(formEl.action, {method:'POST', body:new FormData(formEl), headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                if (modalContent.contains(formEl)) {
                    const messages = payload.errors ? Object.values(payload.errors).flat().join('\n') : (payload.message || 'Gagal menyimpan quotation.');
                    alert(messages);
                }
                return;
            }
            if (modalContent.contains(formEl)) closeModal();
            loadResults();
            searchStatus.textContent = payload.message || 'Quotation berhasil disimpan.';
        } catch (error) {
            if (modalContent.contains(formEl)) alert('Terjadi kesalahan koneksi saat menyimpan.');
        } finally {
            if (submit && modalContent.contains(formEl)) {
                submit.disabled = false;
                submit.textContent = originalLabel;
            }
        }
    });
    updateExportLinks();
})();
</script>
@endsection
