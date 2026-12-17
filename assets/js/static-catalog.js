/*
 * Static product catalog.
 *
 * Product data is read from JSON files in assets/data/ instead of a backend:
 *   assets/data/categories/<slug>.json  -> { category, products }
 *   assets/data/product-details.json    -> { "<product key>": product }
 *   assets/data/search-categories.json  -> [{ name, url_key }]
 *
 * Each helper resolves to a standard Response so existing page code can keep
 * calling response.ok / response.json().
 */
(function () {
    'use strict';

    if (window.NivisCatalog) return;

    var scriptBase = (function () {
        var current = document.currentScript;
        if (current && current.src) return new URL('../../', current.src).href;
        return new URL('./', window.location.href).href;
    })();

    function dataUrl(path) {
        return new URL('assets/data/' + path, scriptBase).href;
    }

    function slugify(value) {
        return String(value == null ? '' : value)
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function jsonResponse(payload, status) {
        return new Response(JSON.stringify(payload), {
            status: status || 200,
            headers: { 'Content-Type': 'application/json' }
        });
    }

    var jsonCache = {};
    function loadJson(path) {
        if (!jsonCache[path]) {
            jsonCache[path] = fetch(dataUrl(path)).then(function (response) {
                if (!response.ok) throw new Error('Not found: ' + path);
                return response.json();
            }).catch(function (error) {
                delete jsonCache[path];
                throw error;
            });
        }
        return jsonCache[path];
    }

    function emptyCategory(category) {
        var slug = slugify(category);
        return {
            category: { id: null, name: String(category || ''), slug: slug, matchedCategories: [] },
            products: []
        };
    }

    // Returns { category, products } for a category slug, page name or category label.
    function getCategory(category) {
        var slug = slugify(category);
        if (!slug) return Promise.resolve(emptyCategory(category));
        return loadJson('categories/' + slug + '.json').catch(function () {
            return emptyCategory(category);
        });
    }

    function productKeys(product) {
        return [product && product.urlKey, product && product.sku, product && product.id, product && product.name]
            .filter(Boolean)
            .map(function (value) { return String(value).trim().toLowerCase(); });
    }

    // Returns a product object or null.
    function getProduct(key) {
        var needle = String(key || '').trim().toLowerCase();
        if (!needle) return Promise.resolve(null);

        return loadJson('product-details.json').catch(function () { return {}; }).then(function (details) {
            if (details[needle]) return details[needle];

            return getCategory('all').then(function (all) {
                var needleSlug = slugify(needle);
                var match = (all.products || []).find(function (product) {
                    return productKeys(product).some(function (value) {
                        return value === needle || slugify(value) === needleSlug;
                    });
                });
                if (!match) return null;
                return details[String(match.urlKey || '').toLowerCase()] || match;
            });
        });
    }

    function searchText(parts) {
        return parts.map(function (part) {
            if (part == null) return '';
            if (typeof part === 'object') return Object.values(part).join(' ');
            return String(part);
        }).join(' ').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').toLowerCase().trim();
    }

    function matches(haystack, needle, needleSlug) {
        return haystack.indexOf(needle) !== -1 ||
            (needleSlug !== '' && slugify(haystack).indexOf(needleSlug) !== -1);
    }

    // Returns [{ type, title, subtitle, price, image, url }] for the navbar search.
    function search(query, limit) {
        var needle = searchText([query]);
        var needleSlug = slugify(query);
        limit = Math.max(1, Math.min(12, Number(limit) || 10));
        if (!needle) return Promise.resolve([]);

        return Promise.all([
            loadJson('search-categories.json').catch(function () { return []; }),
            getCategory('all')
        ]).then(function (results) {
            var items = [];
            var seen = {};
            function add(item) {
                var id = item.type + ':' + item.url;
                if (seen[id]) return;
                seen[id] = true;
                items.push(item);
            }

            results[0].forEach(function (category) {
                if (!matches(searchText([category.name, category.url_key]), needle, needleSlug)) return;
                add({
                    type: 'category',
                    title: category.name || 'Category',
                    subtitle: 'Category',
                    image: '',
                    url: 'category.php?category=' + encodeURIComponent(slugify(category.url_key || category.name))
                });
            });

            (results[1].products || []).forEach(function (product) {
                var categoryName = typeof product.category === 'object' && product.category
                    ? product.category.name
                    : product.category;
                var haystack = searchText([product.name, product.sku, product.urlKey, product.description, categoryName,
                    product.concern, product.ingredient, product.type]);
                if (!matches(haystack, needle, needleSlug)) return;
                add({
                    type: 'product',
                    title: product.name || 'Product',
                    subtitle: categoryName || '',
                    price: product.price || '',
                    image: product.imageUrl || '',
                    url: 'product-detail.php?product=' + encodeURIComponent(product.urlKey || product.sku || product.id || product.name || '')
                });
            });

            return items.slice(0, limit);
        });
    }

    window.NivisCatalog = {
        getCategory: getCategory,
        getProduct: getProduct,
        search: search,
        // Response-returning variants, drop-in replacements for the old fetch() calls.
        fetchCategory: function (category) {
            return getCategory(category).then(function (payload) { return jsonResponse(payload); });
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
