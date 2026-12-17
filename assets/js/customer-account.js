// Navbar account menu and the Login / Sign Up dialog (footer.php #accountModal).
// Talks to customer_account.php, which stores accounts in the NIVIS backend.
(() => {
    const endpoint = 'customer_account.php';
    const modalEl = document.getElementById('accountModal');
    if (!modalEl) return;

    const titleEl = document.getElementById('accountModalTitle');
    const errorEl = document.getElementById('accountError');
    const loginForm = document.getElementById('accountLoginForm');
    const signupForm = document.getElementById('accountSignupForm');
    const tabs = document.getElementById('accountTabs');
    const signupSuccess = document.getElementById('accountSignupSuccess');
    const pinInput = document.getElementById('accountSignupPostcode');
    const stateSelect = document.getElementById('accountSignupState');
    const cityInput = document.getElementById('accountSignupCity');
    const pinStatus = document.getElementById('accountPinStatus');
    const guestMenu = document.getElementById('accountMenuGuest');
    const customerMenu = document.getElementById('accountMenuCustomer');
    let autoCity = '';
    let pinRequest = 0;

    function modal() {
        return window.bootstrap ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    }

    function showError(message) {
        errorEl.textContent = message || '';
        errorEl.hidden = !message;
    }

    function showTab(tab) {
        const signup = tab === 'signup';
        tabs.hidden = false;
        signupSuccess.hidden = true;
        loginForm.hidden = signup;
        signupForm.hidden = !signup;
        titleEl.textContent = signup ? 'Create your account' : 'Login';
        modalEl.querySelectorAll('.nivis-account-tab').forEach(button => {
            const active = button.dataset.accountTab === tab;
            button.classList.toggle('active', active);
            button.setAttribute('aria-selected', String(active));
        });
        showError('');
    }

    function openAccount(tab) {
        showTab(tab);
        // Close the Account Dashboard drawer first, so its focus trap does not fight the dialog's.
        const drawer = document.getElementById('accountDrawer');
        if (drawer?.classList.contains('show') && window.bootstrap) {
            drawer.addEventListener('hidden.bs.offcanvas', () => modal()?.show(), { once: true });
            bootstrap.Offcanvas.getOrCreateInstance(drawer).hide();
            return;
        }
        modal()?.show();
    }

    function renderMenu(customer) {
        if (!guestMenu || !customerMenu) return;
        guestMenu.hidden = Boolean(customer);
        customerMenu.hidden = !customer;
        if (customer) {
            customerMenu.querySelector('[data-account-name]').textContent = customer.full_name;
            customerMenu.querySelector('[data-account-email]').textContent = customer.email;
            customerMenu.querySelector('[data-account-phone]').textContent = customer.phone ? `+91 ${customer.phone}` : '';
            customerMenu.querySelector('[data-account-address]').textContent = [
                customer.address_line, customer.city, customer.state, customer.postcode
            ].filter(Boolean).join(', ');
        }
        document.getElementById('accountMenuButton')?.classList.toggle('is-signed-in', Boolean(customer));
    }

    async function send(payload) {
        if (!window.isSecureContext) throw new Error('Open the storefront over HTTPS to use your account.');
        let response;
        try {
            response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Nivis-Account': '1' },
                body: JSON.stringify(payload)
            });
        } catch (error) {
            throw new Error('Could not connect. Check your internet connection and try again.');
        }
        const result = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(result.error || 'Something went wrong. Please try again.');
        return result;
    }

    function onCheckout() {
        return /checkout(\.php)?$/.test(location.pathname);
    }

    function signedIn(customer, registered) {
        renderMenu(customer);
        loginForm.reset();
        signupForm.reset();
        autoCity = '';
        pinRequest++;
        if (registered) {
            tabs.hidden = true;
            loginForm.hidden = true;
            signupForm.hidden = true;
            titleEl.textContent = 'Thank you for signing up!';
            document.getElementById('accountSuccessEmail').textContent = customer.email;
            signupSuccess.hidden = false;
            const continueLink = document.getElementById('accountContinueHome');
            if (onCheckout()) {
                // Signed up from checkout: go back there so the shipping form fills from the new account.
                let reloading = false;
                const backToCheckout = () => { if (!reloading) { reloading = true; location.reload(); } };
                continueLink.textContent = 'Continue to checkout';
                continueLink.addEventListener('click', event => { event.preventDefault(); backToCheckout(); });
                modalEl.addEventListener('hidden.bs.modal', backToCheckout, { once: true });
                setTimeout(backToCheckout, 5000);
            } else {
                setTimeout(() => location.replace('index.php'), 5000);
            }
            continueLink.focus();
            return;
        }
        modal()?.hide();
        // Checkout fills the shipping form from the account, so load it again.
        if (onCheckout()) location.reload();
    }

    async function submitForm(payload, button) {
        showError('');
        const label = button.textContent;
        button.disabled = true;
        button.textContent = 'Please wait…';
        try {
            const result = await send(payload);
            signedIn(result.customer, payload.action === 'register');
        } catch (error) {
            showError(error.message);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    }

    // First invalid field's own message, so the shopper sees what to fix.
    function firstInvalid(form) {
        const field = Array.from(form.elements).find(element => element.willValidate && !element.checkValidity());
        if (!field) return null;
        const label = form.querySelector(`label[for="${field.id}"]`)?.textContent.trim() || 'This field';
        if (field.validity.valueMissing) return [field, `Enter your ${label.toLowerCase()}.`];
        if (field.name === 'phone') return [field, 'Enter a valid 10-digit mobile number.'];
        if (field.name === 'postcode') return [field, 'Enter a valid 6-digit pincode.'];
        if (field.name === 'password') return [field, 'Use a password of at least 15 characters.'];
        return [field, `Check your ${label.toLowerCase()}.`];
    }

    loginForm.addEventListener('submit', event => {
        event.preventDefault();
        const invalid = firstInvalid(loginForm);
        if (invalid) {
            showError(invalid[1]);
            invalid[0].focus();
            return;
        }
        const data = new FormData(loginForm);
        void submitForm({ action: 'login', identifier: data.get('identifier').trim(), password: data.get('password') },
            loginForm.querySelector('[type="submit"]'));
    });

    signupForm.addEventListener('submit', event => {
        event.preventDefault();
        const invalid = firstInvalid(signupForm);
        if (invalid) {
            showError(invalid[1]);
            invalid[0].focus();
            return;
        }
        const data = Object.fromEntries(new FormData(signupForm).entries());
        if (data.password !== data.confirm_password) {
            showError('The passwords do not match.');
            document.getElementById('accountSignupConfirm').focus();
            return;
        }
        delete data.confirm_password;
        Object.keys(data).forEach(key => { if (key !== 'password') data[key] = data[key].trim(); });
        void submitForm({ action: 'register', ...data }, signupForm.querySelector('[type="submit"]'));
    });

    // Pincode -> state (and city when India Post knows it), via address_lookup.php.
    async function lookupPin() {
        const pin = pinInput.value.trim();
        const request = ++pinRequest;
        if (!/^[1-9][0-9]{5}$/.test(pin)) {
            pinStatus.textContent = 'Enter your pincode to fill in the state.';
            return;
        }
        pinStatus.textContent = 'Finding your state…';
        try {
            const response = await fetch(`address_lookup.php?pin=${encodeURIComponent(pin)}`);
            const result = await response.json();
            if (request !== pinRequest) return;
            if (!response.ok || !result.state) throw new Error(result.error || 'Please select your state.');
            stateSelect.value = result.state;
            if (result.city && (!cityInput.value.trim() || cityInput.value === autoCity)) {
                cityInput.value = result.city;
                autoCity = result.city;
            }
            pinStatus.textContent = `State filled from pincode: ${result.state}${result.city ? `, ${result.city}` : ''}. You can change it if needed.`;
        } catch (error) {
            if (request === pinRequest) pinStatus.textContent = error.message || 'Please select your state.';
        }
    }

    pinInput.addEventListener('input', () => {
        pinInput.value = pinInput.value.replace(/\D/g, '').slice(0, 6);
        void lookupPin();
    });
    document.getElementById('accountSignupPhone').addEventListener('input', event => {
        event.target.value = event.target.value.replace(/\D/g, '').replace(/^(?:91|0)(?=\d{10})/, '').slice(0, 10);
    });

    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-account-open]');
        if (opener) {
            event.preventDefault();
            openAccount(opener.dataset.accountOpen);
            return;
        }
        const tab = event.target.closest('[data-account-tab]');
        if (tab && modalEl.contains(tab)) {
            showTab(tab.dataset.accountTab);
            (tab.dataset.accountTab === 'signup' ? signupForm : loginForm).querySelector('input')?.focus();
            return;
        }
        const toggle = event.target.closest('[data-toggle-password]');
        if (toggle) {
            const input = document.getElementById(toggle.dataset.togglePassword);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            toggle.querySelector('i')?.classList.toggle('bi-eye-slash', show);
            return;
        }
        const logout = event.target.closest('[data-account-logout]');
        if (logout) {
            logout.disabled = true;
            send({ action: 'logout' })
                .then(() => {
                    renderMenu(null);
                    if (onCheckout()) location.reload();
                })
                .catch(error => alert(error.message))
                .finally(() => { logout.disabled = false; });
        }
    });

    modalEl.addEventListener('shown.bs.modal', () => {
        (loginForm.hidden ? signupForm : loginForm).querySelector('input')?.focus();
    });

    fetch(endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store' })
        .then(response => response.ok ? response.json() : null)
        .then(result => renderMenu(result?.authenticated ? result.customer : null))
        .catch(() => renderMenu(null));
})();
