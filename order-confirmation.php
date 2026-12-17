<?php
require_once __DIR__ . '/customer_auth.php';
header('Cache-Control: no-store');
$orderId = is_string($_GET['order'] ?? null) ? trim($_GET['order']) : '';
$order = $orderId !== '' ? ($_SESSION['nivis_confirmed_orders'][$orderId] ?? null) : null;
session_write_close();
if (!$order) http_response_code(404);
$orderNumber = ($order['order_number'] ?? '') ?: $orderId;
$cashOnDelivery = ($order['payment_method'] ?? '') === 'cod';
$paymentDue = $cashOnDelivery && ($order['payment_status'] ?? '') === 'pending';
include __DIR__ . '/navbar.php';
?>

<main class="container py-5">
    <section class="mx-auto border bg-white p-4 p-md-5" style="max-width: 600px;" aria-labelledby="orderConfirmationTitle">
        <?php if ($order): ?>
            <h1 id="orderConfirmationTitle" class="h2">Order confirmed</h1>
            <p><?= $cashOnDelivery ? 'Thank you for shopping with Nivis Labs. Your cash on delivery order is confirmed.' : 'Thank you for shopping with Nivis Labs. Your payment has been verified.' ?></p>
            <dl class="border-top border-bottom py-3 my-4">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <dt>Order number</dt><dd class="mb-0 text-break"><?= customer_escape($orderNumber) ?></dd>
                </div>
                <?php if (isset($order['amount_subunits'])): ?>
                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-2">
                        <dt><?= $paymentDue ? 'Amount due on delivery' : 'Order total' ?></dt><dd class="mb-0">₹<?= number_format($order['amount_subunits'] / 100, 2) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
            <div class="d-flex flex-wrap gap-2">
                <?php if (!$cashOnDelivery): ?>
                    <a class="btn btn-dark" href="tracking.php?order_id=<?= rawurlencode($orderNumber) ?>">Track order</a>
                <?php endif; ?>
                <a class="btn btn-outline-dark" href="products.php">Continue shopping</a>
            </div>
        <?php else: ?>
            <h1 id="orderConfirmationTitle" class="h2">Order confirmation unavailable</h1>
            <p>Use your order number to check the order status.</p>
            <a class="btn btn-dark" href="tracking.php">Track an order</a>
        <?php endif; ?>
    </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>
