<?php
// Customer sign-up / login / logout for the navbar account menu, backed by the
// NIVIS backend (api/customers.php). The signed-in profile is kept in the session.
//   GET                      -> { authenticated, customer? }
//   POST { action: 'register', full_name, phone, email, address_line, city, state, postcode, password }
//   POST { action: 'login', identifier, password }
//   POST { action: 'logout' }
// POSTs must be JSON with the X-Nivis-Account header, which other sites cannot send.
require_once __DIR__ . '/backend_config.php';
require_once __DIR__ . '/customer_auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function account_respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function account_session_customer(): ?array
{
    return ($_SESSION['auth_backend'] ?? '') === 'nivis' && !empty($_SESSION['customer_id'])
        && is_array($_SESSION['nivis_customer'] ?? null) ? $_SESSION['nivis_customer'] : null;
}

function account_public(array $customer): array
{
    return array_intersect_key($customer, array_flip(['full_name', 'email', 'phone', 'address_line', 'city', 'state', 'postcode']));
}

/** Calls the backend account API; returns [status, decoded body]. */
function account_backend(array $payload): array
{
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if (NIVIS_STOREFRONT_KEY !== '') {
        $headers[] = 'X-Nivis-Storefront-Key: ' . NIVIS_STOREFRONT_KEY;
    }
    $url = NIVIS_CATALOG_API_BASE_URL . 'api/customers.php';
    $scheme = parse_url($url, PHP_URL_SCHEME);
    $host = parse_url($url, PHP_URL_HOST);
    if ($scheme !== 'https' && !($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true))) {
        return [0, []];
    }
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
    ]);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    $data = is_string($body) ? json_decode($body, true) : null;
    return [$body === false ? 0 : $status, is_array($data) ? $data : []];
}

function account_sign_in(array $customer): void
{
    session_regenerate_id(true);
    unset($_SESSION['backend_access_token'], $_SESSION['evershop_cart_uuid'], $_SESSION['evershop_coupon_code']);
    $_SESSION['auth_backend'] = 'nivis';
    $_SESSION['customer_id'] = (int) $customer['id'];
    $_SESSION['customer_name'] = $customer['full_name'];
    $_SESSION['logged_in'] = true;
    $_SESSION['website_login'] = true;
    $_SESSION['nivis_customer'] = $customer;
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
if ($method === 'GET') {
    $customer = account_session_customer();
    account_respond($customer ? ['authenticated' => true, 'customer' => account_public($customer)] : ['authenticated' => false]);
}
if ($method !== 'POST') {
    header('Allow: GET, POST');
    account_respond(['error' => 'Method not allowed.'], 405);
}

// Same-site only: a custom header and JSON body, and a matching Origin when the browser sends one.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if (($_SERVER['HTTP_X_NIVIS_ACCOUNT'] ?? '') !== '1'
    || strcasecmp(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]), 'application/json') !== 0
    || ($origin !== '' && strcasecmp((string) parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : ''), $host) !== 0)) {
    account_respond(['error' => 'This request is not allowed.'], 403);
}

$input = json_decode((string) file_get_contents('php://input', false, null, 0, 16384), true);
if (!is_array($input)) {
    account_respond(['error' => 'Send a JSON object.'], 400);
}
$action = $input['action'] ?? '';

if ($action === 'logout') {
    unset($_SESSION['nivis_customer'], $_SESSION['customer_id'], $_SESSION['customer_name'],
        $_SESSION['logged_in'], $_SESSION['website_login'], $_SESSION['auth_backend'], $_SESSION['backend_access_token']);
    session_regenerate_id(true);
    account_respond(['authenticated' => false]);
}

if ($action !== 'register' && $action !== 'login') {
    account_respond(['error' => 'Unknown action.'], 400);
}

$fields = $action === 'register'
    ? ['full_name', 'phone', 'email', 'address_line', 'city', 'state', 'postcode', 'password']
    : ['identifier', 'password'];
$payload = ['action' => $action];
foreach ($fields as $field) {
    $payload[$field] = is_string($input[$field] ?? null) ? $input[$field] : '';
}

[$status, $result] = account_backend($payload);
if ($status === 200 && is_array($result['customer'] ?? null)) {
    account_sign_in($result['customer']);
    account_respond(['authenticated' => true, 'customer' => account_public($result['customer'])]);
}
if ($status >= 400 && $status < 500 && $status !== 403 && isset($result['error'])) {
    account_respond(['error' => $result['error']], $status);
}
error_log('NIVIS account ' . $action . ': backend returned HTTP ' . $status);
account_respond(['error' => 'Accounts are unavailable right now. Please try again in a moment.'], 503);
