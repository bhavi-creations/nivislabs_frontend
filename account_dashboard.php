<?php

require_once __DIR__ . '/customer_auth.php';
require_once __DIR__ . '/customer_backend.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

if (
    ($_SESSION['auth_backend'] ?? '') !== 'evershop' ||
    empty($_SESSION['backend_access_token'])
) {
    echo json_encode(['authenticated' => false]);
    exit;
}

$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));

$view = $_GET['view'] ?? '';
if ($view === 'summary') {
    $notice = $_SESSION['auth_notice'] ?? '';
    unset($_SESSION['auth_notice']);
    echo json_encode([
        'authenticated' => true,
        'notice' => $notice,
        'customer' => [
            'name' => $_SESSION['customer_name'] ?? '',
            'email' => $_SESSION['customer_email'] ?? '',
            'phone' => $_SESSION['customer_phone'] ?? '',
        ],
    ]);
    exit;
}

try {
    $profile = customer_backend_profile($view !== 'profile');

    if (!$profile) {
        throw new CustomerBackendException('Your account details are temporarily unavailable. Please try again.', 503);
    }

    $addresses = $profile['addresses'] ?? [];
    $address = $addresses[0] ?? [];
    foreach ($addresses as $entry) {
        if (!empty($entry['isDefault'])) {
            $address = $entry;
            break;
        }
    }

    $countryCatalog = json_decode(file_get_contents(__DIR__ . '/assets/customer-countries.json'), true)['data']['countries'] ?? [];
    $formatProvince = static function ($province, $countryCode) use ($countryCatalog) {
        $code = is_array($province) ? (string) ($province['code'] ?? '') : '';
        $name = is_array($province) ? (string) ($province['name'] ?? '') : '';
        $legacyCodes = [
            'TS' => 'IN-TG', 'TG' => 'IN-TG', 'CG' => 'IN-CT', 'UK' => 'IN-UT',
            'UT' => 'IN-UT', 'GO' => 'IN-GA', 'OD' => 'IN-OR', 'OR' => 'IN-OR'
        ];
        $lookupCode = $legacyCodes[strtoupper($code)] ?? $code;
        if ($countryCode === 'IN' && preg_match('/^[A-Z]{2}$/i', $lookupCode)) {
            $lookupCode = 'IN-' . strtoupper($lookupCode);
        }
        foreach ($countryCatalog as $catalogCountry) {
            if (($catalogCountry['code'] ?? '') !== $countryCode) continue;
            foreach ($catalogCountry['provinces'] ?? [] as $catalogProvince) {
                if (($catalogProvince['code'] ?? '') === $lookupCode || ($name !== '' && strcasecmp($catalogProvince['name'], $name) === 0)) {
                    return ['name' => $catalogProvince['name'], 'code' => $catalogProvince['code']];
                }
            }
        }
        return [
            'name' => strtoupper($name) === 'INVALID_PROVINCE' ? '' : $name,
            'code' => strtoupper($code) === 'INVALID_PROVINCE' ? '' : $code
        ];
    };
    $priceValue = static fn($order, $field) => (float) ($order[$field]['value'] ?? 0);
    $formatAddress = static function ($address) use ($formatProvince) {
        if (!is_array($address)) {
            return null;
        }
        $countryCode = $address['country']['code'] ?? '';
        $province = $formatProvince($address['province'] ?? [], $countryCode);

        return [
            'full_name' => $address['fullName'] ?? '',
            'address_1' => $address['address1'] ?? '',
            'address_2' => $address['address2'] ?? '',
            'city' => $address['city'] ?? '',
            'postcode' => $address['postcode'] ?? '',
            'telephone' => $address['telephone'] ?? '',
            'province' => $province['name'],
            'province_code' => $province['code'],
            'country_code' => $countryCode,
            'country' => $address['country']['name'] ?? ''
        ];
    };

    $orders = [];
    $paidOrders = [];
    $paidOrdersCount = 0;
    $productsPurchased = 0;
    $paymentKey = static fn($value) => is_string($value)
        ? preg_replace('/[\s-]+/', '_', strtolower(trim($value)))
        : '';

    foreach ($profile['orders'] ?? [] as $order) {
        $payment = $order['paymentStatus'] ?? null;
        $paymentLabel = is_array($payment) ? trim((string) ($payment['name'] ?? '')) : '';
        $code = $paymentKey(is_array($payment) ? ($payment['code'] ?? null) : $payment)
            ?: $paymentKey($order['payment_status'] ?? null);
        $label = $paymentKey($paymentLabel);
        $status = $code ?: ($label ?: 'unknown');
        $paidCode = in_array($code, [
            'paid', 'captured', 'success', 'succeeded', 'completed', 'complete',
            'cod_paid', 'cod_captured', 'razorpay_paid', 'razorpay_captured', 'stripe_captured', 'paypal_captured'
        ], true);
        $paidLabel = in_array($label, ['paid', 'captured', 'payment_paid', 'payment_captured'], true);
        $unconfirmedCode = preg_match('/(?:^|_)(?:pending|authorized|authorised|failed|canceled|cancelled|refunded|voided|unpaid|uncaptured|not_paid|partial_paid|partially_paid)(?:_|$)/', $code) === 1;
        $isPaid = $paidCode || ($paidLabel && !$unconfirmedCode);
        $statusText = $status === 'unknown' ? 'Payment status unavailable' : ucfirst(str_replace('_', ' ', $status));
        if ($isPaid) {
            $statusText = $paidLabel ? $paymentLabel : 'Paid';
        } elseif ($paymentLabel !== '' && !$paidLabel) {
            $statusText = $paymentLabel;
        }

        $items = array_map(static function ($item) {
            $thumbnail = trim((string) ($item['thumbnail'] ?? ''));
            if ($thumbnail !== '' && !preg_match('#^(?:https?:)?//#i', $thumbnail)) {
                $thumbnail = EVERSHOP_ASSET_BASE_URL . '/' . ltrim($thumbnail, '/');
            } elseif (str_starts_with($thumbnail, '//')) {
                $thumbnail = 'https:' . $thumbnail;
            }

            return [
                'name' => $item['productName']
                    ?? $item['product_name']
                    ?? $item['name']
                    ?? 'Product',
                'sku' => $item['productSku'] ?? '',
                'thumbnail' => $thumbnail,
                'quantity' => (int) ($item['qty'] ?? $item['quantity'] ?? 1),
                'unit_price' => (float) ($item['productPrice']['value'] ?? 0),
                'line_total' => (float) ($item['lineTotal']['value'] ?? 0)
            ];
        }, $order['items'] ?? []);

        $quantity = (int) ($order['totalQty'] ?? 0);
        if ($quantity <= 0) $quantity = array_sum(array_column($items, 'quantity'));

        if ($isPaid) {
            $paidOrdersCount++;
            $productsPurchased += $quantity;
        }

        $createdAt = $order['createdAt']['text']
            ?? $order['createdAt']
            ?? $order['created_at']
            ?? '';
        if (is_string($createdAt) && $createdAt !== '') {
            try {
                $createdAt = (new DateTimeImmutable($createdAt, new DateTimeZone('Asia/Kolkata')))
                    ->setTimezone(new DateTimeZone('Asia/Kolkata'))
                    ->format('d M Y, h:i A');
            } catch (Throwable $dateError) {
                // Keep the original backend value if it is not a parseable date.
            }
        }

        $shipment = $order['shipment'] ?? [];
        $orderData = [
            'uuid' => $order['uuid'] ?? '',
            'order_id' => $order['orderNumber']
                ?? $order['order_number']
                ?? $order['id']
                ?? '',
            'currency' => $order['currency'] ?? 'INR',
            'amount_subunits' => (int) round(
                $priceValue($order, 'grandTotal') * 100
                ?: (float) ($order['grand_total'] ?? 0) * 100
            ),
            'subtotal' => $priceValue($order, 'subTotal'),
            'shipping_amount' => $priceValue($order, 'shippingFeeInclTax'),
            'discount_amount' => $priceValue($order, 'discountAmount'),
            'tax_amount' => $priceValue($order, 'totalTaxAmount'),
            'total_weight' => $order['totalWeight'] ?? ['value' => 0, 'unit' => 'kg'],
            'quantity' => $quantity,
            'coupon' => $order['coupon'] ?? '',
            'payment_method' => $order['paymentMethodName'] ?? '',
            'shipping_method' => $order['shippingMethodName'] ?? '',
            'status_label' => $order['status']['name'] ?? 'Processing',
            'no_shipping_required' => !empty($order['noShippingRequired']),
            'payment_status' => $isPaid ? 'paid' : $status,
            'payment_status_label' => $statusText,
            'shipment_status_label' => $order['shipmentStatus']['name'] ?? 'Pending',
            'created_at' => $createdAt,
            'customer_name' => $order['customerFullName'] ?? $profile['fullName'] ?? '',
            'customer_email' => $order['customerEmail'] ?? $profile['email'] ?? '',
            'shipping_note' => $order['shippingNote'] ?? '',
            'shipment' => [
                'awb' => $shipment['trackingNumber'] ?? '',
                'tracking_url' => $shipment['shiprocketTrackingUrl'] ?? '',
                'courier' => $shipment['shiprocketCourierName'] ?? '',
                'status' => $shipment['shiprocketStatus'] ?? ''
            ],
            'shipping_address' => $formatAddress($order['shippingAddress'] ?? null),
            'billing_address' => $formatAddress($order['billingAddress'] ?? null),
            'items' => $items,
            'activities' => array_map(static fn($activity) => [
                'comment' => $activity['comment'] ?? '',
                'created_at' => $activity['createdAt']['text'] ?? ''
            ], $order['activities'] ?? [])
        ];

        $orders[] = $orderData;
        if ($isPaid) {
            $paidOrders[] = $orderData;
        }
    }

    $customerCountryCode = $address['country']['code'] ?? 'IN';
    $customerProvince = $formatProvince($address['province'] ?? [], $customerCountryCode);

    echo json_encode([
        'authenticated' => true,
        'csrf' => $_SESSION['csrf'],
        'customer' => [
            'name' => $profile['fullName'] ?? '',
            'email' => $profile['email'] ?? '',
            'phone' => ($address['telephone'] ?? '') ?: ($_SESSION['customer_phone'] ?? ''),
            'address' => implode(', ', array_filter([
                $address['address1'] ?? '',
                $address['address2'] ?? '',
                $address['city'] ?? '',
                $customerProvince['name'],
                $address['postcode'] ?? '',
                $address['country']['name'] ?? ''
            ])),
            'address_1' => $address['address1'] ?? '',
            'address_2' => $address['address2'] ?? '',
            'city' => $address['city'] ?? '',
            'state' => $customerProvince['name'],
            'state_code' => $customerProvince['code'],
            'postcode' => $address['postcode'] ?? '',
            'country' => $address['country']['code'] ?? 'IN'
        ],
        'orders' => $orders,
        'paid_orders_count' => $paidOrdersCount,
        'products_purchased' => $productsPurchased,
        'paid_orders' => $paidOrders
    ]);
} catch (CustomerBackendException $error) {
    if ($error->getCode() === 401) {
        echo json_encode(['authenticated' => false]);
        exit;
    }

    http_response_code(503);
    echo json_encode(['error' => $error->getMessage()]);
}
