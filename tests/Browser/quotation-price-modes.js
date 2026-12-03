// Run against a rendered Create/Edit fixture with two enabled catalog options.
export function verifyQuotationPriceModes(form, row, alternateProductId) {
    const source = row.querySelector('[data-item-source]');
    const product = row.querySelector('[data-item-product]');
    const price = row.querySelector('[data-item-price]');
    const initialId = product.value;
    const initialPrice = price.value;
    const alternate = Array.from(product.options).find(option => option.value === alternateProductId);
    const change = (field, value) => {
        field.value = value;
        field.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const assert = (condition, message) => {
        if (!condition) throw new Error(message);
    };

    assert(source.value === 'catalog' && initialId && alternate && initialId !== alternateProductId, 'Invalid catalog fixture');
    price.value = '123.45';
    change(source, 'manual');
    assert(price.value === '' && !new FormData(form).has(product.name), 'Manual leaked catalog ID or price');
    price.value = '66.01';
    change(source, 'catalog');
    const catalog = new FormData(form);
    assert(catalog.get(product.name) === initialId && catalog.get(price.name) === '123.45', 'Lost negotiated catalog price');
    assert(!catalog.has(row.querySelector('[data-item-manual] [name]').name), 'Catalog leaked manual fields');
    change(source, 'manual');
    assert(price.value === '66.01', 'Lost manual price');
    change(source, 'catalog');
    change(product, alternateProductId);
    assert(price.value === alternate.dataset.price, 'Different product did not get its catalog price');
    change(product, initialId);
    price.value = '';
    change(source, 'manual');
    change(source, 'catalog');
    assert(price.value === '', 'A deliberately cleared catalog price was restored incorrectly');
    price.value = initialPrice;
}
