<?php
// Create a pharmacy admin account (needs the Admin ID).
require_once __DIR__ . '/../../core/core.php';
if (is_admin()) {
    redirect('orders.php');
}
$old = $_SESSION['old_admin_register'] ?? [];
unset($_SESSION['old_admin_register']);
require_once __DIR__ . '/../layout/header.php';
?>
<div class="auth-card">
    <h1>Create Admin Account</h1>
    <p class="meta" style="text-align:center">You need the pharmacy's Admin ID to create an admin account.</p>
    <?php show_messages(); ?>
    <form action="../../actions/admin_register_action.php" method="POST" class="js-validate" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="admin_id">Admin ID</label>
            <input type="password" id="admin_id" name="admin_id" required autocomplete="off">
        </div>
        <div class="form-group">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" required minlength="2" maxlength="100" value="<?= e($old['name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required maxlength="50" value="<?= e($old['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="contact">Phone (with country code)</label>
            <input type="tel" id="contact" name="contact" required maxlength="15" placeholder="+233241234567" value="<?= e($old['contact'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required data-strong="1" autocomplete="new-password">
            <small class="meta">8+ characters with a letter, a number and a symbol</small>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm password</label>
            <input type="password" id="confirm_password" name="confirm_password" required data-match="password" autocomplete="new-password">
        </div>
        <button type="submit">Create Admin Account</button>
    </form>
    <p>Already an admin? <a href="login.php">Admin log in</a></p>
</div>
<script src="../../js/validate.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
