<?php
require_once __DIR__ . '/customer_auth.php';
$checkoutAuthenticated = (($_SESSION['auth_backend'] ?? '') === 'evershop' && !empty($_SESSION['backend_access_token']))
    || (($_SESSION['auth_backend'] ?? '') === 'nivis' && !empty($_SESSION['customer_id']));
$countryData = json_decode(file_get_contents(__DIR__ . '/assets/customer-countries.json'), true)['data']['countries'] ?? [];
$indiaStates = [];
foreach ($countryData as $countryOption) {
    if (($countryOption['code'] ?? '') === 'IN') {
        $indiaStates = $countryOption['provinces'] ?? [];
        break;
    }
}
include 'navbar.php';
?>

<div class="container py-5 checkout-page">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="mb-1">Checkout</h1>
            <p class="text-muted mb-0">Review your order and add shipping details before payment.</p>
        </div>
        <a href="products.php" class="btn btn-outline-dark">Continue Shopping</a>
    </div>

    <?php if (!$checkoutAuthenticated): ?>
    <div class="border  p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" id="checkoutAccountOptions">
        <div><strong>Checkout options</strong><div class="small text-muted">Sign in to use your saved details, or continue as a guest.</div></div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-outline-dark" type="button" data-account-open="login">Login / Sign Up</button>
            <button class="btn btn-dark" type="button" id="continueAsGuest">Continue as Guest</button>
        </div>
    </div>
    <?php endif; ?>

    <div id="checkoutEmptyState" class="border p-4 d-none">
        <h5 class="mb-2">Your cart is empty</h5>
        <p class="text-muted mb-3">Add products to the cart before starting checkout.</p>
        <a href="products.php" class="btn btn-dark">Browse Products</a>
    </div>

    <div id="checkoutLayout">
        <form id="checkoutForm" method="post" class="checkout-layout d-grid gap-4 align-items-start">
            <div class="checkout-card border bg-white p-4">
                <div>
                    <h5 class="mb-3">Shipping details</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label">Full name</label>
                            <input type="text" class="form-control rounded-0" id="full_name" name="full_name" autocomplete="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control rounded-0" id="email" name="email" autocomplete="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control rounded-0" id="phone" name="phone" autocomplete="tel-national" required>
                        </div>
                        <div class="col-md-6">
                            <label for="country" class="form-label">Country</label>
                            <select class="form-select rounded-0" id="country" name="country" autocomplete="country" required>
                                <option value="IN" selected>INDIA</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="address_1" class="form-label">Address line 1</label>
                            <input type="text" class="form-control rounded-0" id="address_1" name="address_1" autocomplete="address-line1" required>
                        </div>
                        <div class="col-12">
                            <label for="address_2" class="form-label">Address line 2</label>
                            <input type="text" class="form-control rounded-0" id="address_2" name="address_2" autocomplete="address-line2">
                        </div>
                        <div class="col-md-4">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control rounded-0" id="city" name="city" autocomplete="address-level2" required>
                        </div>
                        <div class="col-md-4">
                            <label for="state" class="form-label">State</label>
                            <select class="form-select rounded-0" id="state" name="state" autocomplete="address-level1" required>
                                <option value="">Select state</option>
                                <?php foreach ($indiaStates as $indiaState): ?>
                                    <option value="<?= htmlspecialchars($indiaState['code'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($indiaState['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="postcode" class="form-label">Pincode</label>
                            <input type="text" class="form-control rounded-0" id="postcode" name="postcode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="postal-code" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="checkout-card checkout-summary border bg-white p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Order summary</h5>
                    <span class="text-muted" id="checkoutItemCount">0 items</span>
                </div>

                <div id="checkoutSummaryItems" class="d-grid gap-3"></div>

                <div class="border-top mt-4 pt-3">
                    <div class="mb-3">
                        <label for="checkoutCouponCode" class="form-label checkout-coupon-label">Coupon code</label>
                        <div class="input-group checkout-coupon-group">
                            <input type="text" class="form-control checkout-coupon-input" id="checkoutCouponCode" placeholder="Enter coupon code" autocomplete="off" aria-describedby="checkoutCouponHint">
                            <button type="button" class="btn checkout-coupon-action" id="applyCouponBtn">Apply</button>
                            <button type="button" class="btn checkout-coupon-action d-none" id="removeCouponBtn">Remove</button>
                        </div>
                        <div class="small text-muted mt-2 mb-0" id="checkoutCouponHint" hidden></div>
                        <div class="small mt-2" id="couponMessage" role="status" aria-live="polite"></div>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <strong id="checkoutSubtotal">₹0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2 d-none" id="checkoutDiscountRow">
                        <span>Coupon discount</span>
                        <strong class="text-success" id="checkoutDiscount">−₹0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Delivery</span>
                        <strong id="checkoutShipping" aria-live="polite">Calculated at checkout</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2 d-none" id="checkoutTaxRow"><span>Tax</span><strong id="checkoutTax"></strong></div>
                    <div class="d-flex justify-content-between pt-2 border-top">
                        <span class="fw-semibold">Total</span>
                        <strong id="checkoutTotal">₹0</strong>
                    </div>
                </div>
            </div>

            <div class="checkout-card border bg-white p-4">
                <div class="mb-4">
                    <h5 class="mb-3">Payment method</h5>
                    <fieldset aria-label="Payment method">
                        <label class="border p-3 mb-2" data-payment-option hidden>
                            <input class="form-check-input me-2" type="radio" name="payment_method" value="razorpay" disabled>
                            Online payment via Razorpay
                        </label>
                        <label class="border p-3 mb-2" data-payment-option hidden>
                            <input class="form-check-input me-2" type="radio" name="payment_method" value="cod" disabled>
                            Cash on delivery
                        </label>
                    </fieldset>
                    <p class="small text-muted mb-0" id="checkoutPaymentAvailability" role="status">Checking payment options…</p>
                </div>
                <button type="submit" class="btn btn-dark w-100 rounded-0 py-3 fw-semibold" id="payNowBtn">
                    Checkout
                </button>
                <div class="alert alert-warning rounded-0 mt-3 d-none" id="shippingWarning"></div>
                <p id="paymentStatus" class="mt-3 mb-0" role="status" hidden></p>
                <button type="button" class="btn btn-outline-dark mt-2" id="retryPaymentVerification" hidden>Retry verification</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="shippingConfirmModal" tabindex="-1" aria-labelledby="shippingConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-0">
            <div class="modal-header">
                <h5 class="modal-title" id="shippingConfirmTitle">Review your order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Check the items and total before placing your order.</p>
                <div id="shippingConfirmItems" class="d-grid gap-3 mb-3" style="max-height: 260px; overflow-y: auto;"></div>
                <div class="border-top pt-3">
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong id="shippingConfirmSubtotal"></strong></div>
                    <div class="d-flex justify-content-between mb-2 d-none" id="shippingConfirmDiscountRow"><span>Coupon discount</span><strong class="text-success" id="shippingConfirmDiscount"></strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>Delivery</span><strong id="shippingConfirmAmount"></strong></div>
                    <div class="d-flex justify-content-between mb-2 d-none" id="shippingConfirmTaxRow"><span>Tax</span><strong id="shippingConfirmTax"></strong></div>
                    <div class="d-flex justify-content-between border-top pt-2 fs-5"><span class="fw-semibold">Total</span><strong id="shippingConfirmTotal"></strong></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary rounded-0" data-bs-dismiss="modal">Review details</button>
                <button type="button" class="btn btn-dark rounded-0" id="confirmShippingPayment">Place order</button>
            </div>
        </div>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
<script>
// Checkout prices the cart on the NIVIS backend (api/cart.php): products, stock,
// coupon, shipping and total all come from the server. Payment creates the order
// on the backend (api/checkout.php) and is confirmed by verify_razorpay_payment.php.
(() => {
    const draftKey = 'nivis_checkout_details';
    const couponKey = 'nivis_checkout_coupon';
    const requestKey = 'nivis_checkout_request_id';
    const apiBase = window.NivisCatalog?.baseUrl || <?= json_encode(NIVIS_CATALOG_API_BASE_URL) ?>;
    const form = document.getElementById('checkoutForm');
    const layout = document.getElementById('checkoutLayout');
    const emptyState = document.getElementById('checkoutEmptyState');
    const summaryItems = document.getElementById('checkoutSummaryItems');
    const subtotalEl = document.getElementById('checkoutSubtotal');
    const shippingEl = document.getElementById('checkoutShipping');
    const totalEl = document.getElementById('checkoutTotal');
    const discountRowEl = document.getElementById('checkoutDiscountRow');
    const discountEl = document.getElementById('checkoutDiscount');
    const couponInput = document.getElementById('checkoutCouponCode');
    const couponMessageEl = document.getElementById('couponMessage');
    const applyCouponBtn = document.getElementById('applyCouponBtn');
    const removeCouponBtn = document.getElementById('removeCouponBtn');
    const itemCountEl = document.getElementById('checkoutItemCount');
    const payBtn = document.getElementById('payNowBtn');
    const payButtonLabel = payBtn.textContent.trim();
    const paymentInputs = Array.from(form.querySelectorAll('[name="payment_method"]'));
    const paymentAvailability = document.getElementById('checkoutPaymentAvailability');
    const shippingWarningEl = document.getElementById('shippingWarning');
    const shippingModalEl = document.getElementById('shippingConfirmModal');
    const shippingConfirmItemsEl = document.getElementById('shippingConfirmItems');
    const shippingConfirmSubtotalEl = document.getElementById('shippingConfirmSubtotal');
    const shippingConfirmDiscountRowEl = document.getElementById('shippingConfirmDiscountRow');
    const shippingConfirmDiscountEl = document.getElementById('shippingConfirmDiscount');
    const shippingConfirmAmountEl = document.getElementById('shippingConfirmAmount');
    const shippingConfirmTotalEl = document.getElementById('shippingConfirmTotal');
    const confirmPaymentBtn = document.getElementById('confirmShippingPayment');
    const paymentStatus = document.getElementById('paymentStatus');
    const retryVerificationBtn = document.getElementById('retryPaymentVerification');
    let confirmingOrder = false;
    let quote = null;           // Last quote from the backend.
    let reviewedQuote = null;   // Quote shown in the review dialog; its total is what gets charged.
    let quoteRequest = 0;
    let appliedCoupon = localStorage.getItem(couponKey) || '';

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[character]);
    }

    function formatPrice(value) {
        return window.NivisPricing.format(value);
    }

    function getCart() {
        return window.NivisCart ? window.NivisCart.toCart() : { items: [], total: 0, count: 0 };
    }

    function cartLines(cart = getCart()) {
        return window.NivisPricing.cartQuoteItems(cart.items);
    }

    function formValue(name) {
        return form.querySelector(`[name="${name}"]`)?.value.trim() || '';
    }

    async function postJson(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(body)
        });
        let result = {};
        try {
            result = await response.json();
        } catch (error) {
            result = {};
        }
        return { ok: response.ok, status: response.status, result };
    }

    // Prices the cart on the backend. Rejects with a message to show the shopper.
    async function requestQuote(coupon = appliedCoupon) {
        const items = cartLines();
        if (!items.length) return null;
        const { ok, result } = await postJson(new URL('api/cart.php', apiBase).href, {
            items,
            coupon,
            email: formValue('email')
        });
        if (!ok || !result.quote) throw new Error(result.error || 'Could not calculate your order total.');
        return { ...result.quote, paymentMethods: result.payment_methods };
    }

    // Keeps cart prices in step with the backend, so the cart drawer matches checkout.
    function syncCartPrices(result) {
        if (!window.NivisCart || !result?.items?.length) return;
        const prices = new Map(result.items.map(line => [line.key.toLowerCase(), Number(line.unit_price)]));
        const items = window.NivisCart.read();
        let changed = false;
        items.forEach(item => {
            const key = String(item.sku || item.productSku || item.productCode || item.id || '').trim().toLowerCase();
            const price = prices.get(key);
            if (Number.isFinite(price) && Number(item.price) !== price) {
                item.price = price;
                changed = true;
            }
        });
        if (changed) window.NivisCart.write(items);
    }

    function showWarning(message) {
        shippingWarningEl.textContent = message || '';
        shippingWarningEl.classList.toggle('d-none', !message);
    }

    function unavailableMessage(result) {
        const unavailable = result?.unavailable || [];
        if (!unavailable.length) return '';
        const names = new Map(getCart().items.map(item => [String(item.sku || item.id || '').toLowerCase(), item.name]));
        return 'Please update your cart: ' + unavailable.map(line =>
            `${line.name || names.get(String(line.key).toLowerCase()) || line.key} — ${line.reason}`).join(' ');
    }

    function setCouponMessage(text, tone = 'muted') {
        couponMessageEl.textContent = text;
        couponMessageEl.className = `small mt-2 text-${tone}`;
    }

    function setAppliedCoupon(code) {
        appliedCoupon = code || '';
        if (appliedCoupon) localStorage.setItem(couponKey, appliedCoupon);
        else localStorage.removeItem(couponKey);
    }

    function showPaymentMethods(methods) {
        if (!methods) return;
        for (const input of paymentInputs) {
            input.disabled = !methods[input.value];
            if (input.disabled) input.checked = false;
            input.closest('[data-payment-option]').hidden = input.disabled;
        }
        const first = paymentInputs.find(input => !input.disabled);
        if (first && !paymentInputs.some(input => input.checked)) first.checked = true;
        paymentAvailability.hidden = Boolean(first);
        paymentAvailability.textContent = first ? '' : 'No payment methods are available right now.';
    }

    function renderTax(prefix, result) {
        const tax = Number(result?.tax || 0);
        document.getElementById(prefix + 'TaxRow').classList.toggle('d-none', tax <= 0);
        document.getElementById(prefix + 'Tax').textContent = formatPrice(tax);
    }

    function renderTotals(result) {
        quote = result;
        showPaymentMethods(result?.paymentMethods);
        renderTax('checkout', result);
        const cart = getCart();
        if (!result) {
            subtotalEl.textContent = formatPrice(cart.total);
            totalEl.textContent = formatPrice(cart.total);
            discountRowEl.classList.add('d-none');
            window.NivisPricing.renderDelivery(shippingEl, null);
            return;
        }
        const discount = Number(result.coupon_discount || 0);
        subtotalEl.textContent = formatPrice(result.subtotal);
        discountRowEl.classList.toggle('d-none', discount <= 0);
        discountEl.textContent = `−${formatPrice(discount)}`;
        window.NivisPricing.renderDelivery(shippingEl, result.shipping);
        totalEl.textContent = formatPrice(result.grand_total);

        const code = result.coupon?.code || '';
        couponInput.value = code || couponInput.value;
        applyCouponBtn.classList.toggle('d-none', Boolean(code));
        removeCouponBtn.classList.toggle('d-none', !code);
        couponInput.readOnly = Boolean(code);
        showWarning(unavailableMessage(result));
    }

    // Re-prices the cart; the latest request wins if several overlap.
    async function refreshQuote() {
        const request = ++quoteRequest;
        try {
            const result = await requestQuote();
            if (request !== quoteRequest) return quote;
            if (appliedCoupon && !result?.coupon) {
                // The saved coupon no longer applies (expired, cart changed, other email).
                setAppliedCoupon('');
                couponInput.value = '';
                if (result?.coupon_error) setCouponMessage(result.coupon_error, 'danger');
            }
            renderTotals(result);
            syncCartPrices(result);
            return result;
        } catch (error) {
            if (request === quoteRequest) setCouponMessage(error.message, 'danger');
            return null;
        }
    }

    function getDraft() {
        try {
            return JSON.parse(localStorage.getItem(draftKey) || '{}') || {};
        } catch (error) {
            return {};
        }
    }

    function saveDraft() {
        if (!form) return;
        const data = Object.fromEntries(new FormData(form).entries());
        localStorage.setItem(draftKey, JSON.stringify(data));
    }

    function checkoutPhone(value) {
        const phone = String(value).trim();
        const compact = phone.replace(/[\s-]+/g, '');
        return /^\+91[0-9]{10}$/.test(compact) ? compact.slice(3) : phone;
    }

    function applyDraft() {
        const draft = getDraft();
        ['full_name', 'email', 'phone', 'address_1', 'address_2', 'city', 'state', 'postcode'].forEach((field) => {
            const input = form.querySelector(`[name="${field}"]`);
            if (input && draft[field]) {
                input.value = field === 'phone' ? checkoutPhone(draft[field]) : draft[field];
            }
        });
    }

    async function applySavedCustomerDetails() {
        const initialDetails = new FormData(form);
        try {
            const response = await fetch('checkout_customer.php', { credentials: 'same-origin', cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || !result.authenticated || !result.customer) return;
            const customer = result.customer;
            ['full_name', 'email', 'phone', 'address_1', 'address_2', 'city', 'postcode'].forEach((field) => {
                const input = form.querySelector(`[name="${field}"]`);
                if (input && input.value === initialDetails.get(field) && customer[field]) {
                    input.value = field === 'phone' ? checkoutPhone(customer[field]) : customer[field];
                }
            });
            const state = form.querySelector('[name="state"]');
            if (state && state.value === initialDetails.get('state') && customer.state) {
                const matchingOption = Array.from(state.options).find(option =>
                    option.value.toLowerCase() === customer.state.toLowerCase() || option.textContent.trim().toLowerCase() === customer.state.toLowerCase()
                );
                if (matchingOption) state.value = matchingOption.value;
            }
            saveDraft();
        } catch (error) {
            console.warn('Unable to prefill saved customer details:', error);
        }
    }

    function renderSummary() {
        const cart = getCart();
        if (!cart.items.length) {
            layout.classList.add('d-none');
            emptyState.classList.remove('d-none');
            return;
        }

        layout.classList.remove('d-none');
        emptyState.classList.add('d-none');

        summaryItems.innerHTML = cart.items.map((item) => `
            <div class="nivis-checkout-item pb-3 border-bottom">
                <div class="nivis-checkout-item__image" style="width: 64px; min-width: 64px;">
                    <img loading="lazy" decoding="async" src="${escapeHtml(item.image || '')}" alt="${escapeHtml(item.name || 'Product')}" class="img-fluid" style="width: 64px; height: 64px; object-fit: cover;">
                </div>
                <div class="nivis-checkout-item__copy">
                    <div class="fw-semibold">${escapeHtml(item.name || 'Product')}</div>
                    <div class="text-muted small">${formatPrice(item.price)} × ${Number(item.quantity || 1)}</div>
                </div>
                <div class="nivis-checkout-item__total fw-semibold">${window.NivisPricing.html(Number(item.price || 0) * Number(item.quantity || 1), { showDiscount: false })}</div>
            </div>
        `).join('');

        itemCountEl.textContent = `${cart.count} item${cart.count === 1 ? '' : 's'}`;
        renderTotals(quote);
    }

    function renderOrderReview(result) {
        shippingConfirmItemsEl.replaceChildren();
        result.items.forEach((line) => {
            const row = document.createElement('div');
            row.className = 'd-flex justify-content-between align-items-start gap-3 border-bottom pb-2';

            const details = document.createElement('div');
            const name = document.createElement('div');
            name.className = 'fw-semibold';
            name.textContent = line.name || 'Product';
            const quantity = document.createElement('div');
            quantity.className = 'small text-muted';
            quantity.textContent = `${formatPrice(line.unit_price)} × ${line.quantity}`;
            details.append(name, quantity);

            const lineTotal = document.createElement('strong');
            lineTotal.className = 'text-nowrap';
            lineTotal.textContent = formatPrice(line.line_total);
            row.append(details, lineTotal);
            shippingConfirmItemsEl.append(row);
        });

        const discount = Number(result.coupon_discount || 0);
        shippingConfirmSubtotalEl.textContent = formatPrice(result.subtotal);
        shippingConfirmDiscountRowEl.classList.toggle('d-none', discount <= 0);
        shippingConfirmDiscountEl.textContent = `−${formatPrice(discount)}`;
        window.NivisPricing.renderDelivery(shippingConfirmAmountEl, result.shipping);
        renderTax('shippingConfirm', result);
        shippingConfirmTotalEl.textContent = formatPrice(result.grand_total);
    }

    function resetPayButton() {
        payBtn.disabled = false;
        payBtn.textContent = payButtonLabel;
    }

    function clearCompletedCheckout() {
        window.NivisCart?.write([]);
        window.NivisCart?.setStoredCartId?.(null);
        localStorage.removeItem(draftKey);
        sessionStorage.removeItem(requestKey);
        setAppliedCoupon('');
    }

    async function finishPayment(orderNumber, payment) {
        payBtn.textContent = 'Verifying payment…';
        paymentStatus.hidden = true;
        retryVerificationBtn.hidden = true;
        let result = {};
        try {
            ({ result } = await postJson('verify_razorpay_payment.php', {
                order_id: orderNumber,
                razorpay_payment_id: payment.razorpay_payment_id,
                razorpay_order_id: payment.razorpay_order_id,
                razorpay_signature: payment.razorpay_signature
            }));
        } catch (error) {
            result = { retryable: true };
        }

        if (result.success && result.confirmation_url) {
            clearCompletedCheckout();
            window.location.replace(result.confirmation_url);
            return;
        }

        if (result.retryable === false) {
            payBtn.textContent = 'Payment not confirmed';
            paymentStatus.textContent = `${result.message || 'The payment could not be verified.'} If money was deducted, contact us with order ${orderNumber}.`;
            paymentStatus.hidden = false;
            return;
        }
        payBtn.textContent = 'Payment verification pending';
        paymentStatus.textContent = `We could not confirm your payment for order ${orderNumber} yet. Use Retry verification to check again.`;
        paymentStatus.hidden = false;
        retryVerificationBtn.hidden = false;
        retryVerificationBtn.onclick = () => finishPayment(orderNumber, payment);
    }

    // Step 1: price the cart for this customer and show the review dialog.
    async function reviewOrder() {
        const result = await requestQuote();
        if (!result) throw new Error('Your cart is empty.');
        renderTotals(result);
        syncCartPrices(result);
        const problem = unavailableMessage(result);
        if (problem) throw new Error(problem);
        if (appliedCoupon && !result.coupon) {
            setAppliedCoupon('');
            couponInput.value = '';
            couponInput.readOnly = false;
            throw new Error(result.coupon_error || 'Your coupon no longer applies. Please review your total.');
        }
        const method = form.elements.payment_method.value;
        if (!method) throw new Error('No payment methods are available right now.');
        confirmPaymentBtn.textContent = method === 'cod' ? 'Place order' : 'Proceed to Payment';
        reviewedQuote = result;
        renderOrderReview(result);
        bootstrap.Modal.getOrCreateInstance(shippingModalEl).show();
    }

    async function placeOrder() {
        const formData = Object.fromEntries(new FormData(form).entries());
        const method = formData.payment_method;
        if (!method) throw new Error('Select an available payment method.');
        const cashOnDelivery = method === 'cod';
        if (!cashOnDelivery && typeof Razorpay !== 'function') {
            throw new Error('The payment window could not load. Check your connection and try again.');
        }
        let requestId = sessionStorage.getItem(requestKey);
        if (cashOnDelivery && !requestId) {
            requestId = crypto.randomUUID();
            sessionStorage.setItem(requestKey, requestId);
        }
        const endpoint = cashOnDelivery ? 'checkout_order.php' : new URL('api/checkout.php', apiBase).href;
        const { ok, status, result } = await postJson(endpoint, {
            payment_method: method,
            request_id: cashOnDelivery ? requestId : undefined,
            items: cartLines(),
            coupon: appliedCoupon,
            expected_total: reviewedQuote?.grand_total,
            customer: { full_name: formData.full_name, email: formData.email, phone: formData.phone },
            address: {
                address_1: formData.address_1,
                address_2: formData.address_2,
                city: formData.city,
                state: formData.state,
                state_name: form.elements.state.selectedOptions[0]?.textContent.trim(),
                postcode: formData.postcode,
                country: formData.country
            }
        });
        if (!ok || !result.order_number || !(cashOnDelivery ? result.confirmation_url : result.payment)) {
            if (result.quote) renderTotals(result.quote);
            const error = new Error(result.error || 'Unable to place your order.');
            error.reviewAgain = status === 409;
            throw error;
        }

        if (cashOnDelivery) {
            clearCompletedCheckout();
            window.location.replace(result.confirmation_url);
            return true;
        }
        const { order_number: orderNumber, payment } = result;
        const cart = getCart();
        let paymentReceived = false;
        const razorpay = new Razorpay({
            key: payment.key_id,
            amount: payment.amount,
            currency: payment.currency,
            name: payment.name || 'Nivis Labs',
            description: `Order ${orderNumber} · ${cart.count} item${cart.count === 1 ? '' : 's'}`,
            order_id: payment.order_id,
            prefill: { name: formData.full_name, email: formData.email, contact: formData.phone },
            notes: { order_number: orderNumber },
            theme: { color: '#0a2b4a' },
            handler(response) {
                paymentReceived = true;
                payBtn.disabled = true;
                void finishPayment(orderNumber, response);
            },
            modal: {
                ondismiss() {
                    if (!paymentReceived) resetPayButton();
                }
            }
        });
        razorpay.open();
        return true;
    }

    async function submitCheckout(event) {
        event.preventDefault();
        if (payBtn.disabled) return;

        const placing = confirmingOrder;
        confirmingOrder = false;
        payBtn.disabled = true;
        payBtn.textContent = placing ? 'Placing order…' : 'Calculating total…';
        let waitingForPayment = false;
        saveDraft();

        try {
            if (!getCart().items.length) throw new Error('Your cart is empty.');
            if (placing) waitingForPayment = await placeOrder();
            else await reviewOrder();
        } catch (error) {
            alert(error.message || 'Unable to place your order.');
            if (error.reviewAgain) void refreshQuote();
        } finally {
            if (!waitingForPayment) resetPayButton();
        }
    }

    async function applyCoupon() {
        const code = couponInput.value.trim();
        if (!code) {
            setCouponMessage('Enter a coupon code.', 'danger');
            return;
        }
        applyCouponBtn.disabled = true;
        setCouponMessage('Applying coupon…');
        try {
            const result = await requestQuote(code);
            if (!result?.coupon) {
                setCouponMessage(result?.coupon_error || 'Coupon could not be applied.', 'danger');
                return;
            }
            setAppliedCoupon(result.coupon.code);
            quoteRequest++;
            renderTotals(result);
            syncCartPrices(result);
            setCouponMessage(`Coupon ${result.coupon.code} applied. You save ${formatPrice(result.coupon.discount)}.`, 'success');
        } catch (error) {
            setCouponMessage(error.message || 'Coupon could not be applied.', 'danger');
        } finally {
            applyCouponBtn.disabled = false;
        }
    }

    async function removeCoupon() {
        removeCouponBtn.disabled = true;
        setAppliedCoupon('');
        couponInput.value = '';
        couponInput.readOnly = false;
        await refreshQuote();
        setCouponMessage('Coupon removed.');
        removeCouponBtn.disabled = false;
    }

    // "Use code ..." hint from the coupons active in the backend (api/coupons.php).
    // Clicking a code puts it in the coupon field and applies it.
    function renderCouponHint() {
        const hint = document.getElementById('checkoutCouponHint');
        if (!hint || !window.NivisCatalog?.getCoupons) return;
        window.NivisCatalog.getCoupons()
            .then(({ coupons }) => {
                hint.replaceChildren(...coupons.map(coupon => {
                    const line = document.createElement('p');
                    line.className = 'mb-1';
                    const code = document.createElement('button');
                    code.type = 'button';
                    code.className = 'btn btn-link p-0 align-baseline fw-bold text-decoration-none checkout-coupon-suggestion';
                    code.textContent = `"${coupon.code}"`;
                    code.setAttribute('aria-label', `Apply coupon ${coupon.code}`);
                    code.addEventListener('click', () => {
                        if (appliedCoupon) return;
                        couponInput.value = coupon.code;
                        applyCouponBtn.click();
                    });
                    const offer = coupon.description || coupon.label.replace(/^GET /, '').toLowerCase();
                    line.append('Use code ', code, offer ? ` – ${offer}` : '');
                    return line;
                }));
                hint.hidden = !coupons.length;
            })
            .catch(error => console.warn('Unable to load coupon offers:', error));
    }

    function initCheckout() {
        applyDraft();
        renderCouponHint();
        if (appliedCoupon) couponInput.value = appliedCoupon;
        renderSummary();
        if (<?= json_encode($checkoutAuthenticated) ?>) void applySavedCustomerDetails();
        document.getElementById('continueAsGuest')?.addEventListener('click', () => {
            document.getElementById('checkoutAccountOptions')?.remove();
            document.getElementById('full_name')?.focus();
        });
        if (getCart().items.length) void refreshQuote();

        form.addEventListener('submit', submitCheckout);
        form.addEventListener('input', saveDraft);
        // Some coupons depend on the customer's email; re-check when it changes.
        form.querySelector('[name="email"]')?.addEventListener('change', () => {
            if (appliedCoupon || couponInput.value.trim()) void refreshQuote();
        });
        applyCouponBtn.addEventListener('click', applyCoupon);
        couponInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (!appliedCoupon) applyCouponBtn.click();
            }
        });
        removeCouponBtn.addEventListener('click', removeCoupon);
        confirmPaymentBtn.addEventListener('click', () => {
            if (!reviewedQuote) return;
            confirmingOrder = true;
            bootstrap.Modal.getOrCreateInstance(shippingModalEl).hide();
            form.requestSubmit();
        });
        window.addEventListener('nivis-cart:updated', () => {
            reviewedQuote = null;
            renderSummary();
            if (getCart().items.length) void refreshQuote();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCheckout, { once: true });
    } else {
        initCheckout();
    }
})();
</script>

<?php include 'footer.php'; ?>
