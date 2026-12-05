<?php
// Pharmacy admin login (needs the Admin ID). No require_admin() here — this is how admins get in.
require_once __DIR__ . '/../../core/core.php';
if (is_admin()) {
    redirect('orders.php');
}
require_once __DIR__ . '/../layout/header.php';
?>
<div class="auth-card">
    <h1>Admin Log In</h1>
    <p class="meta" style="text-align:center">For SafeMed pharmacy staff only.</p>
    <?php show_messages(); ?>
    <form action="../../actions/admin_login_action.php" method="POST" class="js-validate">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="admin_id">Admin ID</label>
            <input type="password" id="admin_id" name="admin_id" required autocomplete="off">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required maxlength="50" autocomplete="email">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit">Log In as Admin</button>
    </form>
    <p>No admin account yet? <a href="register.php">Create one with your Admin ID</a></p>
    <p><a href="../login.php">&larr; Customer log in</a></p>
</div>
<script src="../../js/validate.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
