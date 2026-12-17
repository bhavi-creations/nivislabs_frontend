<?php
// Confirms a Razorpay payment with the NIVIS backend (api/payment.php), which
// checks the signature, confirms the amount with Razorpay and marks the order
// paid. A confirmed order is remembered in the session for order-confirmation.php.
require_once __DIR__ . '/backend_config.php';
require_once __DIR__ . '/customer_auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function jsonResponse($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$field = static fn(string $key): string => is_array($input) && is_string($input[$key] ?? null) ? trim($input[$key]) : '';
$orderNumber = $field('order_id');
$paymentId = $field('razorpay_payment_id');
$gatewayOrderId = $field('razorpay_order_id');
$signature = $field('razorpay_signature');

if ($orderNumber === '' || $paymentId === '' || $gatewayOrderId === '' || $signature === '') {
    jsonResponse(['success' => false, 'message' => 'Missing payment verification fields.'], 400);
}

$confirmationUrl = 'order-confirmation.php?order=' . rawurlencode($orderNumber);
$verificationHash = hash('sha256', json_encode([$gatewayOrderId, $paymentId, $signature]));
$confirmed = $_SESSION['nivis_confirmed_orders'][$orderNumber] ?? null;
if (isset($confirmed['verification_hash']) && hash_equals($confirmed['verification_hash'], $verificationHash)) {
    jsonResponse(['success' => true, 'order_id' => $orderNumber, 'confirmation_url' => $confirmationUrl]);
}

$curl = curl_init(NIVIS_CATALOG_API_BASE_URL . 'api/payment.php');
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
        'order_number' => $orderNumber,
        'razorpay_order_id' => $gatewayOrderId,
        'razorpay_payment_id' => $paymentId,
        'razorpay_signature' => $signature,
    ]),
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 45,
]);
$body = curl_exec($curl);
$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$error = curl_error($curl);
curl_close($curl);

$result = is_string($body) ? json_decode($body, true) : null;
if ($body === false || $status < 200 || $status >= 300 || !is_array($result) || ($result['payment_status'] ?? '') !== 'captured') {
    if ($error !== '') {
        error_log('NIVIS payment verification could not reach the backend: ' . $error);
    }
    // 5xx means confirmation may still succeed on retry; 4xx means the payment was rejected.
    $retryable = $body === false || $status >= 500 || $status === 0;
    jsonResponse([
        'success' => false,
        'message' => is_array($result) && isset($result['error']) ? $result['error'] : 'Payment verification failed.',
        'retryable' => $retryable,
        'order_id' => $orderNumber,
    ], $retryable ? 502 : 422);
}

$_SESSION['nivis_confirmed_orders'][$orderNumber] = [
    'order_number' => $result['order_number'],
    'amount_subunits' => (int) round((float) $result['grand_total'] * 100),
    'verification_hash' => $verificationHash,
];
$_SESSION['nivis_confirmed_orders'] = array_slice($_SESSION['nivis_confirmed_orders'], -10, null, true);

jsonResponse([
    'success' => true,
    'message' => 'Payment verified successfully.',
    'order_id' => $orderNumber,
    'confirmation_url' => $confirmationUrl,
]);
