<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<div class="narrow checkout"><a class="text-link green back" href="<?= bookingLink($booking) ?>"><?= icon('back',17) ?> Booking details</a>
<section class="panel">
    <div class="eyebrow dash"><?= h($booking['ref']) ?></div>
    <div class="between"><h1>Confirm and pay</h1><?= icon('shield',34) ?></div>
    <?php if ($config['paystack_mode']==='test'): ?><div class="notice warn">Paystack test mode · No real money will be collected.</div><?php endif ?>
    <div class="route"><div><small>Pickup</small><strong><?= h($booking['pickup']) ?></strong></div><div><small>Destination</small><strong><?= h($booking['destination']) ?></strong></div></div>
    <dl class="facts"><dt>Pickup date</dt><dd><?= prettyDate($booking['pickup_date']) ?></dd>
        <dt>Truck</dt><dd><?= h($booking['vehicle']) ?></dd>
        <dt>Quotation</dt><dd><?= h($booking['quotation_ref']) ?></dd>
        <dt>Payment due by</dt><dd><?= prettyDate($booking['expires_on']) ?>, Ghana time</dd>
    </dl>
    <div class="between total"><strong>Total due</strong><h2><?= money($booking['amount']) ?></h2></div>
    <p class="pay-channels"><strong>Accepted on Paystack:</strong> MTN MoMo · Telecel Cash · AT Money · Visa &amp; Mastercard</p>
    <?php if ($ready): ?>
        <p>Select Mobile Money or Card on Paystack. You will return here automatically for confirmation and your receipt.</p>
        <div class="actions">
            <form method="post" class="form checkout-form"><?= csrf() ?><button class="btn"><?= $last && $last['status']==='Pending'?'Resume Paystack checkout':'Pay with Paystack' ?> <?= icon('up') ?></button></form>
            <button type="button" class="btn secondary" id="print" hidden><?= icon('doc') ?> Print pro-forma</button>
        </div>
    <?php else: ?><p class="notice warn">Online payment is currently unavailable. Your booking is saved. <a href="<?= linkTo('contact') ?>">Contact the team</a> for help.</p><?php endif ?>
</section></div>
