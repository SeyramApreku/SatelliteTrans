<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<div class="narrow checkout"><a class="text-link green back" href="<?= bookingLink($booking) ?>"><?= icon('back',17) ?> Booking details</a>
<section class="panel receipt">
    <div class="between"><div class="logo"><?= wordmark() ?></div><?= badge('Verified') ?></div>
    <h1>Payment receipt</h1>
    <?php if ($verified['mode']==='test'): ?><div class="notice warn">TEST RECEIPT · No funds collected. For demonstration only.</div><?php endif ?>
    <div class="between total"><strong>Amount paid</strong><h2><?= money($verified['amount']) ?></h2></div>
    <dl class="facts">
        <dt>Customer</dt><dd><?= h($booking['name']) ?><br><?= h($verified['email']) ?></dd>
        <dt>Booking</dt><dd><?= h($booking['ref']) ?></dd>
        <dt>Quotation</dt><dd><?= h($booking['quotation_ref']) ?></dd>
        <dt>Route</dt><dd><?= h($booking['pickup']) ?> → <?= h($booking['destination']) ?></dd>
        <dt>Service</dt><dd><?= h($booking['service']) ?></dd>
        <dt>Reference</dt><dd><?= h($verified['ref']) ?></dd>
        <dt>Paystack ID</dt><dd><?= h($verified['provider_id']) ?></dd>
        <dt>Channel</dt><dd><?= h(ucwords(str_replace('_',' ',$verified['channel']))) ?></dd>
        <dt>Paid</dt><dd><?= prettyDate($verified['paid_at'],true) ?> GMT</dd>
        <dt>Verified</dt><dd><?= prettyDate($verified['verified_at'],true) ?> GMT</dd>
    </dl>
    <button type="button" class="btn" id="print" hidden><?= icon('doc') ?> Print or save as PDF</button>
</section></div>
