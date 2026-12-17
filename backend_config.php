<?php
define('EVERSHOP_BASE_URL', getenv('EVERSHOP_BASE_URL') ?: 'https://admin.nivislabs.in/');
// define('EVERSHOP_BASE_URL', getenv('EVERSHOP_BASE_URL') ?: 'http://localhost:3000');
define('EVERSHOP_GRAPHQL_URL', rtrim(EVERSHOP_BASE_URL, '/') . '/api/graphql');
define('EVERSHOP_ASSET_BASE_URL', rtrim(EVERSHOP_BASE_URL, '/'));
define('EVERSHOP_API_BASE_URL', rtrim(EVERSHOP_BASE_URL, '/') . '/api');
// Catalog API (categories, product listings, product details) and its images.
// Override per environment with the NIVIS_CATALOG_API_BASE_URL environment variable.
$catalogApiUrl = getenv('NIVIS_CATALOG_API_BASE_URL');
if ($catalogApiUrl === false || trim((string) $catalogApiUrl) === '') {
    $requestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostname = strtolower((string) parse_url('//' . $requestHost, PHP_URL_HOST));
    $isLocalHost = in_array($hostname, ['localhost', '127.0.0.1', '::1'], true);
    $catalogApiUrl = $isLocalHost
        ? 'http://localhost/nivisbackend/'
        : 'https://nivislabsbackend.bhavicreations.com/';
}
define('NIVIS_CATALOG_API_BASE_URL', rtrim(trim((string) $catalogApiUrl), '/') . '/');
// Shared secret the storefront sends to the backend's customer-account API
// (api/customers.php). Set the same NIVIS_STOREFRONT_KEY on both servers.
define('NIVIS_STOREFRONT_KEY', (string) (getenv('NIVIS_STOREFRONT_KEY') ?: ''));
const NIVIS_CATALOG_CACHE_TTL = 120;
const NIVIS_CATEGORY_CACHE_VERSION = 'v15';

// A configured standard rate can be shown when EverShop only returns a free rate.
$standardShippingAmount = filter_var(getenv('EVERSHOP_FALLBACK_SHIPPING_METHOD_AMOUNT'), FILTER_VALIDATE_FLOAT);
define('NIVIS_STANDARD_SHIPPING_AMOUNT', $standardShippingAmount > 0 ? $standardShippingAmount : null);

?>
