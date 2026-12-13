<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<?php $demoForm = $config['environment'] === 'school_demo'; $login = $page === 'login'; $profile = $page === 'profile'; ?>
<section class="auth<?= $profile ? ' edit' : '' ?>">
<div class="panel auth-panel">
    <div class="auth-route" aria-hidden="true"><?= littleTruck() ?><span></span><?= icon('pin',24) ?></div>
    <div class="eyebrow dash"><?= $login ? 'Welcome back' : ($profile ? 'Account details' : 'Customer registration') ?></div>
    <h1><?= h($title) ?></h1>
    <?php if (!$profile): ?><p><?= $login ? 'Use your customer or staff account.' : ($config['staff_activation'] ? 'Staff will activate your account before your first login.' : 'After registering, log in to request a quote.') ?></p><?php endif ?>
    <?php if ($demoForm && !$profile): ?>
        <div class="notice warn">Choose a unique address ending in <strong>@example.com</strong> and a throwaway password. Never enter a school or personal password.</div>
    <?php endif ?>
    <form method="post" <?= $demoForm ? 'autocomplete="off"' : '' ?> class="form profile-fields" data-page="<?= h($page) ?>">
        <?= csrf() ?>
        <?php if (!$login): ?>
        <label>Full name<input name="name" autocomplete="<?= $demoForm ? 'off' : 'name' ?>" minlength="2" maxlength="100" required value="<?= old('name',$user['name'] ?? '') ?>"></label>
        <div class="pair">
            <label>Phone number<input name="phone" type="tel" autocomplete="<?= $demoForm ? 'off' : 'tel' ?>" placeholder="024 000 0000" required pattern="\+?[0-9 \(\)\-]{9,25}" maxlength="25" value="<?= old('phone',$user['phone'] ?? '') ?>"></label>
            <label>Company <small>Optional</small><input name="company" autocomplete="<?= $demoForm ? 'off' : 'organization' ?>" maxlength="120" value="<?= old('company',$user['company'] ?? '') ?>"></label>
        </div>
        <?php endif ?>
        <?php if ($profile): ?>
        <label>Email address<input type="email" value="<?= h($user['email']) ?>" readonly></label>
        <?php else: ?>
        <div><label for="account-email">Email address</label><input id="account-email" type="email" name="email" autocapitalize="none" spellcheck="false" autocomplete="<?= $demoForm ? 'off' : 'username' ?>" <?php if ($demoForm): ?>pattern=".+@[eE][xX][aA][mM][pP][lL][eE][.][cC][oO][mM]" title="Use a made-up email ending in @example.com."<?php endif ?> maxlength="190" placeholder="you@example.com" value="<?= old('email') ?>" required></div>
        <div><label for="account-password">Password</label><input id="account-password" type="password" name="password" required maxlength="72" autocomplete="<?= $login && !$demoForm ? 'current-password' : 'new-password' ?>"
            <?php if (!$login): ?>minlength="10" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9\s]).{10,72}" aria-describedby="rule"<?php endif ?>>
        <?php if (!$login): ?><small id="rule">Use 10 or more characters with uppercase, lowercase, a number and a symbol.</small><?php endif ?></div>
        <?php if (!$login): ?><div><label for="account-confirmation">Confirm password</label><input id="account-confirmation" type="password" name="confirmation" required maxlength="72" autocomplete="new-password"></div><?php endif ?>
        <?php endif ?>
        <button class="btn"><?= $login ? 'Log in' : ($profile ? 'Save changes' : 'Create account') ?> <?= icon('arrow') ?></button>
    </form>
    <?php if (!$profile): ?><p><?= $login ? 'New to Satellite Trans?' : 'Already registered?' ?> <a href="<?= linkTo($login ? 'register':'login') ?>"><?= $login ? 'Create an account':'Log in' ?></a></p><?php endif ?>
    <?php if ($login): ?><p class="help">Need help with activation or access? <a href="<?= linkTo('contact') ?>">Contact staff</a></p><?php endif ?>
</div>
</section>
