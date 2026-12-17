(function() {
    const climateCollections = new Set([
        'climate-tropical-humid',
        'climate-hot-dry',
        'climate-cold-dry'
    ]);
    const allProductsCollections = new Set(['all', 'all-products', 'products']);
    const skinCareCollections = new Set([
        'sunscreen',
        'brightening',
        'acne',
        'hyper-pigmentation',
        'anti-ageing',
        'dehydration'
    ]);
    const careCollections = new Set(['skin-care', 'foot-care', 'baby-care', 'hair-care']);
    const spotlightCollections = new Set([
        ...climateCollections,
        ...skinCareCollections,
        ...careCollections,
        ...allProductsCollections
    ]);
    let activeProductRefresh = false;
    window.toggleFilter = toggleFilter;
    window.updatePrice = updatePrice;

    injectDynamicProductStyles();
    document.addEventListener('pointerover', loadAlternateImage);
    document.addEventListener('focusin', loadAlternateImage);
    start();

    function loadAlternateImage(event) {
        if (event.type === 'pointerover' && event.pointerType === 'touch') return;
        const wrap = event.target.closest('.product-card, .spotlight-card')?.querySelector('.product-img-wrap.has-pending-alternate');
        const image = wrap?.querySelector('img[data-hover-image]');
        if (!image) return;

        image.addEventListener('load', () => {
            wrap.classList.remove('has-pending-alternate');
        }, { once: true });
        image.src = image.dataset.hoverImage;
        delete image.dataset.hoverImage;
    }

    function start() {
        if (document.querySelector('[data-backend-category]')) return;

        const grid = document.getElementById('productsGrid');
        const count = document.getElementById('productCount');
        const footer = document.querySelector('.nivis_footer_new_section, .footer_section');
        const categoryKey = getCategoryKey();

        bindFilterHeaders();

        if (!categoryKey) return;

        if (grid) {
            if (skinCareCollections.has(categoryKey) || careCollections.has(categoryKey)) {
                const productGridWrap = grid.closest('.product-grid-wrap');
                if (productGridWrap) {
                    productGridWrap.classList.add('care-products-page', 'skincare-style-products-page', 'care-collection-products-page');
                }
            }
            if (allProductsCollections.has(categoryKey)) {
                const productGridWrap = grid.closest('.product-grid-wrap');
                if (productGridWrap) {
                    productGridWrap.classList.add('all-products-theme');
                }
            }
            if (climateCollections.has(categoryKey)) {
                const productGridWrap = grid.closest('.product-grid-wrap');
                if (productGridWrap) {
                    productGridWrap.classList.add('care-products-page', 'skincare-style-products-page');
                    productGridWrap.classList.add('climate-products-page');
                }
            }
            bindSpotlightStyleProductCart(grid);
            patchCaseInsensitiveFilters();
            const saved = document.getElementById('categoryCatalogSnapshot');
            if (!saved) {
                showLoadingState(grid, count);
                document.body.classList.add('dynamic-products-loading');
            }
            loadProductsForExistingGrid(categoryKey, grid, count, saved ? JSON.parse(saved.textContent) : null);
            return;
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start, { once: true });
            return;
        }

        loadProductsForContentPage(categoryKey, footer);
    }

    function getCategoryKey() {
        const urlParams = new URLSearchParams(window.location.search);
        const category = urlParams.get('category');

        if (category) {
            return String(category).trim().toLowerCase().replace(/_/g, '-');
        }

        const file = window.location.pathname.split('/').pop() || '';
        return file.replace(/\.php$/i, '').replace(/_/g, '-').toLowerCase();
    }

    function supportsContentPageEmptyState(category) {
        return new Set([
            'bakuchiol',
            'centella-asiatica',
            'coenzyme-q10',
            'ferulic-acid',
            'n-acetyl-glucosamine',
            'panthenol',
            'pentavitin',
            'peptazin',
            'peptide',
            'polyglutamic-acid',
            'shea-butter',
            'squalane',
            'tasmanian-pepper',
            'tyrobrigh'
        ]).has(String(category || '').toLowerCase());
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function(char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function apiUrl(path) {
        return new URL(path, window.location.href).href;
    }

    async function fetchCategoryProducts(category) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 18000);
        try {
            const response = await window.NivisCatalog.fetchCategory(category);
            if (!response.ok) throw new Error('Product request failed');
            const result = await response.json();
            if (result.error) throw new Error(result.error);
            return result;
        } finally {
            clearTimeout(timeout);
        }
    }

    async function loadProductsForExistingGrid(category, targetGrid, targetCount, saved) {
        let snapshot;
        function updateGrid(result) {
            const products = result.products || [];
            const nextSnapshot = JSON.stringify(products);
            if (nextSnapshot === snapshot) return;
            snapshot = nextSnapshot;
            renderIntoGrid(products, targetGrid, targetCount, result.category?.name || category);
        }

        if (saved) updateGrid(saved);
        try {
            updateGrid(await fetchCategoryProducts(category));
        } catch (error) {
            if (!saved) {
                document.body.classList.remove('dynamic-products-loading');
                document.body.classList.add('dynamic-products-ready');
                const message = error.name === 'AbortError' ? 'Product loading timed out. Please try again.' : error.message;
                targetGrid.innerHTML = `<div class="alert alert-danger w-100">${escapeHtml(message || 'Products loading failed.')}</div>`;
                if (targetCount) targetCount.textContent = '0 products';
            }
        }

        window.setInterval(async () => {
            if (document.hidden || activeProductRefresh) return;
            activeProductRefresh = true;

            try {
                updateGrid(await fetchCategoryProducts(category));
            } catch (error) {
                console.error('Unable to refresh category products:', error);
            } finally {
                activeProductRefresh = false;
            }
        }, 60000);
    }

    function showLoadingState(targetGrid, targetCount) {
        targetGrid.innerHTML = `
            <div class="text-center w-100 py-5">
                <div class="spinner-border text-dark" role="status"></div>
                <p class="mt-2 mb-0">Loading products...</p>
            </div>
        `;

        if (targetCount) {
            targetCount.textContent = 'Loading products...';
        }
    }

    function slugify(value) {
        return String(value ?? '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function productTokens(value) {
        return Array.from(new Set(splitFilterLabels(value).map(slugify).filter(Boolean))).join(' ');
    }

    function checkedFilterValues(selector) {
        return [...document.querySelectorAll(`${selector} input:checked`)]
            .map(input => slugify(input.value))
            .filter(Boolean);
    }

    function datasetTokens(card, key) {
        return String(card.dataset[key] || '')
            .toLowerCase()
            .split(/\s+/)
            .filter(Boolean);
    }

    function patchCaseInsensitiveFilters() {
        if (!document.getElementById('priceRange') || window.__dynamicProductFiltersPatched) return;

        window.__dynamicProductFiltersPatched = true;
        window.applyFilters = function() {
            const priceRange = document.getElementById('priceRange');
            const priceMin = document.getElementById('priceMin');
            const priceMax = document.getElementById('priceMax');
            const productCount = document.getElementById('productCount');
            const cards = document.querySelectorAll('#productsGrid .product-card, #productsGrid .spotlight-card[data-product-id]');
            const selectedGroups = ['concern', 'ingredient', 'type'].map(key => ({
                key,
                values: checkedFilterValues(`#filter-${key}`)
            }));

            if (!priceRange || !priceMin || !priceMax) return;

            let minPrice = parseInt(priceMin.value, 10);
            let maxPrice = parseInt(priceMax.value, 10);
            const rangeMax = parseInt(priceRange.max, 10) || 0;

            if (Number.isNaN(minPrice)) minPrice = 0;
            if (Number.isNaN(maxPrice)) maxPrice = rangeMax;

            minPrice = Math.max(0, minPrice);
            maxPrice = Math.max(minPrice, maxPrice);

            priceMin.value = minPrice;
            priceMax.value = maxPrice;
            priceRange.value = maxPrice;
            updateRangeBackground(priceRange);

            let visibleCount = 0;
            cards.forEach(card => {
                const cardPrice = Number(card.dataset.price || card.dataset.productPrice || 0) || 0;
                const matchesGroups = selectedGroups.every(({ key, values }) => {
                    const tokens = datasetTokens(card, key);
                    return values.length === 0 || values.some(value => tokens.includes(value));
                });
                const shouldShow = cardPrice >= minPrice && cardPrice <= maxPrice && matchesGroups;
                card.classList.toggle('hidden', !shouldShow);
                card.style.display = shouldShow ? '' : 'none';
                if (shouldShow) visibleCount++;
            });

            if (productCount) {
                productCount.textContent = `${visibleCount} product${visibleCount !== 1 ? 's' : ''}`;
            }
        };
    }

    function toggleFilter(header) {
        const body = header.nextElementSibling;
        if (!body) return;
        const icon = header.querySelector('.toggle-icon');
        const isOpen = body.classList.toggle('open');
        if (icon) icon.textContent = isOpen ? '−' : '+';
    }

    function updatePrice(val) {
        const priceMin = document.getElementById('priceMin');
        const priceMax = document.getElementById('priceMax');
        const priceRange = document.getElementById('priceRange');

        if (priceMax) priceMax.value = val;
        if (priceMin && !priceMin.value) priceMin.value = '0';
        if (priceRange) {
            priceRange.value = val;
            updateRangeBackground(priceRange);
        }
    }

    function updateRangeBackground(rangeInput) {
        if (!rangeInput) return;

        const min = Number(rangeInput.min || 0);
        const max = Number(rangeInput.max || 100);
        const value = Number(rangeInput.value || 0);
        const percent = max > min ? ((value - min) / (max - min)) * 100 : 100;

        rangeInput.style.setProperty('--range-progress', `${Math.min(Math.max(percent, 0), 100)}%`);
    }

    function syncPriceSliderForProducts(products) {
        const rangeInput = document.getElementById('priceRange');
        const priceMax = document.getElementById('priceMax');
        const priceMin = document.getElementById('priceMin');

        if (!rangeInput) return;

        const productPrices = products
            .map(productPriceNumber)
            .filter(price => price > 0);

        const highestPrice = productPrices.length ? Math.max(...productPrices) : Number(rangeInput.max || 1500);
        const newMax = Math.max(1500, Math.ceil(highestPrice + 100));

        const previousMax = Number(rangeInput.max || 1500);
        const currentValue = Number(rangeInput.value);
        rangeInput.max = newMax;
        if (currentValue >= previousMax || currentValue <= 0 || currentValue > newMax) {
            rangeInput.value = newMax;
        }

        if (priceMax) priceMax.value = rangeInput.value;
        if (priceMin && !priceMin.value) priceMin.value = '0';
        updateRangeBackground(rangeInput);
    }

    function bindPriceInputs() {
        const priceMin = document.getElementById('priceMin');
        const priceMax = document.getElementById('priceMax');
        const priceRange = document.getElementById('priceRange');

        if (priceMin && !priceMin.dataset.bound) {
            priceMin.dataset.bound = 'true';
            priceMin.addEventListener('input', () => {
                if (priceRange) {
                    updateRangeBackground(priceRange);
                }
                if (typeof window.applyFilters === 'function') {
                    window.applyFilters();
                }
            });
        }

        if (priceMax && !priceMax.dataset.bound) {
            priceMax.dataset.bound = 'true';
            priceMax.addEventListener('input', () => {
                if (priceRange) {
                    priceRange.value = priceMax.value;
                    updateRangeBackground(priceRange);
                }
                if (typeof window.applyFilters === 'function') {
                    window.applyFilters();
                }
            });
        }

        if (priceRange && !priceRange.dataset.bound) {
            priceRange.dataset.bound = 'true';
            priceRange.addEventListener('input', () => {
                updatePrice(priceRange.value);
                if (typeof window.applyFilters === 'function') {
                    window.applyFilters();
                }
            });
        }
    }

    function productPriceNumber(product) {
        return Number(String(product.priceNumber || product.price || '0').replace(/,/g, '').replace(/[^0-9.]/g, '')) || 0;
    }

    function productPriceLabel(product) {
        const amount = productPriceNumber(product);
        return amount ? `₹${amount.toLocaleString('en-IN')}` : '₹0';
    }

    window.toggleFilter = toggleFilter;
    window.updatePrice = updatePrice;

    function bindFilterHeaders() {
        document.querySelectorAll('.filter-group-header').forEach(header => {
            if (header.dataset.filterBound === 'true') return;

            header.removeAttribute('onclick');
            header.dataset.filterBound = 'true';
            header.addEventListener('click', () => {
                const body = header.nextElementSibling;
                if (!body) return;

                const icon = header.querySelector('.toggle-icon');
                const group = header.closest('.filter-group');
                const isOpen = !body.classList.contains('open');

                body.classList.toggle('open', isOpen);
                if (group) group.classList.toggle('is-open', isOpen);
                if (icon) icon.textContent = isOpen ? '-' : '+';
            });
        });
    }

    function injectDynamicProductStyles() {
        if (document.getElementById('dynamicProductCardStyles')) return;

        const style = document.createElement('style');
        style.id = 'dynamicProductCardStyles';
        style.textContent = `
            .product-card { isolation: isolate; }
            .product-card a { color: inherit; text-decoration: none; }
            .product-img-wrap img {
                background: #f6f6f6;
            }
            .product-hover-popover {
                position: absolute;
                left: 10px;
                right: 10px;
                bottom: 10px;
                z-index: 4;
                padding: 12px;
                border: 1px solid rgba(10, 43, 74, .12);
                border-radius: 6px;
                background: rgba(255, 255, 255, .98);
                box-shadow: 0 14px 35px rgba(10, 43, 74, .16);
                opacity: 0;
                pointer-events: none;
                transform: translateY(12px) scale(.98);
                transition: opacity .22s ease, transform .22s ease;
            }
            .product-card:hover { z-index: 5; }
            .product-card:hover .product-hover-popover,
            .product-card:focus-within .product-hover-popover {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            .product-hover-popover__title {
                margin-bottom: 4px;
                color: #0a2b4a;
                font-size: 12px;
                font-weight: 700;
                line-height: 1.25;
            }
            .nivis-theme .product-hover-popover p.product-hover-popover__text {
                display: -webkit-box !important;
                margin: 0 0 6px;
                color: #555;
                font-size: 10px !important;
                line-height: 1.3 !important;
                -webkit-box-orient: vertical;
                -webkit-line-clamp: 3;
                overflow: hidden !important;
            }
            .product-hover-popover__meta {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
            }
            .product-hover-popover__meta > span {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-height: 28px;
                max-width: 100%;
                padding: 3px 7px;
                border-radius: 999px;
                background: #f2f5f7;
                color: #0a2b4a;
                font-size: 10px;
                font-weight: 600;
                line-height: 1.4;
            }
            .skincare-style-products-page .products-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 24px;
            }
            .care-collection-products-page .products-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 20px 16px;
            }
            .skincare-style-products-page .spotlight-card {
                min-width: 0;
            }
            .skincare-style-products-page .climate-product-image-wrap {
                position: relative;
                width: 100%;
                aspect-ratio: 1 / 1;
                margin-bottom: 1rem;
                overflow: hidden;
                border: 1px solid rgba(162, 215, 239, .16);
                border-radius: 12px;
                background: #082f49;
            }
            .skincare-style-products-page .climate-product-image-wrap img {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                margin: 0 !important;
                object-fit: contain;
                transition: opacity .25s ease, transform .45s ease;
            }
            .skincare-style-products-page .climate-product-image-secondary {
                opacity: 0;
            }
            .skincare-style-products-page .climate-product-image-wrap:hover .climate-product-image-secondary {
                opacity: 1;
            }
            .climate-products-page .care-products-coming-soon {
                grid-column: auto;
            }
            @media (max-width: 991.98px) {
                .skincare-style-products-page .products-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }
            @media (max-width: 575.98px) {
                .skincare-style-products-page .products-grid {
                    grid-template-columns: minmax(0, 1fr);
                }
            }
            @media (hover: none) {
                .product-hover-popover { display: none; }
            }
        `;
        document.head.appendChild(style);
    }

    function bindSpotlightStyleProductCart(targetGrid) {
        if (targetGrid.dataset.spotlightStyleCartBound === 'true') return;

        targetGrid.dataset.spotlightStyleCartBound = 'true';
        targetGrid.addEventListener('click', event => {
            const button = event.target.closest('.spotlight-card__btn');
            if (!button || !window.NivisCart) return;

            const card = button.closest('[data-product-id]');
            const product = card && window.NivisCart.fromCard(card);
            if (!product) return;

            if (typeof window.addProductToCart === 'function') {
                window.addProductToCart(product);
                return;
            }

            window.NivisCart.add(product, 1);
            const drawer = document.getElementById('cartDrawer');
            if (drawer && window.bootstrap) {
                window.bootstrap.Offcanvas.getOrCreateInstance(drawer).show();
            }
        });
    }

    function spotlightStyleProductCard(product) {
        const name = product.name || 'Product';
        const fallbackImage = './assets/img/product.webp';
        const primaryImage = (product.images && product.images.length > 0)
            ? product.images[0]
            : (product.imageUrl || fallbackImage);
        const secondaryImage = (product.images && product.images.length > 1)
            ? product.images[1]
            : (product.secondaryImageUrl || primaryImage);
        const key = product.urlKey || product.url_key || product.sku || product.id || name;
        const link = `product-detail.php?product=${encodeURIComponent(key)}`;
        const subtitle = product.subtitle || product.displayConcern || product.concern || product.category || 'Skincare';
        const size = product.size ? `<span class="spotlight-product-size">${escapeHtml(product.size)}</span>` : '';
        const priceNumber = productPriceNumber(product);
        const priceLabel = window.NivisPricing.html(priceNumber, product);
        const concernTokens = productTokens(labelFromProduct(product, 'concern'));
        const ingredientTokens = productTokens(labelFromProduct(product, 'ingredient'));
        const typeTokens = productTokens(labelFromProduct(product, 'type'));

        return `
            <div class="spotlight-card product-card"
                data-product-id="${escapeHtml(key)}"
                data-sku="${escapeHtml(product.sku || '')}"
                data-product-name="${escapeHtml(name)}"
                data-product-price="${escapeHtml(priceNumber)}"
                data-product-image="${escapeHtml(primaryImage)}"
                data-price="${escapeHtml(priceNumber)}"
                data-concern="${escapeHtml(concernTokens)}"
                data-ingredient="${escapeHtml(ingredientTokens)}"
                data-type="${escapeHtml(typeTokens)}">
                <a href="${escapeHtml(link)}">
                    <div class="product-img-wrap spotlight-image-wrap mb-3 has-pending-alternate">
                        <img class="img-primary" src="${escapeHtml(primaryImage)}" alt="${escapeHtml(name)}" loading="lazy" decoding="async"
                            onerror="this.onerror=null;this.src='${fallbackImage}';">
                        <img class="img-secondary" data-hover-image="${escapeHtml(secondaryImage)}" alt="" decoding="async">
                    </div>
                    <h6 class="fw-bold"><span class="spotlight-product-name" title="${escapeHtml(name)}">${escapeHtml(name)}</span> ${size}</h6>
                    <p class="small text-muted mb-2">${escapeHtml(subtitle)}</p>
                    <div class="spotlight-card__price mb-3"><span class="ms-1">${priceLabel}</span></div>
                </a>
                <div class="spotlight-card__popover">
                    <div class="spotlight-card__popover-title">${escapeHtml(name)}</div>
                    <p class="spotlight-card__popover-text">${escapeHtml(subtitle)}</p>
                    <div class="spotlight-card__popover-meta">${escapeHtml(product.type || 'Product')} ${product.size ? `• ${escapeHtml(product.size)}` : ''} • <span class="nivis-product-price">${priceLabel}</span></div>
                </div>
                <button type="button" class="spotlight-card__btn w-100 rounded-0">ADD TO CART</button>
            </div>
        `;
    }

    function spotlightStyleComingSoonCard() {
        return `
            <div class="spotlight-card care-products-coming-soon" role="status">
                <div class="care-products-coming-soon__content">
                    <span class="care-products-coming-soon__icon" aria-hidden="true">+</span>
                    <h3>More Products Coming Soon</h3>
                </div>
            </div>
        `;
    }

    function emptyProductsCard(categoryName) {
        const collectionName = String(categoryName || 'this collection')
            .trim()
            .replace(/[-_]+/g, ' ')
            .replace(/\b[a-z]/g, letter => letter.toUpperCase());

        return `
            <div class="products-coming-soon" role="status" aria-live="polite">
                <div class="products-coming-soon__glow" aria-hidden="true"></div>
                <div class="products-coming-soon__icon" aria-hidden="true">
                    <i class="bi bi-stars"></i>
                </div>
                <span class="products-coming-soon__eyebrow">Coming soon</span>
                <h2>New products are coming soon</h2>
                <p class="products-coming-soon__message">
                    Products for <strong>${escapeHtml(collectionName)}</strong> will be updated soon.
                    We are carefully preparing the collection, so please check back shortly.
                </p>
                <div class="products-coming-soon__question">
                    <span>What would you love to see in this collection?</span>
                    <a href="contact.php" class="products-coming-soon__cta">
                        Tell us <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        `;
    }

    async function loadProductsForContentPage(category, targetFooter) {
        if (!targetFooter) return;

        try {
            const result = await fetchCategoryProducts(category);
            const products = result.products || [];
            const categoryName = result.category?.name || category;

            if (products.length === 0 && !supportsContentPageEmptyState(category)) return;

            const section = document.createElement('section');
            section.className = 'products-availability-section py-5';
            section.innerHTML = `
                <div class="container">
                    <div class="product-grid-wrap">
                        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                            <h2 class="fw-bold mb-0">${escapeHtml(categoryName)}</h2>
                            <div class="product-count">${products.length} product${products.length !== 1 ? 's' : ''}</div>
                        </div>
                        <div class="products-grid">
                            ${products.length ? products.map(productCard).join('') : emptyProductsCard(categoryName)}
                        </div>
                    </div>
                </div>
            `;
            targetFooter.parentNode.insertBefore(section, targetFooter);
        } catch (error) {
            console.error(error);
        }
    }

    function uniqueProducts(products) {
        const seen = new Set();
        return products.filter(product => {
            const keys = Object.entries({ id: product.id, sku: product.sku, url: product.urlKey || product.url_key })
                .map(([field, value]) => [field, String(value ?? '').trim().toLowerCase()])
                .filter(([, value]) => value)
                .map(([field, value]) => `${field}:${value}`);
            const primaryImage = product.images?.[0] || product.imageUrl || '';
            const imageFile = primaryImage.split(/[?#]/)[0].split('/').pop().toLowerCase();
            if (imageFile && !/^(product|logo|placeholder)\./.test(imageFile)) keys.push(`image:${imageFile}`);

            // These products have appeared under multiple catalog URLs.
            if (keys.some(key => /^(url|sku):(?:nluv01|b-uv-best-sunscreen-gel-spf-50-pa)$/.test(key))) {
                keys.push('product:uv-best-sunscreen-gel');
            }
            if (keys.some(key => /^url:olnatures-advanced-foaming-face-wash(?:es)?$/.test(key))) {
                keys.push('product:olnatures-foaming-face-wash');
            }
            if (!keys.length && product.name) keys.push(`name:${slugify(product.name)}:${slugify(product.size)}`);

            const duplicate = keys.some(key => seen.has(key));
            keys.forEach(key => seen.add(key));
            return !duplicate;
        });
    }

    function orderAllProducts(products) {
        const sections = [
            /\bsunscreens?\b/,
            /\b(?:face wash(?:es)?|face cleanser(?:s)?)\b/,
            /\b(?:moisturi[sz]ers?|moisturi[sz]ing|hydrofresh|night cream)\b/,
            /\bglofine?\b/,
            /\b(?:hair|folilock|shampoo|scalp)\b/,
            /\bbab(?:y|ies)\b/,
            /\b(?:foot|feet)\b/
        ].map(match => ({ match, products: [] }));
        const otherProducts = { products: [] };
        const matchingOrder = [...sections.slice(3), ...sections.slice(0, 3)];

        products.forEach(product => {
            const description = [product.name, product.type, product.category, product.sku, product.urlKey || product.url_key]
                .map(value => slugify(value).replace(/-/g, ' ')).filter(Boolean).join(' ');
            const section = matchingOrder.find(entry => entry.match.test(description)) || otherProducts;
            section.products.push(product);
        });

        return [...sections, otherProducts].flatMap(section => section.products);
    }

    function renderIntoGrid(products, targetGrid, targetCount, categoryName) {
        document.body.classList.remove('dynamic-products-loading');
        document.body.classList.add('dynamic-products-ready');

        if (targetGrid.hasAttribute('data-all-products')) {
            const catalog = orderAllProducts(uniqueProducts(products));
            targetGrid.innerHTML = catalog.length
                ? catalog.map(spotlightStyleProductCard).join('')
                : '<p class="text-center py-4 w-100" role="status">No products available.</p>';
            return;
        }

        const titleEl = document.getElementById('categoryPageTitle');
        const sidebarTitleEl = document.getElementById('sidebarTitle');
        
        if (titleEl && categoryName) {
            titleEl.textContent = categoryName;
        }
        if (sidebarTitleEl && categoryName) {
            sidebarTitleEl.textContent = categoryName;
        }

        if (!products.length) {
            populateDynamicFilters([]);
            targetGrid.innerHTML = emptyProductsCard(categoryName);
            if (targetCount) targetCount.textContent = '0 products';
            return;
        }

        populateDynamicFilters(products);
        syncPriceSliderForProducts(products);
        bindPriceInputs();
        targetGrid.innerHTML = spotlightCollections.has(getCategoryKey())
            ? products.map(spotlightStyleProductCard).join('') + spotlightStyleComingSoonCard()
            : products.map(productCard).join('') + `
                <div class="product-coming-soon-card" role="status">
                    <div>
                        <span class="product-coming-soon-card__icon" aria-hidden="true">+</span>
                        <h2>More Products Coming Soon</h2>
                    </div>
                </div>`;
        if (targetCount) {
            targetCount.textContent = `${products.length} product${products.length !== 1 ? 's' : ''}`;
        }

        if (typeof window.applyFilters === 'function' && document.getElementById('priceRange')) {
            try {
                window.applyFilters();
            } catch (error) {
                console.warn('Product filters skipped:', error.message);
            }
        }
    }

    function labelFromProduct(product, field) {
        if (field === 'concern') {
            return product.displayConcern || product.concern || product.category || '';
        }

        return product[field] || '';
    }

    function splitFilterLabels(label) {
        return String(label || '')
            .split(/[,/|]+/)
            .map(item => item.trim())
            .filter(Boolean);
    }

    function addFilterOption(options, label) {
        const cleanLabel = String(label || '').trim();
        const key = slugify(cleanLabel);

        if (!key) return;

        if (!options.has(key)) {
            options.set(key, {
                label: cleanLabel,
                count: 0
            });
        }

        options.get(key).count++;
    }

    function addProductFilterOptions(options, product, field) {
        const categoryKey = slugify(product.category || '');
        const labels = splitFilterLabels(labelFromProduct(product, field));

        labels.forEach(label => {
            const labelKey = slugify(label);

            if (!labelKey || labelKey === categoryKey) {
                return;
            }

            addFilterOption(options, label);
        });
    }

    function renderFilterGroup(groupId, products, field) {
        const group = document.getElementById(groupId);
        if (!group) return;
        const selected = new Set(Array.from(group.querySelectorAll('input:checked'), input => input.value));

        const options = new Map();
        products.forEach(product => addProductFilterOptions(options, product, field));

        if (options.size === 0) {
            group.innerHTML = '<p class="filter-empty">No filters available</p>';
            return;
        }

        group.innerHTML = [...options.entries()]
            .sort((a, b) => a[1].label.localeCompare(b[1].label))
            .map(([value, option]) => `
                <label>
                    <input type="checkbox" value="${escapeHtml(value)}"${selected.has(value) ? ' checked' : ''}>
                    ${escapeHtml(option.label)}
                    <span class="count">(${option.count})</span>
                </label>
            `)
            .join('');

        group.querySelectorAll('input[type="checkbox"]').forEach(input => {
            input.addEventListener('change', () => {
                if (typeof window.applyFilters === 'function') {
                    window.applyFilters();
                }
            });
        });
    }

    function populateDynamicFilters(products) {
        renderFilterGroup('filter-concern', products, 'concern');
        renderFilterGroup('filter-ingredient', products, 'ingredient');
        renderFilterGroup('filter-type', products, 'type');
    }

    function productCard(product) {
        const concernTokens = productTokens(labelFromProduct(product, 'concern'));
        const ingredientTokens = productTokens(labelFromProduct(product, 'ingredient'));
        const typeTokens = productTokens(labelFromProduct(product, 'type'));
        const popupText = product.subtitle || product.concern || product.category || 'Skincare';
        const fallbackImage = './assets/img/product.webp';
        const primaryImage = (product.images && product.images.length > 0) ? product.images[0] : (product.imageUrl || fallbackImage);
        const secondaryImage = (product.images && product.images.length > 1) ? product.images[1] : (product.secondaryImageUrl || primaryImage);
        const productKey = product.urlKey || product.url_key || product.sku || product.id || product.name || '';
        const detailHref = `product-detail.php?product=${encodeURIComponent(productKey)}`;
        const productSize = product.size || '';
        const priceNumber = productPriceNumber(product);
        const priceLabel = window.NivisPricing.html(priceNumber, product);

        return `
            <div class="product-card"
                data-product-id="${escapeHtml(productKey)}"
                data-sku="${escapeHtml(product.sku || '')}"
                data-product-name="${escapeHtml(product.name || 'Product')}"
                data-product-price="${escapeHtml(priceNumber)}"
                data-product-image="${escapeHtml(primaryImage)}"
                data-price="${escapeHtml(priceNumber)}"
                data-concern="${escapeHtml(concernTokens)}"
                data-ingredient="${escapeHtml(ingredientTokens)}"
                data-type="${escapeHtml(typeTokens)}">

                <a href="${escapeHtml(detailHref)}">
                    <div class="product-img-wrap has-pending-alternate">
                        <img class="img-primary" src="${escapeHtml(primaryImage)}" alt="${escapeHtml(product.name)}" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='${fallbackImage}';" />
                        <img class="img-secondary" data-hover-image="${escapeHtml(secondaryImage)}" alt="" decoding="async" />
                        <div class="product-hover-popover">
                            <div class="product-hover-popover__title">${escapeHtml(product.name)}</div>
                            <p class="product-hover-popover__text">${escapeHtml(popupText)}</p>
                            <div class="product-hover-popover__meta">
                                <span>${escapeHtml(product.type || 'Product')}</span>
                                ${productSize ? `<span>${escapeHtml(productSize)}</span>` : ''}
                            </div>
                        </div>
                    </div>

                    <div class="product-info">
                        <div class="product-name">${escapeHtml(product.name)}${productSize ? ` <span class="spotlight-product-size">${escapeHtml(productSize)}</span>` : ''}</div>
                        <div class="product-sub">${escapeHtml(product.subtitle || product.concern || 'Skincare')}</div>
                        ${priceLabel ? `<div class="product-price">${priceLabel}</div>` : ''}
                    </div>
                </a>

                <button class="btn-cart">Add to Cart</button>
            </div>
        `;
    }
})();
