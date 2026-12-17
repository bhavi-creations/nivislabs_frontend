(function() {
    function whenNear(element, initialize) {
        if (!element) return;
        if (!('IntersectionObserver' in window)) {
            initialize();
            return;
        }
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            observer.disconnect();
            initialize();
        }, { rootMargin: '400px' });
        observer.observe(element);
    }

    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = src;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    const spotlight = document.getElementById('spotlightProductCarousel');
    whenNear(spotlight, async () => {
        try {
            if (!window.jQuery) await loadScript('./assets/vendor/jquery-3.6.0.min.js?v=3.6.0');
            if (!window.jQuery.fn.slick) await loadScript('./assets/vendor/slick-1.8.1.min.js?v=1.8.1');
            initializeHomeSpotlight(window.jQuery);
        } catch {
            spotlight.textContent = 'Unable to load products.';
        }
    });

    whenNear(document.querySelector('[data-home-reviews]'), () => {
        loadScript('https://elfsightcdn.com/platform.js').catch(() => {});
    });

    document.getElementById('hair-routine-content')?.addEventListener('click', event => {
        const card = event.target.closest('.hair-result-btn')?.closest('[data-product-id]');
        if (!card || !window.NivisCart) return;
        event.preventDefault();
        event.stopPropagation();
        const product = window.NivisCart.fromCard(card);
        if (!product) return;
        if (typeof window.addProductToCart === 'function') {
            window.addProductToCart(product);
        } else {
            dermatAddCardToCart(card);
        }
    });
})();

function initializeHomeSpotlight($) {
    const spotlightCarousel = $('#spotlightProductCarousel');
    const SPOTLIGHT_IMAGE_INTERVAL_MS = 2500;
    const SPOTLIGHT_SLIDE_MS = 400;
    const spotlightReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let spotlightImageTimer;
    let lastSpotlightSnapshot = null;
    let spotlightRequestPending = false;

    function escapeSpotlightHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function(char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [char];
        });
    }

    function spotlightProductCard(product) {
        const fallbackImage = './assets/img/logo.webp';
        const imageUrl = (product.images && product.images.length > 0) ?
            product.images[0] :
            (product.imageUrl || product.primaryImage || fallbackImage);
        const slideImages = [
            ...(Array.isArray(product.images) ? product.images : []),
            product.imageUrl,
            product.primaryImage,
            product.secondaryImageUrl
        ].filter(Boolean)
            .filter((image, index, list) => list.indexOf(image) === index)
            .filter(image => !String(image).toLowerCase().includes('/assets/img/product.webp'));
        if (!slideImages.length) slideImages.push(imageUrl);
        // A copy of the first image goes at the end, so the last image slides
        // forward into the first one instead of rewinding back through all of them.
        const loopImages = slideImages.length > 1 ? [...slideImages, slideImages[0]] : slideImages;
        const slidesHtml = loopImages.map((image, index) => `
            <img class="spotlight-slide" ${index === 0 ? 'src' : 'data-src'}="${escapeSpotlightHtml(image)}" alt="${index >= slideImages.length ? '' : `${escapeSpotlightHtml(product.name || 'Product')}${index ? ` view ${index + 1}` : ''}`}"${index >= slideImages.length ? ' aria-hidden="true"' : ''} ${index === 0 ? 'loading="lazy"' : ''} decoding="async" onerror="this.onerror=null;this.src='${fallbackImage}';">
        `).join('');
        const dotsHtml = slideImages.length > 1 ?
            `<div class="spotlight-slide-dots">${slideImages.map((_, index) => `<span class="${index === 0 ? 'is-active' : ''}"></span>`).join('')}</div>` :
            '';
        const productKey = product.urlKey || product.url_key || product.sku || product.id || product.name || '';
        const link = `product-detail.php?product=${encodeURIComponent(productKey)}`;
        const subtitle = product.subtitle || product.displayConcern || product.concern || product.category || 'Skincare';
        const size = product.size ? `<span class="spotlight-product-size">${escapeSpotlightHtml(product.size)}</span>` : '';
        const priceNumber = Number(String(product.priceNumber || product.price || '0').replace(/,/g, '').replace(/[^0-9.]/g, '')) || 0;
        const priceLabel = window.NivisPricing.html(priceNumber, product);

        return `
            <div class="px-2">
                <div class="spotlight-card"
                    data-product-id="${escapeSpotlightHtml(productKey)}"
                    data-sku="${escapeSpotlightHtml(product.sku || '')}"
                    data-product-name="${escapeSpotlightHtml(product.name || 'Product')}"
                    data-product-price="${escapeSpotlightHtml(priceNumber)}"
                    data-product-image="${escapeSpotlightHtml(imageUrl)}"
                    data-price="${escapeSpotlightHtml(priceNumber)}">
                    <a href="${escapeSpotlightHtml(link)}">
                        <div class="product-img-wrap spotlight-image-wrap spotlight-image-slider mb-3" data-slide-index="0" data-slide-count="${slideImages.length}">
                            <div class="spotlight-slides">${slidesHtml}</div>
                            ${dotsHtml}
                        </div>
                        <h6 class="fw-bold"><span class="spotlight-product-name" title="${escapeSpotlightHtml(product.name || 'Product')}">${escapeSpotlightHtml(product.name || 'Product')}</span> ${size}</h6>
                        <p class="small text-muted mb-2">${escapeSpotlightHtml(subtitle)}</p>
                        
                        <div class="spotlight-card__price mb-3"><span class="ms-1">${priceLabel}</span></div>
                    </a>
                    <div class="spotlight-card__popover">
                        <div class="spotlight-card__popover-title">${escapeSpotlightHtml(product.name || 'Product')}</div>
                        <p class="spotlight-card__popover-text">${escapeSpotlightHtml(subtitle)}</p>
                        <div class="spotlight-card__popover-meta">${escapeSpotlightHtml(product.type || 'Product')} ${product.size ? `• ${escapeSpotlightHtml(product.size)}` : ''} • <span class="nivis-product-price">${priceLabel}</span></div>
                    </div>
                    <button type="button" class="btn btn-dark spotlight-card__btn w-100 rounded-0">ADD TO CART</button>
                </div>
            </div>
        `;
    }

    function initProductCarousel() {
        if (!spotlightCarousel.length || spotlightCarousel.hasClass('slick-initialized')) return;

        spotlightCarousel.slick({
            slidesToShow: 4,
            slidesToScroll: 1,
            autoplay: !spotlightReducedMotion.matches,
            // Slow enough that each card's image slider is visible before the cards move on.
            autoplaySpeed: 3000,
            speed: 450,
            responsive: [{
                    breakpoint: 1024,
                    settings: {
                        slidesToShow: 3
                    }
                },
                {
                    breakpoint: 768,
                    settings: {
                        slidesToShow: 2
                    }
                },
                {
                    breakpoint: 480,
                    settings: {
                        slidesToShow: 1
                    }
                }
            ]
        });
    }

    async function loadSpotlightProducts() {
        if (!spotlightCarousel.length || spotlightRequestPending) return;
        spotlightRequestPending = true;

        try {
            const earlyRequest = window.nivisHomeCatalogRequest;
            window.nivisHomeCatalogRequest = null;
            const result = await earlyRequest || await requestHomeCatalog('all');
            const products = result.products;
            window.dispatchEvent(new CustomEvent('nivis-home-catalog', { detail: products }));
            const snapshot = JSON.stringify(products);
            if (snapshot === lastSpotlightSnapshot) return;

            if (spotlightCarousel.hasClass('slick-initialized')) {
                spotlightCarousel.slick('unslick');
            }
            if (products.length > 0) {
                spotlightCarousel.html(products.map(spotlightProductCard).join(''));
            } else {
                spotlightCarousel.html('<p class="text-muted mb-0 px-3">No products found.</p>');
            }
            lastSpotlightSnapshot = snapshot;
        } catch (error) {
            console.error('Unable to load spotlight products:', error);
            if (lastSpotlightSnapshot === null) {
                spotlightCarousel.html('<p class="text-danger mb-0 px-3">Unable to load products.</p>');
            }
        } finally {
            spotlightRequestPending = false;
        }

        if (spotlightCarousel.children().length > 1) {
            initProductCarousel();
            if (spotlightCarousel.is(':hover') || spotlightCarousel[0].contains(document.activeElement)) {
                spotlightCarousel.slick('slickPause');
            }
        }
        restartSpotlightImageTimer();
    }

    spotlightCarousel.on('mouseenter focusin', function() {
        if (spotlightCarousel.hasClass('slick-initialized')) {
            spotlightCarousel.slick('slickPause');
        }
    });

    spotlightCarousel.on('mouseleave focusout', function() {
        if (!spotlightReducedMotion.matches && !this.matches(':hover') && !this.contains(document.activeElement) &&
            spotlightCarousel.hasClass('slick-initialized')) {
            spotlightCarousel.slick('slickPlay');
            restartSpotlightImageTimer();
        }
    });

    spotlightCarousel.on('click', '.spotlight-card__btn', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const card = this.closest('[data-product-id]');
        if (!card || !window.NivisCart) return;

        const product = window.NivisCart.fromCard(card);
        if (!product) return;

        if (typeof window.addProductToCart === 'function') {
            window.addProductToCart(product);
            return;
        }

        window.NivisCart.add(product, 1);

        const drawer = document.getElementById('cartDrawer');
        if (drawer && window.bootstrap) {
            bootstrap.Offcanvas.getOrCreateInstance(drawer).show();
        }
    });


    spotlightCarousel.on('mouseenter focusin', '.spotlight-card', function() {
        this.classList.add('is-hovered');
    });

    spotlightCarousel.on('mouseleave focusout', '.spotlight-card', function() {
        this.classList.remove('is-hovered');
    });

    function setSpotlightTrack(track, index, animate) {
        track.style.transition = animate && !spotlightReducedMotion.matches ? `transform ${SPOTLIGHT_SLIDE_MS}ms ease-in-out` : 'none';
        track.style.transform = `translateX(-${index * 100}%)`;
    }

    function getSpotlightImageSliders() {
        const selector = spotlightCarousel.hasClass('slick-initialized') ?
            '.slick-active .spotlight-image-slider' : '.spotlight-image-slider';
        return Array.from(spotlightCarousel[0]?.querySelectorAll(selector) ?? []);
    }

    function prepareSpotlightSlide(slider) {
        const count = Number(slider.dataset.slideCount) || 1;
        const track = slider.querySelector('.spotlight-slides');
        if (!track || count < 2) return null;

        const current = Number(slider.dataset.slideIndex) || 0;
        const next = (current % count) + 1;
        const image = track.children[next];
        if (!image) return null;

        if (image.dataset.src) {
            image.src = image.dataset.src;
            delete image.dataset.src;
        }
        return { slider, track, count, current, next, image };
    }

    function advanceSpotlightSlide({ slider, track, count, current, next }) {
        // The last slide is a copy of the first image for a seamless loop.
        if (current === count) {
            setSpotlightTrack(track, 0, false);
            void track.offsetWidth;
        }

        slider.dataset.slideIndex = String(next);
        setSpotlightTrack(track, next, true);

        slider.querySelectorAll('.spotlight-slide-dots span').forEach((dot, dotIndex) => {
            dot.classList.toggle('is-active', dotIndex === next % count);
        });

        if (next === count) {
            window.setTimeout(function() {
                if (Number(slider.dataset.slideIndex) !== count) return;
                slider.dataset.slideIndex = '0';
                setSpotlightTrack(track, 0, false);
            }, SPOTLIGHT_SLIDE_MS + 50);
        }
    }

    function advanceSpotlightSlides() {
        const carousel = spotlightCarousel[0];
        if (document.hidden || !carousel) return;
        const bounds = carousel.getBoundingClientRect();
        if (bounds.bottom <= 0 || bounds.top >= window.innerHeight) return;

        const slides = getSpotlightImageSliders().map(prepareSpotlightSlide).filter(Boolean);
        // Keep the group on its current images while any next image is still loading.
        if (slides.some(({ image }) => !image.complete)) return;

        const readySlides = slides.filter(({ image }) => image.naturalWidth > 0);
        readySlides.forEach(advanceSpotlightSlide);
        readySlides.forEach(({ slider }) => prepareSpotlightSlide(slider));
    }

    function restartSpotlightImageTimer() {
        window.clearInterval(spotlightImageTimer);
        if (spotlightReducedMotion.matches) return;
        const sliders = getSpotlightImageSliders();
        if (!sliders.length) return;
        const bounds = spotlightCarousel[0].getBoundingClientRect();
        if (bounds.bottom > -200 && bounds.top < window.innerHeight + 200) {
            sliders.forEach(prepareSpotlightSlide);
        }
        spotlightImageTimer = window.setInterval(advanceSpotlightSlides, SPOTLIGHT_IMAGE_INTERVAL_MS);
    }

    spotlightCarousel.on('beforeChange', function() {
        window.clearInterval(spotlightImageTimer);
    });
    spotlightCarousel.on('afterChange breakpoint', restartSpotlightImageTimer);

    loadSpotlightProducts();
    window.setInterval(function() {
        const bounds = spotlightCarousel[0]?.getBoundingClientRect();
        if (!document.hidden && bounds && bounds.bottom > 0 && bounds.top < window.innerHeight) {
            loadSpotlightProducts();
        }
    }, 60000);
}
