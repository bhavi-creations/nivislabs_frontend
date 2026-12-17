<!DOCTYPE html>
<html lang="en">

<head>
    <?php require_once __DIR__ . '/storefront_seo.php'; ?>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <meta name="description" content="<?= storefrontMeta($storefrontDescription) ?>" />
    <meta property="og:title" content="<?= storefrontMeta($storefrontTitle) ?>" />
    <meta property="og:description" content="<?= storefrontMeta($storefrontDescription) ?>" />
    <meta property="og:site_name" content="Nivis Labs" />
    <?php if ($storefrontNoindex): ?>
        <meta name="robots" content="noindex" />
    <?php else: ?>
        <link rel="canonical" href="<?= storefrontMeta($storefrontCanonical) ?>" />
    <?php endif; ?>
    <title><?= storefrontMeta($storefrontTitle) ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/webp" sizes="32x32" href="./assets/img/favicon-32.webp?v=3" />
    <link rel="icon" type="image/webp" sizes="192x192" href="./assets/img/favicon-192.webp?v=3" />
    <link rel="apple-touch-icon" sizes="180x180" href="./assets/img/apple-touch-icon.png?v=3" />
    <script>
        // The home page renders these tags inside <body>, where browsers ignore icons.
        // Move them into <head> so the favicon shows on every page.
        (function () {
            var head = document.head;
            if (!head) return;
            document.querySelectorAll('link[rel~="icon"], link[rel="apple-touch-icon"]').forEach(function (link) {
                if (link.parentNode !== head) head.appendChild(link);
            });
        })();
    </script>
    <meta name="theme-color" content="#075563" />

    <!-- Open CDN connections early so CSS/fonts start downloading sooner -->
    <!-- Max 4 preconnects in total (the Elfsight reviews widget adds 1 itself), so only
         the 3 most important origins get preconnect; the rest use dns-prefetch. -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <?php require_once __DIR__ . '/backend_config.php'; ?>
    <!-- Catalog data and product images are served from the catalog API host. -->
    <link rel="preconnect" href="<?= htmlspecialchars(NIVIS_CATALOG_API_BASE_URL, ENT_QUOTES) ?>">
    <script>window.NIVIS_CATALOG_API_BASE_URL = <?= json_encode(NIVIS_CATALOG_API_BASE_URL, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;</script>
    <script><?php readfile(__DIR__ . '/assets/js/catalog-api.js'); ?></script>
    <?php if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'index.php'): ?>
    <script>
        async function requestHomeCatalog(category) {
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 18000);
            try {
                const response = await window.NivisCatalog.fetchCategory(category);
                if (!response.ok) throw new Error('Product request failed');
                const result = await response.json();
                if (result?.error || !Array.isArray(result?.products)) throw new Error('Invalid product response');
                return result;
            } finally {
                clearTimeout(timeout);
            }
        }

        window.nivisHomeCatalogRequest = requestHomeCatalog('all').catch(() => null);
    </script>
    <?php endif; ?>

    <!-- Critical layout CSS: these must load before first paint. -->
    <link rel="stylesheet" href="./assets/vendor/bootstrap-5.3.3.min.css?v=5.3.3-2">
    <link rel="stylesheet" href="./assets/css/storefront.min.css?v=<?= filemtime(__DIR__ . '/assets/css/storefront.min.css') ?>-2">

    <!-- Non-critical CSS loads without blocking render (icons, fonts, carousel). -->
    <!-- All Google Fonts in one request; this replaces the chained @import lines that were in the CSS files. -->
    <link rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600&family=Inter:wght@400;500&family=Manrope:wght@500;600;700&family=Bai+Jamjuree:wght@200;300;400;500;600;700&family=Plus+Jakarta+Sans:wght@200..800&display=swap" />
    <link rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
    <link rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <?php if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'index.php'): ?>
    <!-- Slick carousels are only used on the home page. -->
    <link rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css" />
    <link rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css" />
    <?php endif; ?>
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800&family=Barlow:wght@300;400;500;600&family=Inter:wght@400;500&family=Manrope:wght@500;600;700&family=Bai+Jamjuree:wght@200;300;400;500;600;700&family=Plus+Jakarta+Sans:wght@200..800&display=swap" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css" />
    </noscript>

    <!-- Small CSS/JS files are inlined so they cost no extra network request.
         Edit the files in assets/ as before; they are read here on every page load. -->
    <style><?php
        foreach (['skin-experience.css', 'product-pricing.css'] as $inlineCss) {
            readfile(__DIR__ . '/assets/css/' . $inlineCss);
            echo "\n";
        }
        readfile(__DIR__ . '/assets/css/storefront-icons.css');
    ?></style>
    <script><?php readfile(__DIR__ . '/assets/js/product-pricing.js'); ?></script>

    <style>
        /* A global "button:hover { background:#7d0c14 }" rule turned these navbar buttons
           dark red when tapped on phones. Use the marquee teal instead. */
        #navbarSearchButton,
        #navBurger,
        #navClose,
        .nivis-search-panel button,
        #navbarSearchInput {
            -webkit-tap-highlight-color: transparent;
        }

        body .new_navbr_section #navbarSearchButton:is(:hover, :active, :focus, :focus-visible),
        body .new_navbr_section #navBurger:is(:hover, :active, :focus, :focus-visible),
        body .new_navbr_section #navClose:is(:hover, :active, :focus, :focus-visible) {
            background: #075563 !important;
            border-color: #075563 !important;
            color: #ffffff !important;
        }

        .new-marquee-section:hover .new-marquee-track,
        .new-marquee-section:focus-within .new-marquee-track {
            animation-play-state: paused;
        }

        .new-marquee-section .new-marquee-copy {
            background: transparent !important;
            color: inherit !important;
            border: 0;
            padding: 2px 4px;
            font: inherit !important;
            letter-spacing: inherit;
            text-decoration: underline;
            text-underline-offset: 3px;
            cursor: pointer;
        }

        .new-marquee-section .new-marquee-copy:focus-visible {
            outline: 2px solid currentColor;
            outline-offset: 1px;
        }
    </style>


<?php if ($storefrontRoute === 'index'): ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": ["Organization", "OnlineStore"],
      "@id": "https://nivislabs.in/#organization",
      "name": "NIVIS LABS INTERNATIONAL",
      "alternateName": "Nivis Labs",
      "url": "https://nivislabs.in/",
      "logo": "https://nivislabs.in/assets/img/favicon-192.webp",
      "description": "Nivis Labs International offers science-led skincare, haircare and personal wellness products designed for diverse skin needs and climatic conditions.",
      "brand": {
        "@id": "https://nivislabs.in/#brand"
      },
      "areaServed": {
        "@type": "Country",
        "name": "India"
      },
      "knowsAbout": [
        "Skincare",
        "Haircare",
        "Skin and Hair Wellness",
        "Climate-Adaptive Skincare",
        "Sun Protection",
        "Skin Hydration",
        "Personal Care"
      ]
    },
    {
      "@type": "Brand",
      "@id": "https://nivislabs.in/#brand",
      "name": "NIVIS LABS"
    },
    {
      "@type": "WebSite",
      "@id": "https://nivislabs.in/#website",
      "url": "https://nivislabs.in/",
      "name": "NIVIS LABS INTERNATIONAL",
      "alternateName": "Nivis Labs",
      "publisher": {
        "@id": "https://nivislabs.in/#organization"
      },
      "inLanguage": "en-IN"
    },
    {
      "@type": "WebPage",
      "@id": "https://nivislabs.in/#webpage",
      "url": "https://nivislabs.in/",
      "name": "NIVIS LABS INTERNATIONAL | Skin & Hair Wellness",
      "description": "Explore science-led skincare, haircare and personal wellness solutions from Nivis Labs International.",
      "isPartOf": {
        "@id": "https://nivislabs.in/#website"
      },
      "about": {
        "@id": "https://nivislabs.in/#organization"
      },
      "inLanguage": "en-IN"
    }
  ]
}
</script>
<?php endif; ?>

</head>

<body class="nivis-theme">


    <!--
     1. MARQUEE SECTION
-->
    <!-- <div class="new_navbr_section__offer_bar">
    <marquee behavior="scroll" direction="left" scrollamount="5">
        <div class="new_navbr_section__offer_track">

            <div class="new_navbr_section__offer_item">
                <strong>40%</strong>
                <span>OFF ON NEW ARRIVAL</span>
            </div>

            <span class="new_navbr_section__offer_sep"></span>

            <div class="new_navbr_section__offer_item">
                
                <span> NEW ARRIVAL =</span>
                <strong>FIRSTTIME</strong>
            </div>

            <span class="new_navbr_section__offer_sep"></span>

            <div class="new_navbr_section__offer_item">
                <strong>40%</strong>
                <span>OFF ON NEW ARRIVAL</span>
            </div>

            <span class="new_navbr_section__offer_sep"></span>

           <div class="new_navbr_section__offer_item">
                
                <span> NEW ARRIVAL =</span>
                <strong>FIRSTTIME</strong>
            </div>

        </div>
    </marquee>
</div> -->


    <!-- NEW MARQUEE SECTION START -->
    <section class="new-marquee-section">
        <div class="new-marquee-wrapper">
            <div class="new-marquee-track" id="newMarqueeTrack">

            </div>
        </div>
        <span class="visually-hidden" id="newMarqueeCopyStatus" role="status"></span>
    </section>






    <!-- <div class="index_marquee_section">
        <div class="index_marquee_section__track" id="marqueeTrack">

            
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">10%</span> Off on 1 item
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">20%</span> Off on 2 items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">32%</span> Off on 3+ items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                Free Shipping on orders above â‚¹499
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">10%</span> Off on 1 item
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">20%</span> Off on 2 items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">32%</span> Off on 3+ items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                Dermatologist Tested &amp; Approved
            </span>
            <span class="index_marquee_section__sep"></span>

            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">10%</span> Off on 1 item
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">20%</span> Off on 2 items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">32%</span> Off on 3+ items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                Free Shipping on orders above â‚¹499
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">10%</span> Off on 1 item
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">20%</span> Off on 2 items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                <span class="index_marquee_section__num">32%</span> Off on 3+ items
            </span>
            <span class="index_marquee_section__sep"></span>
            <span class="index_marquee_section__item">
                Dermatologist Tested &amp; Approved
            </span>
            <span class="index_marquee_section__sep"></span>

        </div>
    </div> -->


    <!-- 
     2. NAVBAR SECTION
 -->



    <!-- Fixed Rewards pill -->
    <!-- <a href="#" class="our_section_5__rewards">
    <span class="our_section_5__rewards-icon">ðŸŽ</span>
    Rewards
  </a> -->





    <!-- â”€â”€ BACKDROP â”€â”€ -->
    <div class="index_navbar_section__backdrop" id="navBackdrop"></div>

    <!-- â”€â”€ MOBILE OFFCANVAS â”€â”€ -->
    <div class="index_navbar_section__offcanvas" id="navOffcanvas">

        <div class="index_navbar_section__offcanvas-head">
            <span class="index_navbar_section__offcanvas-logo">
                <img src="./assets/img/nivis-labs-international.webp" alt="Nivis Labs International" loading="lazy" decoding="async">
            </span>
            <button class="index_navbar_section__offcanvas-close" id="navClose" type="button" aria-label="Close menu">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <ul class="index_navbar_section__mob-list">



            <!-- THE /PHD/ STORY -->
            <li class="index_navbar_section__mob-item">
                <a href="our-story.php" class="index_navbar_section__mob-plain">The /Nivis/ Story</a>
            </li>

            <!-- CATEGORY -->
            <li class="index_navbar_section__mob-item" data-has-sub="true">
                <div class="index_navbar_section__mob-row">
                    <a href="products.php" class="index_navbar_section__mob-label" style="color: inherit; text-decoration: none;">All Products</a>
                    <span class="index_navbar_section__mob-plus"><i class="bi bi-plus"></i></span>
                </div>
                <ul class="index_navbar_section__mob-sub" id="navbarCategoryMobile">
                    <li>Loading categories...</li>
                </ul>
            </li>

            <!-- INGREDIENTS -->
            <!-- <li class="index_navbar_section__mob-item" data-has-sub="true">
                <div class="index_navbar_section__mob-row">
                    <span class="index_navbar_section__mob-label">Ingredients</span>
                    <span class="index_navbar_section__mob-plus"><i class="bi bi-plus"></i></span>
                </div>
                <ul class="index_navbar_section__mob-sub" id="navbarIngredientMobile">
                    <li><a href="salicylic_acid.php">Salicylic Acid</a></li>
                    <li><a href="niacinamide.php">Niacinamide</a></li>
                    <li><a href="alpha_arbutin.php">Alpha Arbutin</a></li>
                    <li><a href="vitamin_c.php">Vitamin C</a></li>
                    <li><a href="retinol.php">Retinol</a></li>
                    <li><a href="hyaluronic_acid.php">Hyaluronic Acid</a></li>
                    <li><a href="ceramides.php">Ceramides</a></li>
                    <li><a href="#">Explore all products</a></li>
                </ul>
            </li> -->



            <!-- <li class="index_navbar_section__mob-item" data-has-sub="true">
    <div class="index_navbar_section__mob-row">
        <span class="index_navbar_section__mob-label">See The Magic</span>
        <span class="index_navbar_section__mob-plus"><i class="bi bi-plus"></i></span>
    </div>
    <ul class="index_navbar_section__mob-sub" id="navbarIngredientMobile">
        <li><a href="products.php?category=hot-humid">Hot & Humid</a></li>
        <li><a href="products.php?category=cold-dry">Cold & Dry</a></li>
        <li><a href="products.php?category=pollutions">Pollutions</a></li>
        <li><a href="products.php?category=changing-environments">Changing Environments</a></li>
    </ul>
</li> -->



            <!-- SKINTHESIS -->
            <li class="index_navbar_section__mob-item">
                <a href="skinthesis.php" class="index_navbar_section__mob-plain">Thesis</a>
            </li>

            <!-- REWARDS -->
            <!-- <li class="index_navbar_section__mob-item">
                <a href="#" class="index_navbar_section__mob-plain" onclick="toggleRewards(event)">Rewards</a>
            </li> -->

            <!-- CONTACT US -->
            <li class="index_navbar_section__mob-item">
                <a href="contact.php" class="index_navbar_section__mob-plain">Contact Us</a>
            </li>

        </ul>
    </div>


    <!-- new section header  -->

    <!-- =========================================================
     NEW NIVIS PREMIUM NAVBAR
========================================================= -->

    <div class="new_navbr_section">

        <!-- =====================================================
         TOP OFFER / MARQUEE BAR
    ====================================================== -->





        <!-- =====================================================
         MAIN NAVBAR
    ====================================================== -->

        <header class="new_navbr_section__navbar"
            id="indexNavbar">

            <div class="container-fluid
                    new_navbr_section__container">

                <!-- LOGO -->
                <a href="index.php"
                    class="new_navbr_section__logo " style="padding: 10px 0px;">

                    <img src="./assets/img/nivis-labs-international.webp"
                        alt="Nivis Labs International">

                </a>



                <!-- =================================================
                 DESKTOP MENU
            ================================================== -->

                <nav class="new_navbr_section__navigation">

                    <ul class="new_navbr_section__links">


                        <li class="new_navbr_section__item">

                            <a href="index.php"
                                class="new_navbr_section__link">

                                Home

                            </a>

                        </li>










                        <!-- STORY -->
                        <li class="new_navbr_section__item">

                            <a href="about.php"
                                class="new_navbr_section__link">

                                About

                            </a>

                        </li>





                        <!-- CATEGORY -->
                        <li class="new_navbr_section__item">

                            <a href="products.php"
                                class="new_navbr_section__link">

                                ALL PRODUCTS

                            </a>


                            <ul class="new_navbr_section__dropdown"
                                id="navbarCategoryDesktop">

                                <li>Loading categories...</li>

                            </ul>

                        </li>

                        <!-- INGREDIENTS -->
                        <!-- <li class="new_navbr_section__item">

                            <a href="#"
                                class="new_navbr_section__link">

                                INGREDIENTS

                            </a>


                            <ul class="new_navbr_section__dropdown"
                                id="navbarIngredientDesktop">

                                <li>
                                    <a href="salicylic_acid.php">
                                        Salicylic Acid
                                    </a>
                                </li>

                                <li>
                                    <a href="niacinamide.php">
                                        Niacinamide
                                    </a>
                                </li>

                                <li>
                                    <a href="alpha_arbutin.php">
                                        Alpha Arbutin
                                    </a>
                                </li>

                                <li>
                                    <a href="vitamin_c.php">
                                        Vitamin C
                                    </a>
                                </li>

                                <li>
                                    <a href="retinol.php">
                                        Retinol
                                    </a>
                                </li>

                                <li>
                                    <a href="hyaluronic_acid.php">
                                        Hyaluronic Acid
                                    </a>
                                </li>

                                <li>
                                    <a href="ceramides.php">
                                        Ceramides
                                    </a>
                                </li>

                                <li>
                                    <a href="products.php">
                                        Explore all products
                                    </a>
                                </li>

                            </ul>

                        </li>  -->




                        <!-- <li class="new_navbr_section__item">
    <a href="#" class="new_navbr_section__link">
        See The Magic
    </a>
    <ul class="new_navbr_section__dropdown" id="navbarSeeMagicDesktop">
        <li>
            <a href="products.php?category=hot-humid">Hot & Humid</a>
        </li>
        <li>
            <a href="products.php?category=cold-dry">Cold & Dry</a>
        </li>
        <li>
            <a href="products.php?category=pollutions">Pollutions</a>
        </li>
        <li>
            <a href="products.php?category=changing-environments">Changing Environments</a>
        </li>
    </ul>
</li> -->





                        <!-- SKINTHESIS -->
                        <li class="new_navbr_section__item">

                            <a href="skinthesis.php"
                                class="new_navbr_section__link">

                                THESIS

                            </a>

                        </li>

                        <li class="new_navbr_section__item">

                            <a href="climate-adaptive-skincaare.php"
                                class="new_navbr_section__link">

                                Climate-Adaptive Skincare

                            </a>

                        </li>




                        <!-- REWARDS -->
                        <!-- <li class="new_navbr_section__item">

                        <a href="#"
                           onclick="toggleRewards(event)"
                           class="new_navbr_section__link">

                            REWARDS

                        </a>

                    </li> -->



                        <!-- CONTACT -->
                        <li class="new_navbr_section__item">

                            <a href="contact.php"
                                class="new_navbr_section__link">

                                CONTACT US

                            </a>

                        </li>

                    </ul>

                </nav>



                <!-- =================================================
                 RIGHT ICONS
            ================================================== -->

                <div class="new_navbr_section__icons">

                    <!-- SEARCH -->
                    <button type="button"
                        class="new_navbr_section__icon"
                        id="navbarSearchButton"
                        title="Search"
                        aria-label="Search products and categories">

                        <i class="bi bi-search"></i>

                    </button>

                    <!-- ACCOUNT: Login / Sign Up, or the signed-in customer (assets/js/customer-account.js) -->
                    <!-- Opens the Account Dashboard drawer (#accountDrawer in footer.php). -->
                    <button type="button"
                        class="new_navbr_section__icon"
                        id="accountMenuButton"
                        title="Account"
                        aria-label="Account"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#accountDrawer"
                        aria-controls="accountDrawer">

                        <i class="bi bi-person"></i>

                    </button>

                    <!-- CART -->
                    <button type="button"
                        class="new_navbr_section__icon
                               new_navbr_section__cart"
                        title="Cart"
                        aria-label="Cart"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#cartDrawer"
                        aria-controls="cartDrawer">

                        <i class="bi bi-bag"></i>

                        <span class="new_navbr_section__cart_badge"
                            id="cartBadge">

                            0

                        </span>

                    </button>



                </div>



                <!-- MOBILE BURGER -->
                <button class="new_navbr_section__burger"
                    id="navBurger"
                    type="button"
                    aria-label="Open menu">

                    <i class="bi bi-list"></i>

                </button>

            </div>

        </header>



        <!-- =====================================================
         SEARCH PANEL
         IDs ARE PRESERVED
    ====================================================== -->

        <div class="nivis-search-panel"
            id="navbarSearchPanel"
            aria-hidden="true">

            <div class="nivis-search-panel__box">

                <button class="nivis-search-panel__close"
                    id="navbarSearchClose"
                    type="button"
                    aria-label="Close search">

                    <i class="bi bi-x-lg"></i>

                </button>


                <label class="nivis-search-panel__label"
                    for="navbarSearchInput">

                    Search products and categories

                </label>


                <div class="nivis-search-field">

                    <i class="bi bi-search"></i>

                    <input id="navbarSearchInput"
                        type="search"
                        autocomplete="off"
                        placeholder="Type product or category name">

                </div>


                <div class="nivis-search-results"
                    id="navbarSearchResults">

                </div>

            </div>

        </div>







        <!-- =====================================================
         MOBILE BACKDROP
    ====================================================== -->

        <div class="new_navbr_section__backdrop"
            id="navBackdrop">
        </div>



        <!-- =====================================================
         MOBILE OFFCANVAS
    ====================================================== -->

        <div class="new_navbr_section__offcanvas"
            id="navOffcanvas">

            <div class="new_navbr_section__offcanvas_head">

                <a href="/"
                    class="new_navbr_section__mobile_logo" style="border-radius:10px;">

                    <img data-src="./assets/img/nivislabs_mobile_device.webp" decoding="async"
                        alt="Nivis Labs International">

                </a>


                <button class="new_navbr_section__offcanvas_close"
                    id="navClose"
                    type="button"
                    aria-label="Close menu">

                    <i class="bi bi-x-lg"></i>

                </button>

            </div>



            <ul class="new_navbr_section__mobile_list">



                <li class="new_navbr_section__mobile_item">

                    <a href="index.php"
                        class="new_navbr_section__mobile_plain">

                        Home

                    </a>

                </li>





                <li class="new_navbr_section__mobile_item">

                    <a href="about.php"
                        class="new_navbr_section__mobile_plain">

                        About

                    </a>

                </li>




                <!-- CATEGORY -->
                <li class="new_navbr_section__mobile_item"
                    data-has-sub="true">

                    <div class="new_navbr_section__mobile_row">

                        <a href="products.php" class="new_navbr_section__mobile_label"
                            style="color: inherit; text-decoration: none;">
                            All Products
                        </a>

                        <span class="new_navbr_section__mobile_plus">
                            <i class="bi bi-plus"></i>
                        </span>

                    </div>


                    <ul class="new_navbr_section__mobile_sub"
                        id="navbarCategoryMobile">

                        <li>Loading categories...</li>

                    </ul>

                </li>

                <!-- <li class="new_navbr_section__mobile_item"
                    data-has-sub="true">

                    <div class="new_navbr_section__mobile_row">

                        <span class="new_navbr_section__mobile_label">
                            See The Magic
                        </span>

                        <span class="new_navbr_section__mobile_plus">
                            <i class="bi bi-plus"></i>
                        </span>

                    </div>

                    <ul class="new_navbr_section__mobile_sub"
                        id="navbarSeeMagicMobile">

                        <li><a href="products.php?category=hot-humid">Hot &amp; Humid</a></li>
                        <li><a href="products.php?category=cold-dry">Cold &amp; Dry</a></li>
                        <li><a href="products.php?category=pollutions">Pollutions</a></li>
                        <li><a href="products.php?category=changing-environments">Changing Environments</a></li>

                    </ul>

                </li> -->



                <!-- INGREDIENTS -->
                <!-- <li class="new_navbr_section__mobile_item"
                    data-has-sub="true">

                    <div class="new_navbr_section__mobile_row">

                        <span class="new_navbr_section__mobile_label">
                            Ingredients
                        </span>

                        <span class="new_navbr_section__mobile_plus">
                            <i class="bi bi-plus"></i>
                        </span>

                    </div>


                    <ul class="new_navbr_section__mobile_sub"
                        id="navbarIngredientMobile">

                        <li>
                            <a href="salicylic_acid.php">
                                Salicylic Acid
                            </a>
                        </li>

                        <li>
                            <a href="niacinamide.php">
                                Niacinamide
                            </a>
                        </li>

                        <li>
                            <a href="alpha_arbutin.php">
                                Alpha Arbutin
                            </a>
                        </li>

                        <li>
                            <a href="vitamin_c.php">
                                Vitamin C
                            </a>
                        </li>

                        <li>
                            <a href="retinol.php">
                                Retinol
                            </a>
                        </li>

                        <li>
                            <a href="hyaluronic_acid.php">
                                Hyaluronic Acid
                            </a>
                        </li>

                        <li>
                            <a href="ceramides.php">
                                Ceramides
                            </a>
                        </li>

                    </ul>

                </li> -->

                <!-- STORY -->
                <!-- <li class="new_navbr_section__mobile_item">

                <a href="our-story.php"
                   class="new_navbr_section__mobile_plain">

                    The /Nivis/ Story

                </a>

            </li> -->



                <!-- SKINTHESIS -->
                <li class="new_navbr_section__mobile_item">

                    <a href="skinthesis.php"
                        class="new_navbr_section__mobile_plain">

                        <!-- Skinthesis -->
                        Thesis

                    </a>

                </li>

                <li class="new_navbr_section__mobile_item" data-has-sub="true">
                    <div class="new_navbr_section__mobile_row" role="button" tabindex="0" aria-expanded="false">
                        <span class="new_navbr_section__mobile_label">Climate-Adaptive Skincare</span>
                        <span class="new_navbr_section__mobile_plus" aria-hidden="true">
                            <i class="bi bi-plus"></i>
                        </span>
                    </div>
                    <ul class="new_navbr_section__mobile_sub">
                        <li><a href="products.php?category=climate-tropical-humid">Tropical &amp; Humid</a></li>
                        <li><a href="products.php?category=climate-hot-dry">Hot &amp; Dry</a></li>
                        <li><a href="products.php?category=climate-cold-dry">Cold &amp; Dry</a></li>
                    </ul>
                </li>






                <!-- REWARDS -->
                <!-- <li class="new_navbr_section__mobile_item">

                    <a href="#"
                        onclick="toggleRewards(event)"
                        class="new_navbr_section__mobile_plain">

                        Rewards

                    </a>

                </li> -->



                <!-- CONTACT -->
                <li class="new_navbr_section__mobile_item">

                    <a href="contact.php"
                        class="new_navbr_section__mobile_plain">

                        Contact Us

                    </a>

                </li>


            </ul>

        </div>

    </div>


    <!-- Bootstrap JS -->
    <script src="./assets/vendor/bootstrap-5.3.3.bundle.min.js?v=5.3.3" defer></script>
    <script src="./assets/js/graphql-client.js?v=11" defer></script>
    <script src="./assets/js/search-suggestions.min.js?v=12" defer></script>


  
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const track = document.getElementById('newMarqueeTrack');
        if (!track) return;

        const copyStatus = document.getElementById('newMarqueeCopyStatus');
        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[character]);
        const shippingText = minimum =>
            `FREE SHIPPING ON ORDERS ABOVE ₹${Number(minimum).toLocaleString('en-IN', { maximumFractionDigits: 2 })}`;

        // Offers come from the backend coupons (api/coupons.php). Until they load, or when
        // none are active, the strip shows only the free-shipping line.
        let shipping = shippingText(500);

        function render(coupons) {
            const offers = coupons.length ? coupons : [null];
            track.innerHTML = Array.from({ length: 16 }, (_, index) => {
                const coupon = offers[index % offers.length];
                const couponHtml = coupon ? `
                    <span class="new-marquee-separator">✦</span>
                    <span>${escapeHtml(coupon.label)}</span>
                    <span class="new-marquee-coupon">
                        USE CODE:
                        <button
                            type="button"
                            class="new-marquee-copy"
                            data-code="${escapeHtml(coupon.code)}"
                            tabindex="${index < offers.length ? 0 : -1}"
                            aria-label="Copy coupon code ${escapeHtml(coupon.code)}">${escapeHtml(coupon.code)}</button>
                        ${coupon.description ? `<span>(${escapeHtml(coupon.description.toUpperCase())})</span>` : ''}
                    </span>` : '';
                const shippingHtml = shipping ? `
                    <span class="new-marquee-separator">✦</span>
                    <span>${escapeHtml(shipping)}</span>` : '';
                return `<div class="new-marquee-item">${couponHtml}${shippingHtml}</div>`;
            }).join('');
            track.closest('.new-marquee-section')?.toggleAttribute('hidden', !coupons.length && !shipping);
        }

        render([]);
        window.NivisCatalog?.getCoupons()
            .then(data => {
                const minimum = Number(data.freeShipping?.minimum);
                shipping = data.freeShipping?.enabled && minimum > 0 ? shippingText(minimum) : '';
                render(data.coupons);
            })
            .catch(error => console.warn('Unable to load offers:', error));

        async function copyOfferCode(code) {
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(code);
                    return true;
                }
            } catch {
                // Continue with clipboard fallback.
            }

            const field = document.createElement('textarea');
            field.value = code;
            field.readOnly = true;
            field.style.cssText = 'position:fixed;opacity:0;pointer-events:none';

            const activeElement = document.activeElement;

            document.body.append(field);
            field.select();
            field.setSelectionRange(0, field.value.length);

            try {
                return document.execCommand('copy');
            } catch {
                return false;
            } finally {
                field.remove();
                activeElement?.focus({ preventScroll: true });
            }
        }

        track.addEventListener('click', async event => {
            const button = event.target.closest('.new-marquee-copy');
            if (!button) return;

            const code = button.dataset.code;
            const copied = await copyOfferCode(code);

            if (copyStatus) {
                copyStatus.textContent = copied
                    ? `Coupon code ${code} copied.`
                    : `Could not copy. Use code ${code}.`;
            }

            button.textContent = copied ? 'Copied!' : 'Copy failed';

            window.setTimeout(() => {
                button.textContent = code;
            }, 1600);
        });
    });
</script>



    <script>
        /* â”€â”€â”€ Navbar scroll behaviour â”€â”€â”€ */
        const navbar = document.getElementById('indexNavbar');
        window.addEventListener('scroll', () => {
            if (!navbar) return;
            if (window.scrollY > 10) {
                navbar.classList.add('index_navbar_section--scrolled');
            } else {
                navbar.classList.remove('index_navbar_section--scrolled');
            }
        }, {
            passive: true
        });

        /* â”€â”€â”€ Mobile menu open/close â”€â”€â”€ */
        // Scope all menu controls to the visible, new navbar. There are legacy
        // menu elements above it with the same IDs, so document.getElementById()
        // would otherwise open the hidden legacy drawer instead.
        const navbarRoot = document.querySelector('.new_navbr_section');
        const burger = navbarRoot?.querySelector('#navBurger');
        const offcanvas = navbarRoot?.querySelector('#navOffcanvas');
        const offcanvasLogo = offcanvas?.querySelector('.new_navbr_section__mobile_logo img');
        const backdrop = navbarRoot?.querySelector('#navBackdrop');
        const closeBtn = navbarRoot?.querySelector('#navClose');

        function openMenu() {
            if (offcanvasLogo?.dataset.src) {
                offcanvasLogo.src = offcanvasLogo.dataset.src;
                delete offcanvasLogo.dataset.src;
            }
            offcanvas.classList.add('active');
            backdrop.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeMenu() {
            offcanvas.classList.remove('active');
            backdrop.classList.remove('active');
            document.body.style.overflow = '';
        }

        if (burger && offcanvas && backdrop && closeBtn) {
            burger.addEventListener('click', openMenu);
            closeBtn.addEventListener('click', closeMenu);
            backdrop.addEventListener('click', closeMenu);
        }

        /* â”€â”€â”€ Mobile accordion (+ toggle for sub-services) â”€â”€â”€ */
        document.querySelectorAll('.index_navbar_section__mob-item[data-has-sub]').forEach(item => {
            const row = item.querySelector('.index_navbar_section__mob-row');
            if (!row) return;
            row.addEventListener('click', (event) => {
                const link = event.target.closest('a');
                if (link) {
                    if (item.classList.contains('open')) return;
                    event.preventDefault();
                }
                const isOpen = item.classList.contains('open');
                // Close all others
                document.querySelectorAll('.index_navbar_section__mob-item.open').forEach(el => el.classList.remove('open'));
                if (!isOpen) item.classList.add('open');
            });
        });

        async function loadNavbarCategories() {
            const desktopMenu = navbarRoot?.querySelector('#navbarCategoryDesktop');
            const mobileMenu = navbarRoot?.querySelector('#navbarCategoryMobile');
            const categories = [
                ['Skin Care', 'skin-care', 'skin_care.php'],
                ['Hair Care', 'hair-care', 'hair_care.php'],
                ['Foot Care', 'foot-care', 'foot_care.php'],
                ['Baby Care', 'baby-care', 'baby_care.php']
            ];
            const itemsHtml = categories.map(([label, slug, href]) =>
                `<li><a href="${href}">${label}</a></li>`
            ).join('');

            if (desktopMenu) desktopMenu.innerHTML = itemsHtml;
            if (mobileMenu) mobileMenu.innerHTML = itemsHtml;
        }

        loadNavbarCategories();

        /* Cart badge: shows the item count and follows cart changes. */
        function updateCartBadge() {
            const badge = document.getElementById('cartBadge');
            if (!badge || !window.NivisCart) return;
            badge.textContent = window.NivisCart.count();
        }

        // graphql-client.js (which defines NivisCart) is deferred, so wait for it.
        document.addEventListener('DOMContentLoaded', updateCartBadge, { once: true });
        window.addEventListener('nivis-cart:updated', updateCartBadge);
    </script>

    <style>
        .new_navbr_section__item.is-touch-open .new_navbr_section__dropdown {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transform: translate(-50%, 0);
        }
    </style>
    <script>
        // Touch devices (no hover): first tap on a top menu link with a dropdown
        // shows the sub-categories, second tap opens the page.
        if (window.matchMedia('(hover: none)').matches) {
            document.querySelectorAll('.new_navbr_section__item').forEach(function(item) {
                const link = item.querySelector(':scope > .new_navbr_section__link');
                const dropdown = item.querySelector(':scope > .new_navbr_section__dropdown');
                if (!link || !dropdown) return;
                link.addEventListener('click', function(event) {
                    if (item.classList.contains('is-touch-open')) return;
                    event.preventDefault();
                    document.querySelectorAll('.new_navbr_section__item.is-touch-open')
                        .forEach(function(el) { el.classList.remove('is-touch-open'); });
                    item.classList.add('is-touch-open');
                });
            });
            document.addEventListener('click', function(event) {
                if (event.target.closest('.new_navbr_section__item')) return;
                document.querySelectorAll('.new_navbr_section__item.is-touch-open')
                    .forEach(function(el) { el.classList.remove('is-touch-open'); });
            });
        }

        document.querySelectorAll(
            '.new_navbr_section__mobile_item[data-has-sub="true"]'
        ).forEach(function(item) {

            const row = item.querySelector(
                '.new_navbr_section__mobile_row'
            );

            if (!row) return;

            row.addEventListener('click', function(event) {

                // Like desktop hover + click: first tap on "Category" shows the
                // sub-categories, tapping it again opens the products page.
                const link = event.target.closest('a');
                if (link) {
                    if (item.classList.contains('is-open')) return;
                    event.preventDefault();
                }

                const isOpen = item.classList.toggle('is-open');
                row.setAttribute('aria-expanded', String(isOpen));

                const icon = item.querySelector(
                    '.new_navbr_section__mobile_plus i'
                );

                if (icon) {

                    if (item.classList.contains('is-open')) {
                        icon.classList.remove('bi-plus');
                        icon.classList.add('bi-dash');
                    } else {
                        icon.classList.remove('bi-dash');
                        icon.classList.add('bi-plus');
                    }

                }

            });

            row.addEventListener('keydown', function(event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    row.click();
                }
            });

        });
    </script>




