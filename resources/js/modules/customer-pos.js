const HTML_HEADERS = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' };

export function initCustomerPos() {
    const root = document.querySelector('[data-cpo-root]');
    if (!root) return;
    const results = root.querySelector('[data-cpo-results]');
    const search = root.querySelector('[data-cpo-search]');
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

    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => load(), 250);
    });
    root.addEventListener('click', event => {
        const page = event.target.closest('[data-cpo-page-url]');
        if (page && !page.disabled) load(page.dataset.cpoPageUrl);
    });
}
