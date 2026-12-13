<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
// Checkout page: choose a truck, route and cargo; a live order summary shows the price before payment.
defined('ST_APP') || exit;
$towns = Stops::towns();
$chosen = $_POST['vehicle'] ?? ($_GET['vehicle'] ?? 'Box truck');
$from = $_POST['from'] ?? (isset($towns[$_GET['pickup'] ?? '']) ? $_GET['pickup'] : 'Tema');
$to = $_POST['to'] ?? (isset($towns[$_GET['destination'] ?? '']) ? $_GET['destination'] : 'Accra');
if (!isset($company['fleet_specs'][$chosen])) $chosen = 'Box truck';
$steps = ['Choose truck','Route & cargo','Pay securely'];
?>
<div class="wrap section checkout-page">
<a class="text-link green back" href="<?= linkTo('shop') ?>"><?= icon('back',17) ?> All trucks</a>
<h1>Book and pay online</h1>
<ol class="steps" aria-label="Checkout steps"><?php foreach ($steps as $i=>$s): ?><li<?= $i<2?' class="on"':'' ?>><span><?= $i+1 ?></span><?= h($s) ?></li><?php endforeach ?></ol>
<form method="post" id="book-form" class="book-grid" data-km-url="">
    <?= csrf() ?>
    <div class="stack">
        <section class="panel form">
            <h2>1. Choose your truck</h2>
            <div class="truck-options">
            <?php foreach ($company['fleet_specs'] as $name=>$spec): ?>
                <label class="truck-option">
                    <input type="radio" name="vehicle" value="<?= h($name) ?>" data-base="<?= (int)$spec['base_ghs'] ?>" data-km="<?= (int)$spec['per_km_ghs'] ?>" data-max="<?= (int)$spec['max_tonnes'] ?>" <?= $chosen===$name?'checked':'' ?>>
                    <span class="truck-card"><span class="truck-pic" aria-hidden="true"><?= icon('truck',34) ?></span>
                    <strong><?= h($name) ?></strong><small><?= h($spec['capacity']) ?></small><em>from GHS <?= number_format($spec['base_ghs']) ?></em></span>
                </label>
            <?php endforeach ?>
            </div>
        </section>
        <section class="panel form">
            <h2>2. Route and cargo</h2>
            <div class="pair">
                <label>Pickup town<select name="from" id="b-from" required><?php foreach ($towns as $t=>$pt): ?><option value="<?= h($t) ?>" data-point="<?= h(implode(',',$pt)) ?>" <?= $from===$t?'selected':'' ?>><?= h($t) ?></option><?php endforeach ?></select></label>
                <label>Delivery town<select name="to" id="b-to" required><?php foreach ($towns as $t=>$pt): ?><option value="<?= h($t) ?>" data-point="<?= h(implode(',',$pt)) ?>" <?= $to===$t?'selected':'' ?>><?= h($t) ?></option><?php endforeach ?></select></label>
            </div>
            <label>Cargo category<select name="category" required><option value="">Choose a category</option><?= options($company['categories'],$_POST['category']??'') ?></select></label>
            <label>What are you moving?<textarea name="cargo" rows="3" minlength="3" maxlength="600" required placeholder="What is inside and how is it packed?"><?= old('cargo') ?></textarea></label>
            <div class="pair">
                <label>Weight<input name="weight" id="b-weight" type="number" min="0.001" step="0.001" max="99999" required value="<?= old('weight') ?>"></label>
                <label>Unit<select name="unit" id="b-unit"><?= options(['kg','tonnes'],$_POST['unit']??'tonnes') ?></select></label>
            </div>
            <p class="notice warn" id="b-warn" role="alert" hidden></p>
            <?= dateField('pickup_date','Pickup date') ?>
            <div class="pair">
                <label>Contact name<input name="contact_name" maxlength="100" minlength="2" required value="<?= old('contact_name',$user['name']) ?>"></label>
                <label>Contact phone<input name="contact_phone" type="tel" required pattern="\+?[0-9 \(\)\-]{9,25}" maxlength="25" value="<?= old('contact_phone',$user['phone']) ?>"></label>
            </div>
        </section>
    </div>
    <aside class="panel summary" aria-labelledby="sum-title">
        <h2 id="sum-title">Order summary</h2>
        <dl class="facts">
            <dt>Truck</dt><dd id="s-truck"></dd>
            <dt>Route</dt><dd id="s-route"></dd>
            <dt>Distance</dt><dd id="s-km"></dd>
        </dl>
        <div class="between total"><strong>Total</strong><h2 id="s-price" aria-live="polite">GHS 0</h2></div>
        <button class="btn red block" id="b-submit">Continue to secure payment <?= icon('arrow',20) ?></button>
        <p class="pay-channels"><strong>Pay with:</strong> MTN MoMo · Telecel Cash · AT Money · Visa · Mastercard</p>
        <p class="summary-note">Fixed price, confirmed again at checkout. Weight limit and distance are checked on our server.</p>
        <p class="summary-note">Need something different? <a href="<?= linkTo('new') ?>">Request a custom quote</a>.</p>
    </aside>
</form>
</div>
<script src="assets/book.js?v=1" defer></script>
