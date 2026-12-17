<?php
require_once __DIR__ . '/customer_auth.php';
require_once __DIR__ . '/customer_backend.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

// NIVIS backend accounts (customer_account.php): prefill from the saved profile.
if (($_SESSION['auth_backend'] ?? '') === 'nivis' && !empty($_SESSION['customer_id'])) {
    require_once __DIR__ . '/backend_config.php';
    $headers = ['Content-Type: application/json'];
    if (NIVIS_STOREFRONT_KEY !== '') $headers[] = 'X-Nivis-Storefront-Key: ' . NIVIS_STOREFRONT_KEY;
    $curl = curl_init(NIVIS_CATALOG_API_BASE_URL . 'api/customers.php');
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode(['action' => 'profile', 'customer_id' => (int) $_SESSION['customer_id']]),
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15]);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    $fresh = $status === 200 ? (json_decode((string) $body, true)['customer'] ?? null) : null;
    if ($status === 404) {
        // The account was removed or disabled in the backend: end the session.
        unset($_SESSION['nivis_customer'], $_SESSION['customer_id'], $_SESSION['auth_backend'], $_SESSION['logged_in']);
        echo json_encode(['authenticated' => false]);
        exit;
    }
    $customer = is_array($fresh) ? $fresh : ($_SESSION['nivis_customer'] ?? []);
    if (is_array($fresh)) $_SESSION['nivis_customer'] = $fresh;

    // Checkout's state list uses codes such as IN-AP; the profile stores the state name.
    $stateCode = (string) ($customer['state'] ?? '');
    foreach (json_decode(file_get_contents(__DIR__ . '/assets/customer-countries.json'), true)['data']['countries'] as $country) {
        if ($country['code'] !== 'IN') continue;
        foreach ($country['provinces'] as $province) {
            if (strcasecmp($province['name'], $stateCode) === 0) $stateCode = $province['code'];
        }
    }
    echo json_encode([
        'authenticated' => true,
        'customer' => [
            'full_name' => $customer['full_name'] ?? '',
            'email' => $customer['email'] ?? '',
            'phone' => $customer['phone'] ?? '',
            'address_1' => $customer['address_line'] ?? '',
            'address_2' => '',
            'city' => $customer['city'] ?? '',
            'state' => $stateCode,
            'postcode' => $customer['postcode'] ?? '',
            'country' => 'IN',
        ],
    ]);
    exit;
}

if (($_SESSION['auth_backend'] ?? '') !== 'evershop' || empty($_SESSION['backend_access_token'])) {
    echo json_encode(['authenticated' => false]);
    exit;
}

try {
    $profile = customer_backend_profile();
    if (!$profile) {
        echo json_encode(['authenticated' => false]);
        exit;
    }
    $addresses = $profile['addresses'] ?? [];
    $address = $addresses[0] ?? [];
    foreach ($addresses as $candidate) {
        if (!empty($candidate['isDefault'])) {
            $address = $candidate;
            break;
        }
    }
    $countryCode = $address['country']['code'] ?? 'IN';
    $provinceCode = (string) ($address['province']['code'] ?? '');
    $provinceAliases = ['TS' => 'IN-TG', 'TG' => 'IN-TG', 'CG' => 'IN-CT', 'UK' => 'IN-UT', 'UT' => 'IN-UT', 'GO' => 'IN-GA', 'OD' => 'IN-OR', 'OR' => 'IN-OR'];
    $provinceCode = $provinceAliases[strtoupper($provinceCode)] ?? $provinceCode;
    if ($countryCode === 'IN' && preg_match('/^[A-Z]{2}$/i', $provinceCode)) {
        $provinceCode = 'IN-' . strtoupper($provinceCode);
    }
    echo json_encode([
        'authenticated' => true,
        'customer' => [
            'full_name' => $profile['fullName'] ?? '',
            'email' => $profile['email'] ?? '',
            'phone' => $address['telephone'] ?? '',
            'address_1' => $address['address1'] ?? '',
            'address_2' => $address['address2'] ?? '',
            'city' => $address['city'] ?? '',
            'state' => $provinceCode,
            'postcode' => $address['postcode'] ?? '',
            'country' => $countryCode
        ]
    ]);
} catch (CustomerBackendException $error) {
    if ($error->getCode() === 401) {
        echo json_encode(['authenticated' => false]);
        exit;
    }
    http_response_code(503);
    echo json_encode(['error' => $error->getMessage()]);
}
