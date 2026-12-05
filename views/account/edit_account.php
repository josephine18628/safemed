<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_login();
$c = (new CustomerController())->getCustomerById((int)$_SESSION['customer_id']);
require_once __DIR__ . '/../layout/header.php';
?>
<div class="auth-card">
    <h1>Edit my details</h1>
    <?php show_messages(); ?>
    <form action="../../actions/edit_account_action.php" method="POST" class="js-validate">
        <?= csrf_field() ?>
        <div class="form-group"><label for="name">Full name</label><input type="text" id="name" name="name" required minlength="2" maxlength="100" value="<?= e($c['customer_name']) ?>"></div>
        <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" required maxlength="50" value="<?= e($c['customer_email']) ?>"></div>
        <div class="form-group"><label for="country">Country</label><input type="text" id="country" name="country" required maxlength="30" value="<?= e($c['customer_country']) ?>"></div>
        <div class="form-group"><label for="city">City</label><input type="text" id="city" name="city" required maxlength="30" value="<?= e($c['customer_city']) ?>"></div>
        <div class="form-group"><label for="contact">Phone (with country code)</label><input type="tel" id="contact" name="contact" required maxlength="15" value="<?= e($c['customer_contact']) ?>"></div>
        <button type="submit">Save</button>
    </form>
    <p><a href="my_account.php">&larr; Back</a></p>
</div>
<script src="../../js/validate.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
