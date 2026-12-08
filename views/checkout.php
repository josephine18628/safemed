<?php
// views/checkout.php — order summary + prescription upload + symptoms.
// Submitting places the order. OTC/vitamin orders are approved at once; a prescription photo
// is checked automatically (actions/place_order_action.php). Payment comes AFTER approval.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_login();

$customer_id = (int)$_SESSION['customer_id'];
$controller = new CartController();
$items = $controller->getCartItems($customer_id);
if (empty($items)) {
    $_SESSION['error'] = 'Your cart is empty. Add a medicine before checking out.';
    redirect('cart.php');
}
// Same safety check as the server will do — catch problems early
$problems = $controller->cartProblems($customer_id);
if (!empty($problems)) {
    $_SESSION['error'] = implode(' ', $problems);
    redirect('cart.php');
}
$total = $controller->cartTotal($customer_id);
$needsPrescription = $controller->cartHasPrescription($customer_id);
$hasOtc = false;
foreach ($items as $item) {
    if ($item['product_type'] === 'otc') {
        $hasOtc = true;
    }
}
$old = $_SESSION['old_checkout'] ?? [];

require_once __DIR__ . '/layout/header.php';
?>

<h1>Checkout</h1>
<p><a href="cart.php">&larr; Back to cart</a></p>
<?php show_messages(); ?>

<ol class="progress">
    <li class="current">1. Place order</li>
    <li>2. <?= $needsPrescription ? 'Prescription checked automatically' : 'Approved instantly' ?></li>
    <li>3. Choose delivery / pickup &amp; pay</li>
</ol>

<section class="checkout-box">
    <h2>Your order</h2>
    <table>
        <thead><tr><th>Medicine</th><th>Type</th><th>Quantity</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['product_title']) ?></td>
                    <td><span class="type-badge type-<?= e($item['product_type']) ?>"><?= e(type_label($item['product_type'])) ?></span></td>
                    <td><?= (int)$item['qty'] ?></td>
                    <td><?= money($item['product_price']) ?></td>
                    <td><?= money((int)$item['qty'] * (float)$item['product_price']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="4" class="cart-total-label">Medicines total</td><td class="cart-total"><?= money($total) ?></td></tr>
        </tfoot>
    </table>
    <p class="meta">Delivery (<?= money(DELIVERY_FEE) ?>) or free pharmacy pickup is chosen after approval.</p>
</section>

<form class="checkout-box admin-form" action="../actions/place_order_action.php" method="POST" enctype="multipart/form-data" id="checkout-form">
    <?= csrf_field() ?>

    <?php if ($needsPrescription): ?>
        <h2>Prescription <span class="required">required</span></h2>
        <p>Your order includes a prescription-only medicine. Upload a clear photo of the prescription
           <strong>signed by a qualified healthcare professional</strong>. SafeMed checks it automatically in a few seconds:
           an unsigned prescription, or one that does not list your medicine, is not accepted.</p>
        <div class="form-row-pair">
            <div class="form-group">
                <label for="doctor_name">Name of the prescribing doctor</label>
                <input type="text" id="doctor_name" name="doctor_name" required minlength="3" maxlength="100">
            </div>
            <div class="form-group">
                <label for="facility">Hospital / clinic (optional)</label>
                <input type="text" id="facility" name="facility" maxlength="150">
            </div>
        </div>
        <div class="form-group">
            <label for="prescription_image">Photo of the signed prescription (JPG, PNG or WEBP, max 4 MB)</label>
            <input type="file" id="prescription_image" name="prescription_image" accept="image/jpeg,image/png,image/webp,image/gif" required>
            <img id="prescription-preview" class="preview" alt="" hidden>
        </div>
    <?php endif; ?>

    <h2>Health information <?= $needsPrescription ? '<span class="meta">(required)</span>' : ($hasOtc ? '<span class="meta">(recommended)</span>' : '<span class="meta">(optional)</span>') ?></h2>
    <div class="form-group">
        <label for="symptoms">Describe your symptoms, who the medicine is for (age), allergies and other medicines you take<?= $needsPrescription ? ' (we check your prescription against this)' : '' ?></label>
        <textarea id="symptoms" name="symptoms" rows="4" maxlength="1000" <?= $needsPrescription ? 'required minlength="10"' : '' ?> placeholder="e.g. Headache and mild fever for 2 days, adult, no allergies."><?= e($old['symptoms'] ?? '') ?></textarea>
    </div>

    <label class="checkbox-line">
        <input type="checkbox" name="confirm_truth" value="1" required>
        I confirm the information I gave is true, and I understand the pharmacy may reject an order if it raises concerns about misuse, abuse or illegal use of a medicine.
    </label>

    <button type="submit" id="place-order-btn"><?= $needsPrescription ? 'Place order and check prescription' : 'Place order' ?></button>
</form>

<script src="../js/checkout.js"></script>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
