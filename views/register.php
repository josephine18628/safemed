<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect('../index.php');
}
// What the customer typed last time (if the form came back with an error)
$old = $_SESSION['old_register'] ?? [];
unset($_SESSION['old_register']);
$v = function ($key) use ($old) { return e($old[$key] ?? ''); };

$countries = ['Ghana' => '+233', 'Nigeria' => '+234', 'Togo' => '+228', "Côte d'Ivoire" => '+225', 'Other' => ''];
require_once __DIR__ . '/layout/header.php';
?>
<div class="auth-card wide">
    <h1>Create your account</h1>
    <?php show_messages(); ?>
    <form action="../actions/register_action.php" method="POST" class="js-validate" novalidate>
        <?= csrf_field() ?>
        <div class="form-row-pair">
            <div class="form-group">
                <label for="firstname">First name</label>
                <input type="text" id="firstname" name="firstname" required minlength="2" maxlength="50" value="<?= $v('firstname') ?>">
            </div>
            <div class="form-group">
                <label for="lastname">Last name</label>
                <input type="text" id="lastname" name="lastname" required minlength="2" maxlength="50" value="<?= $v('lastname') ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required maxlength="50" value="<?= $v('email') ?>">
        </div>
        <div class="form-row-pair">
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required data-strong="1" autocomplete="new-password">
                <small class="meta">8+ characters with a letter, a number and a symbol</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password" required data-match="password" autocomplete="new-password">
            </div>
        </div>
        <div class="form-row-pair">
            <div class="form-group">
                <label for="country">Country</label>
                <select id="country" name="country" required>
                    <option value="">Select</option>
                    <?php foreach ($countries as $name => $code): ?>
                        <option value="<?= e($name) ?>" data-code="<?= e($code) ?>" <?= ($old['country'] ?? '') === $name ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="city">City</label>
                <input type="text" id="city" name="city" required maxlength="30" value="<?= $v('city') ?: 'Accra' ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="contact">Phone number</label>
            <div class="phone-row">
                <select name="phone_code" id="phone_code" aria-label="Country code">
                    <?php foreach (array_unique(array_values($countries)) as $code): ?>
                        <option value="<?= e($code) ?>" <?= ($old['phone_code'] ?? '+233') === $code ? 'selected' : '' ?>><?= $code === '' ? 'Other' : e($code) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="tel" id="contact" name="contact" required placeholder="241234567" pattern="[0-9\s\-]{6,15}" value="<?= $v('contact') ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="admin_id">Admin ID <span class="meta">(pharmacy staff only — customers leave this empty)</span></label>
            <input type="password" id="admin_id" name="admin_id" autocomplete="off">
        </div>
        <button type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Log in</a></p>
</div>
<script src="../js/validate.js"></script>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
