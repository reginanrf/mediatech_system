/**
 * Modul UI Sales Order: filter/pencarian (AJAX), paginasi, modal detail, modal pembatalan,
 * dan halaman cetak. Hanya interaksi tampilan; otorisasi dan aturan bisnis ada di backend.
 *
 * Seluruh hook memakai atribut data-so-* pada Blade (tidak ada script inline di .blade.php).
 */
const HTML_HEADERS = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' };

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function show(el) {
    el.classList.remove('hidden');
    el.classList.add('flex');
}

function hide(el) {
    el.classList.add('hidden');
    el.classList.remove('flex');
}

function initIndexPage(root) {
    const form = root.querySelector('[data-so-filter-form]');
    const searchInput = root.querySelector('[data-so-search]');
    const statusInput = root.querySelector('[data-so-status]');
    const results = root.querySelector('[data-so-results]');
    const loading = root.querySelector('[data-so-loading]');
    const feedback = root.querySelector('[data-so-feedback]');
    const modal = root.querySelector('[data-so-modal]');
    const modalContent = root.querySelector('[data-so-modal-content]');
    const cancelModal = root.querySelector('[data-so-cancel-modal]');
    const cancelForm = root.querySelector('[data-so-cancel-form]');
    const cancelNumber = root.querySelector('[data-so-cancel-number]');
    const cancelError = root.querySelector('[data-so-cancel-error]');
    const indexUrl = root.dataset.soIndexUrl;

    let debounceTimer;
    let listRequest;
    let modalRequest;
    let cancelUrl = null;

    // ---- Daftar: pencarian, filter, paginasi --------------------------------

    const currentPerPage = () =>
        root.querySelector('[data-so-per-page-select]')?.value ?? root.dataset.soPerPage ?? '10';

    const buildQuery = () => {
        const query = new URLSearchParams();
        if (searchInput.value.trim()) query.set('search', searchInput.value.trim());
        if (statusInput.value) query.set('status', statusInput.value);
        query.set('per_page', currentPerPage());
        return query;
    };

    async function loadResults(targetUrl = null) {
        listRequest?.abort();
        const request = new AbortController();
        listRequest = request;

        const url = targetUrl || `${indexUrl}?${buildQuery().toString()}`;
        show(loading);
        feedback.textContent = 'Memperbarui hasil...';

        try {
            const response = await fetch(url, { headers: HTML_HEADERS, signal: request.signal });
            if (!response.ok) throw new Error('Request failed');
            results.innerHTML = await response.text();
            const parsed = new URL(url, window.location.origin);
            window.history.replaceState({}, '', parsed.pathname + parsed.search);
            feedback.textContent = 'Data diperbarui berdasarkan filter.';
        } catch (error) {
            if (error.name !== 'AbortError') feedback.textContent = 'Gagal memuat data. Coba kembali.';
        } finally {
            if (listRequest === request) hide(loading);
        }
    }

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
        if (event.target.matches('[data-so-per-page-select]')) loadResults();
    });
    results.addEventListener('click', (event) => {
        const button = event.target.closest('[data-so-page-url]');
        if (!button || button.disabled || !button.dataset.soPageUrl) return;
        loadResults(button.dataset.soPageUrl);
    });

    // ---- Modal detail --------------------------------------------------------

    function closeModal() {
        modalRequest?.abort();
        modalRequest = null;
        hide(modal);
        modalContent.replaceChildren();
        document.body.classList.remove('overflow-hidden');
    }

    async function openDetail(url) {
        modalRequest?.abort();
        const request = new AbortController();
        modalRequest = request;

        const loadingBox = document.createElement('div');
        loadingBox.className = 'rounded-xl bg-white p-8 text-center';
        loadingBox.textContent = 'Memuat...';
        modalContent.replaceChildren(loadingBox);
        show(modal);
        document.body.classList.add('overflow-hidden');

        try {
            const response = await fetch(url, { headers: HTML_HEADERS, signal: request.signal });
            if (!response.ok) throw new Error('Gagal memuat modal');
            const html = await response.text();
            // Hindari respons lama menimpa modal yang lebih baru.
            if (modalRequest === request) modalContent.innerHTML = html;
        } catch (error) {
            if (modalRequest === request && error.name !== 'AbortError') {
                loadingBox.textContent = 'Tidak dapat memuat detail. Silakan coba lagi.';
            }
        }
    }

    // ---- Modal pembatalan ----------------------------------------------------

    function openCancel(url, number) {
        cancelUrl = url;
        cancelNumber.textContent = number;
        cancelError.classList.add('hidden');
        cancelError.textContent = '';
        cancelForm.reset();
        show(cancelModal);
        cancelForm.querySelector('textarea')?.focus();
    }

    function closeCancel() {
        cancelUrl = null;
        hide(cancelModal);
    }

    function showCancelError(message) {
        cancelError.textContent = message;
        cancelError.classList.remove('hidden');
    }

    cancelForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!cancelUrl) return;

        const submit = cancelForm.querySelector('button[type="submit"]');
        const label = submit.textContent;
        submit.disabled = true;
        submit.textContent = 'Memproses...';

        try {
            const response = await fetch(cancelUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ reason: new FormData(cancelForm).get('reason') }),
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const fromErrors = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
                showCancelError(fromErrors || payload.message || 'Gagal membatalkan Sales Order.');
                return;
            }

            closeCancel();
            closeModal();
            await loadResults();
            feedback.textContent = payload.message || 'Sales Order dibatalkan.';
        } catch {
            showCancelError('Terjadi kesalahan koneksi. Silakan coba lagi.');
        } finally {
            submit.disabled = false;
            submit.textContent = label;
        }
    });

    // ---- Delegasi klik (tombol di daftar maupun di dalam modal) --------------

    root.addEventListener('click', (event) => {
        const detail = event.target.closest('[data-so-detail-url]');
        if (detail) {
            event.preventDefault();
            openDetail(detail.dataset.soDetailUrl);
            return;
        }

        const cancel = event.target.closest('[data-so-cancel-url]');
        if (cancel) {
            event.preventDefault();
            openCancel(cancel.dataset.soCancelUrl, cancel.dataset.soNumber ?? '');
            return;
        }

        if (event.target.closest('[data-so-cancel-close]') || event.target === cancelModal) {
            closeCancel();
            return;
        }

        if (event.target.closest('[data-so-modal-close]') || event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (!cancelModal.classList.contains('hidden')) closeCancel();
        else if (!modal.classList.contains('hidden')) closeModal();
    });
}

function initPrintPage() {
    const trigger = document.querySelector('[data-so-print-trigger]');
    if (!trigger) return;

    trigger.addEventListener('click', () => window.print());

    if (new URLSearchParams(window.location.search).has('autoprint')) {
        window.addEventListener('load', () => window.print());
    }
}

export function initSalesOrders() {
    const root = document.querySelector('[data-so-root]');
    if (root) initIndexPage(root);
    initPrintPage();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSalesOrders);
} else {
    initSalesOrders();
}
