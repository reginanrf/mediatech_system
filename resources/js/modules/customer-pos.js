/**
 * Modul UI Customer PO: pencarian (AJAX), paginasi, modal registrasi (upload lampiran),
 * dan modal pembuatan SO. Hanya interaksi tampilan; aturan bisnis ada di backend.
 * Hook memakai atribut data-cpo-* (tidak ada script inline di .blade.php).
 */
const HTML_HEADERS = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' };
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const show = (el) => { el.classList.remove('hidden'); el.classList.add('flex'); };
const hide = (el) => { el.classList.add('hidden'); el.classList.remove('flex'); };

function errorText(payload, fallback) {
    const fromErrors = payload?.errors ? Object.values(payload.errors).flat().join(' ') : '';
    return fromErrors || payload?.message || fallback;
}

function initPage(root) {
    const results = root.querySelector('[data-cpo-results]');
    const search = root.querySelector('[data-cpo-search]');
    const flash = root.querySelector('[data-cpo-flash]');
    const registerModal = root.querySelector('[data-cpo-register-modal]');
    const registerForm = root.querySelector('[data-cpo-register-form]');
    const registerError = root.querySelector('[data-cpo-register-error]');
    const soModal = root.querySelector('[data-cpo-so-modal]');
    const soForm = root.querySelector('[data-cpo-so-form]');
    const soError = root.querySelector('[data-cpo-so-error]');
    const soNumber = root.querySelector('[data-cpo-so-number]');
    let soUrl = null;
    let timer;
    let controller;

    async function load(url = null) {
        controller?.abort();
        controller = new AbortController();
        const target = url || `${root.dataset.cpoIndexUrl}?search=${encodeURIComponent(search.value.trim())}`;
        try {
            const response = await fetch(target, { headers: HTML_HEADERS, signal: controller.signal });
            if (response.ok) results.innerHTML = await response.text();
        } catch (error) { /* abort/koneksi: biarkan daftar lama */ }
    }

    function notify(message) {
        flash.textContent = message;
        flash.classList.remove('hidden');
    }

    function closeAll() { hide(registerModal); hide(soModal); soUrl = null; }

    async function submit(form, url, errorBox, body, json) {
        const button = form.querySelector('button[type="submit"]');
        const label = button.textContent;
        button.disabled = true;
        button.textContent = 'Memproses...';
        errorBox.classList.add('hidden');
        try {
            const headers = { 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
            if (json) headers['Content-Type'] = 'application/json';
            const response = await fetch(url, { method: 'POST', headers, body });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                errorBox.textContent = errorText(payload, 'Gagal menyimpan. Coba kembali.');
                errorBox.classList.remove('hidden');
                return null;
            }
            return payload;
        } catch {
            errorBox.textContent = 'Terjadi kesalahan koneksi. Silakan coba lagi.';
            errorBox.classList.remove('hidden');
            return null;
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    }

    registerForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = await submit(registerForm, root.dataset.cpoStoreUrl, registerError, new FormData(registerForm), false);
        if (!payload) return;
        // Daftar quotation Approved berubah; muat ulang halaman agar pilihan terbaru.
        window.location.reload();
    });

    soForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!soUrl) return;
        const data = Object.fromEntries(new FormData(soForm).entries());
        const payload = await submit(soForm, soUrl, soError, JSON.stringify(data), true);
        if (!payload) return;
        closeAll();
        await load();
        notify(payload.message || 'Sales Order dibuat.');
    });

    search?.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(), 300); });

    results.addEventListener('click', (event) => {
        const page = event.target.closest('[data-cpo-page-url]');
        if (page && !page.disabled && page.dataset.cpoPageUrl) { load(page.dataset.cpoPageUrl); return; }
        const so = event.target.closest('[data-cpo-so-url]');
        if (so) {
            soUrl = so.dataset.cpoSoUrl;
            soNumber.textContent = so.dataset.cpoNumber ?? '';
            soForm.reset();
            soError.classList.add('hidden');
            show(soModal);
        }
    });

    root.addEventListener('click', (event) => {
        if (event.target.closest('[data-cpo-open-register]')) {
            registerForm.reset();
            registerError.classList.add('hidden');
            show(registerModal);
            return;
        }
        if (event.target.closest('[data-cpo-close]') || event.target === registerModal || event.target === soModal) closeAll();
    });

    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeAll(); });
}

export function initCustomerPos() {
    const root = document.querySelector('[data-cpo-root]');
    if (root) initPage(root);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCustomerPos);
} else {
    initCustomerPos();
}
