<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect('../index.php');
}
require_once __DIR__ . '/layout/header.php';
?>
<div class="auth-card">
    <h1>Log In</h1>
    <?php show_messages(); ?>
    <form action="../actions/login_action.php" method="POST" class="js-validate">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required maxlength="50" autocomplete="email">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit">Log In</button>
    </form>
    <p>New to SafeMed? <a href="register.php">Create an account</a></p>
    <p class="meta">Pharmacy staff: <a href="admin/login.php">Admin log in</a></p>
</div>
<script src="../js/validate.js"></script>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
