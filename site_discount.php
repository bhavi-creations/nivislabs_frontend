<?php
require_once __DIR__ . '/backend_config.php';

function site_discount_request(string $method, string $path, ?array $payload = null): array
{
    $headers = ['Content-Type: application/json'];
    if (($_SESSION['auth_backend'] ?? '') === 'evershop' && !empty($_SESSION['backend_access_token'])) {
        $headers[] = 'Authorization: Bearer ' . $_SESSION['backend_access_token'];
    }
    $ch = curl_init(EVERSHOP_API_BASE_URL . $path);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ];
    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload);
    }
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    $decoded = json_decode((string) $response, true);
    $ok = $error === '' && $httpCode >= 200 && $httpCode < 300
        && ($httpCode === 204 || is_array($decoded)) && empty($decoded['error']) && empty($decoded['errors']);
    return ['ok' => $ok, 'data' => $decoded];
}

/** Remove an old automatic discount while preserving a code the shopper applied. */
function site_discount_remove_legacy(string $cartId): bool
{
    $result = site_discount_request('POST', '/graphql', [
        'query' => 'query CartCoupon($id: String!) { cart(id: $id) { coupon } }',
        'variables' => ['id' => $cartId],
    ]);
    $cart = $result['data']['data']['cart'] ?? null;
    if (!$result['ok'] || !is_array($cart)) {
        return false;
    }

    $coupon = trim((string) ($cart['coupon'] ?? ''));
    $manualCoupon = trim((string) ($_SESSION['evershop_coupon_code'] ?? ''));
    $legacyCoupons = ['NIVIS10', 'YEAREND26', strtoupper(trim((string) getenv('NIVIS_SITE_DISCOUNT_COUPON')))];
    if ($coupon === '' || strcasecmp($coupon, $manualCoupon) === 0 || !in_array(strtoupper($coupon), $legacyCoupons, true)) {
        return true;
    }
    $result = site_discount_request('DELETE', '/carts/' . rawurlencode($cartId) . '/coupons/' . rawurlencode($coupon));
    return $result['ok'];
}
