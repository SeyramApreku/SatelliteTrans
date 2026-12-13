<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<?php
$status = $booking['status'];
$steps = Transport::STAGES;
$cancelled = $status === 'Cancelled';
if ($cancelled) {
    $steps = array_reverse(array_column($history,'status'));
}
$current = array_search($status,$steps,true);
$next = Transport::next($booking);
$expired = $booking['expires_on'] < today();
?>
<a class="text-link green back" href="<?= linkTo('bookings') ?>"><?= icon('back',17) ?> Bookings</a>
<div class="heading">
    <div><div class="eyebrow dash">Booking · <?= h($booking['ref']) ?></div><h1>Booking details</h1></div>
    <?= badge($status) ?>
</div>
<?php if ($verified && $verified['mode']==='test'): ?><div class="notice warn">Test payment · This demonstration booking does not reserve a real truck.</div><?php endif ?>
<section class="panel progress-card <?= $cancelled?'cancelled':'' ?>">
    <div class="between"><h2>Delivery progress</h2><?= icon('route',26) ?></div>
    <p>Staff update each milestone. This route does not show a live GPS location.</p>
    <ol class="milestones">
    <?php foreach ($steps as $index=>$step): ?>
        <li class="<?= $index<=$current?'reached':'' ?>" <?= $index===$current?'aria-current="step"':'' ?>>
            <?php if ($index===$current): ?><div class="marker <?= $status==='Confirmed'?'depart':'' ?>"><?= littleTruck() ?></div><?php endif ?>
            <span class="<?= $step==='Delivered' && $status==='Delivered'?'arrived':'' ?>"><?= $index<=$current?icon('check',17):$index+1 ?></span>
            <strong><?= h($step) ?></strong>
        </li>
    <?php endforeach ?>
    </ol>
</section>
<div class="columns">
    <div class="stack">
        <section class="panel"><h2>Journey details</h2>
            <?php $load = $booking; require __DIR__ . '/cargo.php' ?>
            <dl class="facts">
                <dt>Agreed vehicle</dt><dd><?= h($booking['vehicle']) ?></dd>
                <dt>Service</dt><dd><?= h($booking['service']) ?></dd>
                <?php if ($booking['pickup_window']): ?><dt>Pickup window</dt><dd><?= h($booking['pickup_window']) ?></dd><?php endif ?>
                <?php if ($booking['road_km']): ?><dt>Road estimate</dt><dd><?= (float)$booking['road_km'] ?> km</dd><?php endif ?>
                <?php if ($booking['notes']): ?><dt>Quote notes</dt><dd><?= h($booking['notes']) ?></dd><?php endif ?>
                <dt>Quotation</dt><dd><a class="inline" href="<?= linkTo('request',['ref'=>$booking['request_ref']]) ?>"><?= h($booking['quotation_ref']) ?></a></dd>
            </dl>
            <a class="text-link green" href="<?= linkTo('request',['ref'=>$booking['request_ref']]) ?>#conversation"><?= icon('email',19) ?> <?= $isStaff?'Message customer':'Message staff about this trip' ?></a>
        </section>
        <section class="panel"><h2>Status history</h2>
            <p>Latest first · Ghana time</p>
            <ol class="history"><?php foreach ($history as $event): ?>
                <li><strong><?= h($event['status']) ?></strong><small><?= prettyDate($event['created_at'],true) ?></small><p><?= h($event['note']) ?></p></li>
            <?php endforeach ?></ol>
        </section>
    </div>
    <div class="stack">
        <section class="panel">
            <div class="between"><h2>Payment</h2><?= badge($booking['payment_status']) ?></div>
            <h3 class="price"><?= money($booking['amount']) ?></h3>
            <?php if ($booking['payment_status']==='Refunded'): ?>
                <p class="notice">This booking was cancelled and a Paystack refund has been initiated for your payment.</p>
            <?php elseif ($verified): ?>
                <a href="<?= linkTo('receipt',['ref'=>$booking['ref']]) ?>" class="btn"><?= icon('doc') ?> View receipt</a>
                <?php if ($cancelled): ?><p class="notice warn">This booking was cancelled. Please contact staff if you need help with the refund.</p><?php endif ?>
            <?php elseif ($booking['payment_status']==='Review'): ?>
                <p class="notice warn">This transaction needs staff review. Please contact the team before paying again.</p>
            <?php elseif (!$cancelled): ?>
                <?php if ($status==='Awaiting approval'): ?>
                    <p class="notice">Order received. Staff are reviewing your cargo and route—you can pay here as soon as they approve it.</p>
                    <?php if (!$isStaff && $booking['payment_status']==='Unpaid'): ?>
                    <form method="post" class="actions"><?= csrf() ?><button class="btn secondary" name="action" value="cancel">Cancel order</button></form>
                    <?php endif ?>
                <?php elseif ($expired): ?><p class="notice warn">Quotation expired. Contact staff for a new offer or clone your request for a new pickup date. If you already paid, check the transaction below.</p>
                <?php if (!$isStaff): ?><a href="<?= linkTo('new',['from'=>$booking['request_ref']]) ?>" class="btn secondary">Clone request for new date <?= icon('arrow') ?></a><?php endif ?>
                <?php else: ?><p>Full payment via Mobile Money or Card is due by <?= prettyDate($booking['expires_on']) ?>, Ghana time.</p><?php endif ?>
                <?php if ($payable): ?>
                <div class="actions">
                    <a href="<?= linkTo('payment',['ref'=>$booking['ref']]) ?>" class="btn"><?= $last && $last['status']==='Pending'?'Resume checkout':'Continue to payment' ?> <?= icon('arrow') ?></a>
                    <?php if ($booking['payment_status']==='Unpaid'): ?>
                    <form method="post"><?= csrf() ?><button class="btn secondary" name="action" value="cancel">Cancel booking</button></form>
                    <?php endif ?>
                </div>
                <?php endif ?>
            <?php endif ?>
            <?php foreach ($attempts as $attempt): ?>
            <div class="attempt">
                <div class="between"><strong><?= h(ucfirst($attempt['mode'])) ?> checkout</strong><?= badge($attempt['status']) ?></div>
                <small><?= h($attempt['ref']) ?> · <?= prettyDate($attempt['created_at'],true) ?></small>
                <?php if ($attempt['status']!=='Verified' && !$verified): ?>
                <form method="post"><?= csrf() ?><input type="hidden" name="transaction" value="<?= h($attempt['ref']) ?>">
                    <button class="text-link green" name="action" value="check">Check payment status <?= icon('arrow',17) ?></button>
                </form>
                <?php endif ?>
            </div>
            <?php endforeach ?>
        </section>
        <?php if ($isStaff && $next): ?>
        <section class="panel" id="update"><h2><?= $status==='Awaiting approval' ? 'Approve or decline order' : 'Update delivery' ?></h2>
            <form class="form" method="post">
                <?= csrf() ?><label>Next milestone<select name="status" required><option value="">Choose a status</option><?= options($next,$_POST['status']??'') ?></select></label>
                <label>Customer-visible note<textarea name="note" rows="3" maxlength="500"><?= old('note') ?></textarea><small>Optional unless cancelling. Cancelling a paid booking automatically initiates a Paystack refund.</small></label>
                <button class="btn" name="action" value="update">Save update</button>
            </form>
        </section>
        <?php endif ?>
    </div>
</div>
