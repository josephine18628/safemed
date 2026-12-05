<?php
require_once __DIR__ . '/../core/core.php';
require_login();
require_once __DIR__ . '/layout/header.php';
?>
<section class="checkout-box receipt">
    <h1>Payment not completed</h1>
    <?php show_messages(); ?>
    <p>No order was marked as paid. If money left your account, contact the pharmacy with the reference shown above.</p>
    <div class="cart-actions">
        <a class="btn" href="account/my_account.php">Go to my orders and try again</a>
    </div>
</section>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
