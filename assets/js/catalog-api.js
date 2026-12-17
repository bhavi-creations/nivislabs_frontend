/*
 * Product catalog, loaded from the NIVIS backend catalog API.
 *
 *   <base>api/categories.php                    -> { categories }
 *   <base>api/products.php?category&q&page&limit -> { products, pagination: { has_more } }
 *   <base>api/product.php?slug=<slug>            -> { product }
 *
 * <base> is window.NIVIS_CATALOG_API_BASE_URL (set by navbar.php from
 * backend_config.php). Image paths in API responses are resolved against it.
 *
 * API records are mapped to the product shape the storefront pages already
 * render (name, urlKey, price, priceNumber, imageUrl, images, category...).
 * Each fetch* helper resolves to a standard Response so page code can keep
 * calling response.ok / response.json(); failures surface as error statuses.
 */
(function () {
    'use strict';

    if (window.NivisCatalog) return;

    var DEFAULT_BASE_URL = 'https://nivislabsbackend.bhavicreations.com/';
    var PAGE_LIMIT = 100;      // Largest page the API allows.
    var MAX_PAGES = 50;        // Safety stop when following has_more.
    var REQUEST_TIMEOUT_MS = 15000;
    var LIST_CACHE_MS = 30000; // Lets several sections on one page share a request.
    var ALL_PRODUCTS = { '': true, all: true, 'all-products': true, products: true };

    var baseUrl = (function () {
        var configured = String(window.NIVIS_CATALOG_API_BASE_URL || DEFAULT_BASE_URL).trim();
        return new URL(configured.replace(/\/*$/, '/'), window.location.href).href;
    })();

    function apiUrl(path, params) {
        var url = new URL('api/' + path, baseUrl);
        Object.keys(params || {}).forEach(function (key) {
            var value = params[key];
            if (value !== undefined && value !== null && value !== '') url.searchParams.set(key, value);
        });
        return url.href;
    }

    function assetUrl(path) {
        if (!path) return '';
        try {
            return new URL(path, baseUrl).href;
        } catch (error) {
            return '';
        }
    }

    function CatalogError(message, status) {
        var error = new Error(message);
        error.status = status || 0;
        return error;
    }

    // GET a JSON endpoint. Rejects with error.status set to the HTTP status
    // (0 for network failures and timeouts).
    function getJson(path, params) {
        var controller = typeof AbortController === 'function' ? new AbortController() : null;
        var timer = controller ? setTimeout(function () { controller.abort(); }, REQUEST_TIMEOUT_MS) : null;

        return fetch(apiUrl(path, params), {
            headers: { Accept: 'application/json' },
            signal: controller ? controller.signal : undefined
        }).then(function (response) {
            return response.json().catch(function () { return null; }).then(function (body) {
                if (!response.ok || !body || typeof body !== 'object') {
                    throw CatalogError((body && body.error) || 'Could not load the catalog.', response.status);
                }
                return body;
            });
        }, function (error) {
            throw CatalogError(error && error.name === 'AbortError'
                ? 'The catalog took too long to respond.'
                : 'Could not reach the catalog.', 0);
        }).finally(function () {
            if (timer) clearTimeout(timer);
        });
    }

    // Short-lived promise cache; failed requests are dropped so the next call retries.
    var cache = {};
    function cached(key, ttl, load) {
        var entry = cache[key];
        if (entry && (entry.expires === Infinity || entry.expires > Date.now())) return entry.promise;
        var promise = load();
        cache[key] = { promise: promise, expires: Date.now() + ttl };
        promise.catch(function () {
            if (cache[key] && cache[key].promise === promise) delete cache[key];
        });
        return promise;
    }

    function slugify(value) {
        return String(value == null ? '' : value)
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function htmlToText(html) {
        if (!html) return '';
        // DOMParser builds an inert document: scripts do not run and images do not load.
        var doc = new DOMParser().parseFromString(String(html), 'text/html');
        return (doc.body.textContent || '').replace(/\s+/g, ' ').trim();
    }

    var rupees = typeof Intl === 'object'
        ? new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        : null;

    function formatPrice(amount, currency) {
        var text = rupees ? rupees.format(amount) : amount.toFixed(2);
        return (currency && currency !== 'INR' ? currency + ' ' : '₹') + text;
    }

    // Weight from the backend is in kg: 0.2 -> "200 g", 1.5 -> "1.5 kg".
    function weightLabel(kg) {
        var value = Number(kg);
        if (!isFinite(value) || value <= 0) return '';
        if (value < 1) return Math.round(value * 1000) + ' g';
        return String(Math.round(value * 1000) / 1000) + ' kg';
    }

    // Maps an API product (listing or detail) to the storefront product shape.
    function toStorefrontProduct(item) {
        var priceNumber = Number(item.selling_price) || 0;
        var category = item.category || {};
        var paths = Array.isArray(item.images) && item.images.length ? item.images : [item.image_path];
        var images = paths.map(assetUrl).filter(Boolean);
        // Detail responses carry the full description; listings carry a short plain-text one.
        var description = htmlToText(item.description_html) || String(item.short_description || '').trim();

        var product = {
            id: String(item.id),
            sku: item.sku || '',
            urlKey: item.slug || '',
            name: item.name || 'Product',
            price: formatPrice(priceNumber, item.currency),
            priceNumber: priceNumber,
            // Price before the backend discount, for the struck-out price and "% OFF" badge.
            originalPrice: Number(item.original_price) || priceNumber,
            discountPercent: Number(item.discount_percent) || 0,
            currency: item.currency || 'INR',
            inStock: item.in_stock !== false,
            imageUrl: images[0] || '',
            secondaryImageUrl: images[1] || '',
            images: images,
            category: category.name || '',
            categorySlug: category.slug || ''
        };

        if (description) {
            product.description = description;
            product.subtitle = description;
        }
        var weight = weightLabel(item.weight);
        if (weight) product.weight = weight;
        // Shown beside the name: the admin Size when set, otherwise the product weight.
        if (item.size || weight) product.size = item.size || weight;
        if (item.color) product.color = item.color;

        if ('description_html' in item) {
            // Same rows as the earlier storefront. The backend has no separate skin concern,
            // ingredient or customer-facing type fields, so those follow the category.
            product.details = [
                { label: 'Product Code', value: product.sku },
                { label: 'SKU', value: product.sku },
                { label: 'Category', value: product.category },
                { label: 'Skin Concern', value: product.category },
                { label: 'Ingredient', value: product.category },
                { label: 'Product Type', value: product.category },
                { label: 'Size', value: item.size || '' },
                { label: 'Weight', value: weight },
                { label: 'Color', value: item.color || '' },
                { label: 'URL Key', value: product.urlKey },
                { label: 'Price', value: product.price }
            ];
            // The product page's BENEFITS list, worded as on the earlier storefront.
            if (product.category) {
                product.benefits = [
                    'Helps with ' + product.category,
                    'Powered by ' + product.category,
                    'Fits into your routine as a ' + product.category
                ];
            }
        }
        return product;
    }

    function getCategories() {
        return cached('categories', LIST_CACHE_MS, function () {
            return getJson('categories.php').then(function (body) {
                return Array.isArray(body.categories) ? body.categories : [];
            });
        });
    }

    // Ignores hyphens and spaces, so 'hyper-pigmentation' matches 'hyperpigmentation'.
    function compactKey(value) {
        return slugify(value).replace(/-/g, '');
    }

    // Finds a backend category by slug or by name (pages pass either). Exact
    // slug matches win; otherwise slugs and names are compared without hyphens.
    function findCategory(categories, key) {
        var slug = slugify(key);
        var compact = compactKey(key);
        return categories.filter(function (category) { return category.slug === slug; })[0] ||
            categories.filter(function (category) {
                return compactKey(category.slug) === compact || compactKey(category.name) === compact;
            })[0] ||
            null;
    }

    // Loads every page of a product listing by following pagination.has_more.
    function getAllProducts(params) {
        var products = [];
        function loadPage(page) {
            return getJson('products.php', Object.assign({}, params, { page: page, limit: PAGE_LIMIT })).then(function (body) {
                (Array.isArray(body.products) ? body.products : []).forEach(function (item) {
                    products.push(toStorefrontProduct(item));
                });
                var more = body.pagination && body.pagination.has_more;
                return more && page < MAX_PAGES ? loadPage(page + 1) : products;
            });
        }
        return loadPage(1);
    }

    // Resolves to { category, products } for a category slug, page name or
    // category label; 'all' / 'products' list the whole catalog.
    function getCategory(categoryKey) {
        var slug = slugify(categoryKey);

        if (ALL_PRODUCTS[slug]) {
            return cached('products:all', LIST_CACHE_MS, function () {
                return getAllProducts({}).then(function (products) {
                    return {
                        category: { id: null, name: 'All Products', slug: 'products', matchedCategories: [] },
                        products: products
                    };
                });
            });
        }

        return getCategories().then(function (categories) {
            var category = findCategory(categories, categoryKey);
            if (!category) {
                return {
                    category: { id: null, name: String(categoryKey || ''), slug: slug, matchedCategories: [] },
                    products: []
                };
            }

            return cached('products:' + category.slug, LIST_CACHE_MS, function () {
                return getAllProducts({ category: category.slug });
            }).then(function (products) {
                return {
                    category: {
                        id: category.id,
                        name: category.name,
                        slug: category.slug,
                        description: category.description || '',
                        imageUrl: assetUrl(category.image_path),
                        matchedCategories: [category.slug]
                    },
                    products: products
                };
            });
        });
    }

    // Resolves to a product, or null when the backend has none for the key.
    // Product links use the slug; older links may carry a SKU instead.
    function getProduct(key) {
        var needle = String(key || '').trim();
        if (!needle) return Promise.resolve(null);

        function load(params) {
            return getJson('product.php', params).then(function (body) {
                return body.product ? toStorefrontProduct(body.product) : null;
            }, function (error) {
                if (error.status === 404) return null;
                throw error;
            });
        }

        return load({ slug: needle }).then(function (product) {
            return product || load({ sku: needle });
        });
    }

    // Resolves to [{ type, title, subtitle, price, image, url }] for the navbar search.
    function search(query, limit) {
        var q = String(query || '').trim().slice(0, 120);
        var needle = slugify(q);
        limit = Math.max(1, Math.min(12, Number(limit) || 10));
        if (!q) return Promise.resolve([]);

        return Promise.all([
            getCategories(),
            getJson('products.php', { q: q, page: 1, limit: limit })
        ]).then(function (results) {
            var categories = results[0].filter(function (category) {
                return needle && (slugify(category.name).indexOf(needle) !== -1 || String(category.slug).indexOf(needle) !== -1);
            }).map(function (category) {
                return {
                    type: 'category',
                    title: category.name || 'Category',
                    subtitle: 'Category',
                    image: assetUrl(category.image_path),
                    url: 'category.php?category=' + encodeURIComponent(category.slug)
                };
            });

            var products = (results[1].products || []).map(function (item) {
                var product = toStorefrontProduct(item);
                return {
                    type: 'product',
                    title: product.name,
                    subtitle: product.category,
                    price: product.price,
                    originalPrice: product.originalPrice,
                    discountPercent: product.discountPercent,
                    image: product.imageUrl,
                    url: 'product-detail.php?product=' + encodeURIComponent(product.urlKey || product.sku || product.id)
                };
            });

            return categories.concat(products).slice(0, limit);
        });
    }

    function jsonResponse(payload, status) {
        return new Response(JSON.stringify(payload), {
            status: status || 200,
            headers: { 'Content-Type': 'application/json' }
        });
    }

    function errorResponse(error) {
        var status = error && error.status >= 400 ? error.status : 502;
        return jsonResponse({ error: (error && error.message) || 'Could not load the catalog.' }, status);
    }

    // Active coupons the backend allows the storefront to advertise, newest first:
    // { coupons: [{ code, label, description, ... }], free_shipping: { enabled, minimum } }.
    function getCoupons() {
        return cached('coupons', LIST_CACHE_MS, function () {
            return getJson('coupons.php').then(function (data) {
                return {
                    coupons: (Array.isArray(data.coupons) ? data.coupons : []).filter(function (coupon) {
                        return coupon && coupon.code;
                    }),
                    freeShipping: data.free_shipping || { enabled: false, minimum: null }
                };
            });
        });
    }

    window.NivisCatalog = {
        baseUrl: baseUrl,
        assetUrl: assetUrl,
        getCategories: getCategories,
        getCategory: getCategory,
        getProduct: getProduct,
        search: search,
        getCoupons: getCoupons,
        // Response-returning variants, drop-in replacements for the old fetch() calls.
        fetchCategory: function (category) {
            return getCategory(category).then(function (payload) {
                return jsonResponse(payload);
            }, errorResponse);
        },
        fetchProduct: function (key) {
            return getProduct(key).then(function (product) {
                return product ? jsonResponse({ product: product }) : jsonResponse({ error: 'Product not found' }, 404);
            });
        },
        fetchSearch: function (query, limit) {
            return search(query, limit).then(function (items) {
                return jsonResponse({ query: String(query || ''), items: items });
            });
        }
    };
})();
