<?php
require_once __DIR__ . '/../../core/core.php';
require_login();
require_once __DIR__ . '/../layout/header.php';
?>
<div class="auth-card">
    <h1>Change password</h1>
    <?php show_messages(); ?>
    <form action="../../actions/change_pass_action.php" method="POST" class="js-validate">
        <?= csrf_field() ?>
        <div class="form-group"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
        <div class="form-group"><label for="new_password">New password</label><input type="password" id="new_password" name="new_password" required data-strong="1" autocomplete="new-password">
            <small class="meta">8+ characters with a letter, a number and a symbol</small></div>
        <div class="form-group"><label for="confirm_password">Confirm new password</label><input type="password" id="confirm_password" name="confirm_password" required data-match="new_password" autocomplete="new-password"></div>
        <button type="submit">Change password</button>
    </form>
    <p><a href="my_account.php">&larr; Back</a></p>
</div>
<script src="../../js/validate.js"></script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
