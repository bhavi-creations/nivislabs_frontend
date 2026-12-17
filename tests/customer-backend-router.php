<?php
// Test router: run only under PHP's local development server.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
header('Content-Type: application/json');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$body = json_decode(file_get_contents('php://input'),true) ?: [];
function fixture_response($data) { echo json_encode(['data'=>$data]); exit; }
function fixture_error($code, $message) { http_response_code($code); echo json_encode(['error'=>['message'=>$message]]); exit; }
$otpPath = '/api/gi-whatsapp/customer/';
if ($path === $otpPath . 'request-code' || $path === $otpPath . 'verify-code') {
    session_name('fixtureOtpSession');
    session_start();
    $phone = $body['phone'] ?? '';
    $purpose = $body['purpose'] ?? (isset($body['registration']) ? 'registration' : '');
    if ($path === $otpPath . 'request-code') {
        if ($phone !== '+919876543210' || !in_array($purpose, ['registration', 'signin'], true)) {
            fixture_error(400, 'Invalid OTP request');
        }
        $requestNumber = ($_SESSION['fixture_otp_request_number'] ?? 0) + 1;
        $_SESSION['fixture_otp_request_number'] = $requestNumber;
        $challengeId = sprintf('11111111-1111-4111-811%d-%012d', (int)($purpose === 'signin'), $requestNumber);
        $code = $purpose === 'registration' ? '012345' : (string)(654320 + $requestNumber);
        $_SESSION['fixture_otp'] = compact('phone', 'purpose', 'challengeId', 'code');
        fixture_response(['challengeId'=>$challengeId, 'resendAfter'=>1]);
    }
    $challenge = $_SESSION['fixture_otp'] ?? [];
    if (($challenge['purpose'] ?? null) !== $purpose || $challenge['phone'] !== $phone
        || $challenge['challengeId'] !== ($body['challengeId'] ?? '') || $challenge['code'] !== ($body['code'] ?? '')) {
        fixture_error(400, 'The verification code is invalid or expired.');
    }
    if ($purpose === 'registration' && ($body['registration']['email'] ?? '') !== 'backend-test@example.invalid') {
        fixture_error(400, 'Missing registration details');
    }
    unset($_SESSION['fixture_otp']);
    fixture_response(['accessToken'=>'fixture-access','refreshToken'=>'fixture-refresh','customer'=>[
        'customer_id'=>98765,'uuid'=>'fixture-customer','full_name'=>'Backend Customer','email'=>'backend-test@example.invalid'
    ]]);
}
if ($path === '/api/customer/tokens') {
    if (($body['email']??'') !== 'backend-test@example.invalid' || ($body['password']??'') !== 'BackendTest123') fixture_error(400,'Invalid email or password');
    fixture_response(['accessToken'=>'fixture-access','refreshToken'=>'fixture-refresh']);
}
if ($path === '/api/customers/reset-password') fixture_response([]);
if ($path === '/api/customers/password') {
    if (($body['token']??'') !== str_repeat('a',128)) fixture_error(400,'Token is invalid or expired');
    fixture_response([]);
}
if (($_SERVER['HTTP_AUTHORIZATION']??'') !== 'Bearer fixture-access') fixture_error(401,'Unauthorized');
if ($path === '/api/customers/fixture-customer/addresses') fixture_response([]);
if ($path === '/api/graphql') {
    $orders = [
        [
            'orderNumber' => 'BACKEND-001', 'uuid' => 'fixture-order', 'currency' => 'INR',
            'grandTotal' => ['value' => 499], 'createdAt' => ['text' => '21 October 2026'],
            'paymentStatus' => ['code' => 'cod_captured', 'name' => 'Paid'], 'totalQty' => 0,
            'items' => [['productName' => 'Backend serum', 'qty' => 2]]
        ],
        [
            'orderNumber' => 'BACKEND-002', 'uuid' => 'fixture-razorpay',
            'paymentStatus' => ['code' => 'razorpay_captured', 'name' => 'Captured'], 'totalQty' => 3
        ],
        [
            'orderNumber' => 'BACKEND-003', 'uuid' => 'fixture-custom',
            'paymentStatus' => ['code' => 'legacy_settled', 'name' => 'Paid'], 'totalQty' => 1
        ],
        [
            'orderNumber' => 'BACKEND-004', 'uuid' => 'fixture-pending',
            'paymentStatus' => ['code' => 'cod_pending', 'name' => 'Paid'], 'totalQty' => 4,
            'shipment' => ['trackingNumber' => 'FIXTURE-AWB']
        ],
        [
            'orderNumber' => 'BACKEND-005', 'uuid' => 'fixture-refunded',
            'paymentStatus' => ['code' => 'razorpay_refunded', 'name' => 'Refunded'], 'totalQty' => 5
        ],
        [
            'orderNumber' => 'BACKEND-006', 'uuid' => 'fixture-unknown',
            'paymentStatus' => null, 'totalQty' => 6
        ]
    ];
    fixture_response(['currentCustomer' => [
        'customerId' => 98765, 'uuid' => 'fixture-customer', 'fullName' => 'Backend Customer',
        'email' => 'backend-test@example.invalid',
        'addresses' => [[
            'telephone' => '9876543210', 'address1' => 'Backend address', 'postcode' => '533101',
            'province' => ['name' => 'Andhra Pradesh'], 'country' => ['name' => 'India'], 'isDefault' => true
        ]],
        'orders' => $orders
    ]]);
}
fixture_error(404,'Unknown test endpoint');
