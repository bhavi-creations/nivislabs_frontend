const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const pricing = require('../assets/js/product-pricing.js');

test('rupee formatting retains the exact catalogue price', () => {
    assert.equal(pricing.amount('Rs. 1,000'), 1000);
    assert.equal(pricing.amount('INR 1,000.50'), 1000.5);
    assert.equal(pricing.amount('\u20b91,000'), 1000);
    assert.equal(pricing.format(1100), '\u20b91,100');
    assert.equal(pricing.format(713.9), '\u20b9713.90');
});

test('product markup shows the reference price for a 10% discount', () => {
    const markup = pricing.html(90);
    assert.match(markup, /<s class="nivis-price-reference">.*\u20b9100<\/s>/);
    assert.match(markup, /<span class="nivis-price-current">\u20b990<\/span>/);
    assert.match(markup, /<span class="nivis-price-off">10% OFF<\/span>/);

    const decimalMarkup = pricing.html('\u20b91,249.50');
    assert.match(decimalMarkup, /\u20b91,388\.33<\/s>/);
    assert.match(decimalMarkup, /<span class="nivis-price-current">\u20b91,249\.50<\/span>/);
});

test('cart markup shows a single amount and unavailable product prices stay empty', () => {
    assert.equal(pricing.html(180, { showDiscount: false }), '<span class="nivis-price-current">\u20b9180</span>');
    for (const price of [0, -100, null, undefined, Infinity, 'Unavailable', '<script>1000</script>']) {
        assert.equal(pricing.html(price), '');
    }
});

test('add to cart reads the selling price when product data attributes are missing', () => {
    const window = {};
    vm.runInNewContext(fs.readFileSync(require.resolve('../assets/js/graphql-client.js'), 'utf8'), { window });
    const card = {
        dataset: {},
        querySelector(selector) {
            if (selector === '.nivis-price-current') return { textContent: '\u20b990' };
            if (selector.startsWith('.product-price')) return { textContent: 'Reference price \u20b9100\u20b99010% OFF' };
            return null;
        },
    };
    assert.equal(window.NivisCart.fromCard(card).price, 90);
    card.dataset.price = '95';
    assert.equal(window.NivisCart.fromCard(card).price, 95);
});

test('cart subtotal keeps catalogue prices for existing items and quantities', () => {
    const window = {};
    vm.runInNewContext(fs.readFileSync(require.resolve('../assets/js/graphql-client.js'), 'utf8'), { window });
    const cart = window.NivisCart.toCart([{ price: 335, quantity: 1 }, { price: 1249.10, quantity: 2 }]);
    assert.equal(cart.total, 2833.20);
    assert.equal(cart.count, 3);
});
