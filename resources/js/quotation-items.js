const formSelector = 'form[data-quotation-items-form]';
const rowSelector = '[data-quotation-item]';
const nextIndexByForm = new WeakMap();
const pricesByRow = new WeakMap();
const unavailableMessage = 'Produk ini tidak lagi aktif. Pilih produk pengganti atau hapus baris ini.';
const resultLimit = 12;

function quotationForm(target) {
    return target instanceof Element ? target.closest(formSelector) : null;
}

function nextItemIndex(form, list) {
    const index = nextIndexByForm.get(form) ?? Array.from(list.querySelectorAll(rowSelector))
        .reduce((next, row) => {
            const current = Number(row.dataset.quotationItem);
            return Number.isSafeInteger(current) ? Math.max(next, current + 1) : next;
        }, 0);
    nextIndexByForm.set(form, index + 1);
    return index;
}

function clearSearch(row) {
    row.querySelector('[data-product-search]').value = '';
    const results = row.querySelector('[data-product-results]');
    results.replaceChildren();
    results.hidden = true;
    const status = row.querySelector('[data-product-search-status]');
    status.textContent = '';
    status.hidden = true;
}

function showResults(row, query) {
    const keywords = query.trim().toLowerCase().split(/\s+/).filter(Boolean);
    if (!keywords.length) {
        clearSearch(row);
        return;
    }

    // The authorized form response already contains the active catalog. Filtering is synchronous.
    const options = row.querySelector('[data-item-product]').options;
    const results = row.querySelector('[data-product-results]');
    const status = row.querySelector('[data-product-search-status]');
    const buttons = document.createDocumentFragment();
    let count = 0;

    for (const option of options) {
        if (!option.value || option.hasAttribute('data-unavailable')) continue;
        const label = option.textContent.trim();
        if (!keywords.every(word => label.toLowerCase().includes(word))) continue;
        if (++count > resultLimit) continue;

        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.pickQuotationProduct = option.value;
        button.className = 'block w-full border-b border-neutral-100 px-3 py-2 text-left text-sm hover:bg-primary-50 focus:bg-primary-50';
        button.textContent = label;
        buttons.append(button);
    }

    results.replaceChildren(buttons);
    results.hidden = count === 0;
    status.hidden = false;
    status.textContent = count === 0
        ? 'Tidak ada produk yang cocok.'
        : count > resultLimit
            ? `Menampilkan ${resultLimit} dari ${count} hasil. Persempit kata kunci.`
            : `${count} produk ditemukan.`;
}

function chooseProduct(row, id) {
    const select = row.querySelector('[data-item-product]');
    if (select.value !== id) {
        select.value = id;
        select.dispatchEvent(new Event('change', { bubbles: true }));
    } else {
        // Selecting the same product must not replace a manually edited or saved price.
        clearSearch(row);
    }
    select.focus();
}

document.addEventListener('click', (event) => {
    const form = quotationForm(event.target);
    if (!form) return;

    const add = event.target.closest('[data-add-quotation-item]');
    const remove = event.target.closest('[data-remove-quotation-item]');
    const choice = event.target.closest('[data-pick-quotation-product]');
    if (choice) {
        chooseProduct(choice.closest(rowSelector), choice.dataset.pickQuotationProduct);
        return;
    }
    if (!add && !remove) return;

    const list = form.querySelector('[data-quotation-items]');
    const status = form.querySelector('[data-quotation-items-status]');
    status.textContent = '';

    if (remove) {
        if (list.children.length <= 1) {
            status.textContent = 'Quotation harus memiliki minimal satu baris item.';
            return;
        }
        const row = remove.closest(rowSelector);
        const neighbor = row.nextElementSibling ?? row.previousElementSibling;
        row.remove();
        neighbor?.querySelector('[data-remove-quotation-item]')?.focus();
        return;
    }

    const template = form.querySelector('[data-quotation-item-template]');
    const row = template.content.firstElementChild.cloneNode(true);
    const index = nextItemIndex(form, list);
    row.dataset.quotationItem = index;
    for (const field of row.querySelectorAll('[name]')) {
        field.name = field.name.replace('[__INDEX__]', `[${index}]`);
    }
    list.append(row);
    row.querySelector('[data-product-search]').focus();
});

document.addEventListener('input', (event) => {
    if (!quotationForm(event.target) || !event.target.matches('[data-product-search]')) return;
    showResults(event.target.closest(rowSelector), event.target.value);
});

document.addEventListener('keydown', (event) => {
    if (!quotationForm(event.target)) return;
    const search = event.target.matches('[data-product-search]');
    if (!(search || event.target.matches('[data-pick-quotation-product]'))) return;
    const row = event.target.closest(rowSelector);
    if (event.key === 'Escape') {
        clearSearch(row);
        row.querySelector('[data-product-search]').focus();
    } else if (search && (event.key === 'Enter' || event.key === 'ArrowDown')) {
        event.preventDefault();
        row.querySelector('[data-pick-quotation-product]')?.focus();
    }
});

document.addEventListener('change', (event) => {
    if (!quotationForm(event.target)) return;

    if (event.target.matches('[data-item-source]')) {
        const row = event.target.closest(rowSelector);
        const manual = event.target.value === 'manual';
        const catalogFields = row.querySelector('[data-item-catalog]');
        const manualFields = row.querySelector('[data-item-manual]');
        const price = row.querySelector('[data-item-price]');
        const prices = pricesByRow.get(row) ?? {};
        // Save the outgoing price, including a deliberately cleared value.
        prices[manual ? 'catalog' : 'manual'] = price.value;
        pricesByRow.set(row, prices);
        catalogFields.hidden = catalogFields.disabled = manual;
        manualFields.hidden = manualFields.disabled = !manual;
        price.value = prices[manual ? 'manual' : 'catalog'] ?? '';
        clearSearch(row);
        return;
    }
    if (!event.target.matches('[data-item-product]')) return;

    const select = event.target;
    const row = select.closest(rowSelector);
    const option = select.selectedOptions[0];
    const unavailable = option?.hasAttribute('data-unavailable') ?? false;
    select.setCustomValidity(unavailable ? unavailableMessage : '');
    row.querySelector('[data-product-warning]').hidden = !unavailable;
    if (!unavailable) {
        const unit = row.querySelector('[data-item-unit]');
        const unitName = option?.dataset.unit ?? '';
        unit.querySelector('span').textContent = unitName;
        unit.hidden = !unitName;
        const priceInput = row.querySelector('[data-item-price]');
        priceInput.value = option?.dataset.price ?? '';
        priceInput.dispatchEvent(new Event('input', { bubbles: true }));
    }
    clearSearch(row);
});

// Run before the modal's AJAX submit listener, including on an untouched Edit form.
document.addEventListener('submit', (event) => {
    const form = quotationForm(event.target);
    if (!form) return;
    const unavailable = Array.from(form.querySelectorAll('[data-item-product]'))
        .find(select => !select.matches(':disabled') && select.selectedOptions[0]?.hasAttribute('data-unavailable'));
    if (!unavailable) return;

    event.preventDefault();
    event.stopPropagation();
    unavailable.setCustomValidity(unavailableMessage);
    unavailable.reportValidity();
}, true);
