<?php

$storefrontOrigin = 'https://nivislabs.in';
$storefrontRoute = pathinfo($_SERVER['SCRIPT_FILENAME'] ?? 'index.php', PATHINFO_FILENAME);
$storefrontCanonical = $storefrontOrigin . ($storefrontRoute === 'index' ? '/' : '/' . rawurlencode($storefrontRoute));
$storefrontTitle = $storefrontRoute === 'index'
    ? 'Nivis Labs | Dermatologist-Tested Skincare Products for Healthy Skin'
    : ucwords(str_replace(['-', '_'], ' ', $storefrontRoute)) . ' | Nivis Labs';
$storefrontDescription = 'Science backed skincare formulated for every climate.';

$storefrontPages = [
    'about' => ['About', 'Meet Nivis Labs International and explore our approach to skincare, haircare and personal wellness.'],
    'our-story' => ['Our Story', 'Learn the story behind Nivis Labs and our approach to climate-adaptive skincare.'],
    'products' => ['Skincare and Haircare Products', 'Browse Nivis Labs skincare, haircare and personal wellness products by category and concern.'],
    'category' => ['Product Categories', 'Explore Nivis Labs products by category and find information on ingredients and skincare concerns.'],
    'product-detail' => ['Product Details', 'Explore product information, ingredients and directions for use from Nivis Labs.'],
    'skin_care' => ['Skin Care', 'Browse Nivis Labs skincare by concern, including sunscreen, brightening, acne and dehydration.'],
    'hair_care' => ['Hair Care', 'Explore Nivis Labs haircare products by category and concern.'],
    'foot_care' => ['Foot Care', 'Browse Nivis Labs foot care products and view product information.'],
    'baby_care' => ['Baby Care', 'Browse Nivis Labs baby care products and view product information.'],
    'contact' => ['Contact', 'Find contact information for Nivis Labs International and get help with products and orders.'],
    'refund' => ['Refund Policy', 'Read the Nivis Labs refund policy and get information on refund requests.'],
    'privacy_policy' => ['Privacy Policy', 'Read the Nivis Labs privacy policy to learn how we handle personal information.'],
    'terms_condition' => ['Terms and Conditions', 'Read the terms and conditions for using the Nivis Labs website and placing orders.'],
    'shipping_returns' => ['Shipping and Returns', 'Find information on Nivis Labs shipping and returns.']
];

if (isset($storefrontPages[$storefrontRoute])) {
    [$pageTitle, $storefrontDescription] = $storefrontPages[$storefrontRoute];
    $storefrontTitle = $pageTitle . ' | Nivis Labs';
}

$storefrontQueryKey = match ($storefrontRoute) {
    'products', 'category' => 'category',
    'product-detail' => 'product',
    default => null
};
$storefrontQuery = $storefrontQueryKey !== null && is_string($_GET[$storefrontQueryKey] ?? null)
    ? trim($_GET[$storefrontQueryKey])
    : '';

if ($storefrontQuery !== '' && strlen($storefrontQuery) <= 200) {
    $storefrontCanonical .= '?' . $storefrontQueryKey . '=' . rawurlencode($storefrontQuery);

    if ($storefrontQueryKey === 'category' && preg_match('/^[a-z0-9][a-z0-9 _-]*$/i', $storefrontQuery)) {
        $categoryTitle = ucwords(str_replace(['-', '_'], ' ', $storefrontQuery));
        $storefrontTitle = $categoryTitle . ' Products | Nivis Labs';
        $storefrontDescription = 'Browse ' . $categoryTitle . ' products from Nivis Labs.';
    }
    if ($storefrontQueryKey === 'product') {
        require_once __DIR__ . '/backend_config.php';
        require_once __DIR__ . '/public_catalog_cache.php';
        $catalog = readPublicCatalogJson(__DIR__ . '/cache/category-products-' . NIVIS_CATEGORY_CACHE_VERSION . '-all.json');
        foreach ($catalog['products'] ?? [] as $catalogProduct) {
            if (strcasecmp($catalogProduct['urlKey'] ?? '', $storefrontQuery) !== 0) {
                continue;
            }
            $storefrontTitle = $catalogProduct['name'] . ' | Nivis Labs';
            $description = trim(strip_tags($catalogProduct['description'] ?? ''));
            if ($description !== '') {
                $storefrontDescription = mb_strimwidth($description, 0, 160, '…', 'UTF-8');
            }
            break;
        }
    }
}

$storefrontNoindex = in_array($storefrontRoute, ['admin', 'checkout', 'order-confirmation', 'login', 'status', 'test'], true)
    || ($storefrontRoute === 'product-detail' && $storefrontQuery === '');

function storefrontMeta(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
