<?php

require_once __DIR__ . '/backend_config.php';
require_once __DIR__ . '/customer_auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function checkoutOrderReply(array $result, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    checkoutOrderReply(['error' => 'Method not allowed.'], 405);
}
if (strcasecmp(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]), 'application/json') !== 0) {
    checkoutOrderReply(['error' => 'Send a JSON order.'], 415);
}

$raw = file_get_contents('php://input', false, null, 0, 65537);
if ($raw === false || strlen($raw) > 65536) {
    checkoutOrderReply(['error' => 'The order request is too large.'], 413);
}
$input = json_decode($raw, true);
if (!is_array($input) || ($input['payment_method'] ?? '') !== 'cod') {
    checkoutOrderReply(['error' => 'Select cash on delivery and review your order.'], 400);
}

$url = NIVIS_CATALOG_API_BASE_URL . 'api/checkout.php';
$scheme = parse_url($url, PHP_URL_SCHEME);
if ($scheme !== 'https' && !($scheme === 'http' && in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true))) {
    checkoutOrderReply(['error' => 'Checkout is temporarily unavailable.'], 503);
}

$curl = curl_init($url);
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_POSTFIELDS => $raw,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 20,
]);
$body = curl_exec($curl);
$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
curl_close($curl);
$result = is_string($body) ? json_decode($body, true) : null;

if ($status >= 400 && $status < 500 && is_array($result) && is_string($result['error'] ?? null)) {
    checkoutOrderReply($result, $status);
}
if ($status !== 200 || !is_array($result) || ($result['payment_method'] ?? '') !== 'cod'
    || ($result['order_status'] ?? '') === 'canceled' || !is_string($result['order_number'] ?? null)
    || !is_numeric($result['grand_total'] ?? null)) {
    $canceled = ($result['order_status'] ?? '') === 'canceled';
    checkoutOrderReply(['error' => $canceled ? 'This order was canceled. Review your cart to place a new order.'
        : 'Checkout could not confirm your order. Please try again.'], $canceled ? 409 : 502);
}

$orderNumber = $result['order_number'];
$_SESSION['nivis_confirmed_orders'][$orderNumber] = [
    'order_number' => $orderNumber,
    'amount_subunits' => (int) round((float) $result['grand_total'] * 100),
    'payment_method' => 'cod',
    'payment_status' => $result['payment_status'],
];
$_SESSION['nivis_confirmed_orders'] = array_slice($_SESSION['nivis_confirmed_orders'], -10, null, true);

checkoutOrderReply([
    'order_number' => $orderNumber,
    'confirmation_url' => 'order-confirmation.php?order=' . rawurlencode($orderNumber),
]);
