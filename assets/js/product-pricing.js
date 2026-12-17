(function (root, factory) {
    const pricing = factory();
    if (typeof module === 'object' && module.exports) module.exports = pricing;
    if (root) root.NivisPricing = pricing;
}(typeof window === 'undefined' ? null : window, function () {
    function amount(value) {
        const clean = typeof value === 'string'
            ? value.trim().replace(/^(?:Rs\.?|INR)\s*/i, '').replace(/[,\s\u20b9]/g, '')
            : value;
        const number = Number(clean);
        return Number.isFinite(number) && number > 0 ? number : 0;
    }
    function format(value) {
        const price = amount(value);
        return '₹' + price.toLocaleString('en-IN', {
            minimumFractionDigits: Number.isInteger(price) ? 0 : 2,
            maximumFractionDigits: 2
        });
    }
    function percentLabel(percent) {
        return String(Math.round(percent * 100) / 100);
    }

    // value is the selling price. The second argument may be the product itself:
    // its originalPrice and discountPercent (from the backend) drive the
    // struck-out price and the "% OFF" badge. Without them only the price shows.
    function html(value, { showDiscount = true, originalPrice, discountPercent } = {}) {
        const price = amount(value);
        if (!price) return '';

        const current = `<span class="nivis-price-current">${format(price)}</span>`;
        if (!showDiscount) return current;

        const reference = amount(originalPrice);
        if (!reference || reference <= price) return current;

        const percent = Number(discountPercent) > 0
            ? Number(discountPercent)
            : (1 - price / reference) * 100;

        return `<span class="nivis-price-pair">` +
            `<s class="nivis-price-reference"><span class="visually-hidden">Reference price </span>${format(reference)}</s>` +
            current +
            `<span class="nivis-price-off">${percentLabel(percent)}% OFF</span></span>`;
    }
    function cartQuoteItems(items) {
        return items.map(item => ({
            sku: String(item.sku || item.productSku || item.productCode || item.id || '').trim(),
            qty: Math.max(1, Number(item.quantity || 1))
        })).filter(item => item.sku);
    }

    function renderDelivery(target, shipping) {
        const payable = shipping?.amount == null ? NaN : Number(shipping.amount);
        const regularAmount = Number(shipping?.regular_amount);
        target.textContent = Number.isFinite(payable) ? format(payable) : 'Calculated at checkout';

        if (shipping?.show_regular && payable === 0 && Number.isFinite(regularAmount) && regularAmount > 0) {
            const previous = target.ownerDocument.createElement('del');
            // Same size as the ₹0 beside it, so the saving is easy to see.
            previous.className = 'fw-semibold me-2';
            previous.style.color = '#8a8f94';
            previous.style.textDecorationThickness = '2px';
            const label = target.ownerDocument.createElement('span');
            label.className = 'visually-hidden';
            label.textContent = 'Regular delivery ';
            previous.append(label, format(regularAmount));
            target.prepend(previous);
        }
    }

    return { amount, format, html, cartQuoteItems, renderDelivery };
}));
