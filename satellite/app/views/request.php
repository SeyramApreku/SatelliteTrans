<?php
// AI assistance ~10% · Student work ~90%. The student requested negotiations and a closer link between customers and dispatch.
defined('ST_APP') || exit;
$expired = $latest && $latest['expires_on'] < today();
$negotiating = Conversation::negotiating($latest);
$openDate = $request['pickup_date'] >= today();
$canIssue = $isStaff && Transport::canIssue($request,$latest);
$state = $negotiating ? 'Negotiating' : ($expired && $request['status']==='Quoted'?'Expired':$request['status']);
$feedback = null;
$unread = 0;
foreach ($thread as $entry) {
    if ($entry['sender_role']!==$user['role'] && !$entry['read_at']) $unread++;
    if ($latest && $entry['quotation_id']===$latest['id'] && in_array($entry['kind'],['decline','counter'],true)) {
        $feedback = $entry;
    }
}
?>
<a href="<?= linkTo('requests') ?>" class="text-link green back"><?= icon('back',17) ?> Requests & quotes</a>
<div class="heading dispatch-head">
    <div><div class="eyebrow dash"><?= h($request['ref']) ?> · <?= prettyDate($request['created_at']) ?></div>
    <h1><?= $isStaff ? 'Quote request' : ($latest?'Your quotation':'Your request') ?></h1></div>
    <div class="thread-jump">
        <?= badge($state) ?>
        <a class="text-link green load-link" href="#load">Load &amp; route</a>
        <a class="text-link green to-thread" href="#conversation"><?= icon('email',19) ?> <span><?= $unread ? $unread.' new' : ($isStaff?'Message customer':'Message staff') ?></span></a>
    </div>
</div>
<div class="dispatch">
    <div class="job-side">
        <section class="job-load" id="load"><div class="between"><h2>Load &amp; route</h2><?= littleTruck() ?></div>
            <?php $load=$request; require __DIR__ . '/cargo.php' ?>
            <a class="text-link green load-link" href="#offer"><?= $canIssue?'Back to pricing':'Back to quote' ?></a>
        </section>
        <?php require __DIR__ . '/conversation.php' ?>
    </div>
    <div class="offer-side" id="offer">
        <div role="status" class="notice warn change-alert" hidden>There’s an update to this quote. <a class="inline" href="<?= quoteLink($request) ?>#offer">Review the latest version</a> before continuing.</div>
        <?php if ($feedback): ?>
        <aside class="response-note">
            <h3><?= $negotiating?'Revision requested':'Quote declined' ?></h3>
            <?php if ($feedback['proposed_amount']): ?>
            <p><?= $isStaff?'Customer proposal':'Your proposal' ?> <strong><?= money($feedback['proposed_amount']) ?></strong></p>
            <?php endif ?>
            <?php if ($feedback['body']!==''): ?><p class="message-body"><?= h($feedback['body']) ?></p><?php endif ?>
            <?php if ($negotiating): ?>
            <small><?= $isStaff?'Reply in the conversation or issue a new price below.':'Staff will review your request. A new offer will need your approval.' ?></small>
            <?php endif ?>
        </aside>
        <?php endif ?>
        <?php if ($canIssue): ?>
        <section id="pricing">
            <h2><?= $latest ? 'Issue a revised quote' : 'Prepare a quote' ?></h2>
            <p><?= $latest ? 'A new version needs fresh customer approval. The earlier price stays on record.' : 'Check the route, truck access and load before setting the full price.' ?></p>
            <form class="form" method="post">
                <?= csrf() ?><input type="hidden" name="version" value="<?= h($latest['ref']??'') ?>">
                <input type="hidden" name="decision" value="<?= $latest?h($latest['status'].'/'.($latest['counter_id']??0)):'' ?>">
                <label>Service details<textarea name="service" rows="2" minlength="3" maxlength="700" placeholder="What does this price cover?" required><?= old('service',$latest['service']??'') ?></textarea></label>
                <label>Recommended vehicle<input name="vehicle" required list="vehicles" minlength="2" maxlength="100" value="<?= old('vehicle',$latest['vehicle']??$request['preference']) ?>"></label>
                <datalist id="vehicles"><?= options($company['vehicles']) ?></datalist>
                <div class="pair">
                    <label>Road distance (km) <small>Optional</small><input type="number" name="road_km" min="0.01" max="999999.99" step="0.01" placeholder="Checked route" value="<?= old('road_km',$latest['road_km']??'') ?>"></label>
                    <label>Pickup window <small>Optional</small><input name="pickup_window" placeholder="e.g. 08:00–10:00" maxlength="95" value="<?= old('pickup_window',$latest['pickup_window']??'') ?>"></label>
                </div>
                <div class="pair">
                    <div><label>Full price (GHS)<input type="number" name="price" min="0.01" max="99999999.99" step="0.01" required value="<?= old('price') ?>"></label>
                    <?php if (!empty($feedback['proposed_amount'])): ?>
                    <button type="button" hidden class="inline use-price" data-price="<?= number_format($feedback['proposed_amount']/100,2,'.','') ?>">Use proposed amount</button>
                    <?php endif ?></div>
                    <div><?= dateField('expires_on','Expiry date',$request['pickup_date']) ?></div>
                </div>
                <small>Accept and pay by the end of this date, no later than pickup on <?= prettyDate($request['pickup_date']) ?>.</small>
                <label>Customer notes <small>Optional</small><textarea name="notes" maxlength="800" placeholder="Loading arrangements, exclusions or an explanation of the price"><?= old('notes',$latest['notes']??'') ?></textarea></label>
                <button class="btn" name="action" value="issue"><?= $latest?'Issue revised quote':'Issue quotation' ?> <?= icon('arrow') ?></button>
            </form>
        </section>
        <?php elseif (!$latest): ?>
        <section class="waiting-for-quote"><?= littleTruck() ?><h2><?= !$openDate?'Pickup date has passed':'Awaiting review' ?></h2>
            <p><?= !$openDate?'Submit a new request for a future pickup.':'The team will review your route and load. You’ll see their offer here and can negotiate before you book.' ?></p>
            <a class="text-link green" href="#conversation">Ask a question <?= icon('arrow') ?></a>
        </section>
        <?php endif ?>
        <?php foreach ($quotes as $index=>$quote):
            $canRespond = $index===0 && $quote['status']==='Issued' && !$expired;
            $stale = $quote['status']==='Issued' && $quote['expires_on']<today();
            $revision = Conversation::negotiating($quote);
        ?>
        <?php if ($index): ?>
            <details class="past-offer"><summary>Earlier quote · <?= prettyDate($quote['issued_at']) ?> · <?= money($quote['amount']) ?></summary>
        <?php endif ?>
        <section class="price-sheet" id="offer-<?= (int)$quote['id'] ?>">
            <div class="between"><div class="eyebrow"><?= $index?'Previous offer':($quote['status']==='Accepted'?'Agreed amount':($quote['status']==='Declined'?'Previous price':'Quoted price')) ?></div>
            <?= badge($revision?'Revision requested':($stale?'Expired':$quote['status'])) ?></div>
            <h2 class="price"><?= money($quote['amount']) ?></h2>
            <small><?= h($quote['ref']) ?> · Issued <?= prettyDate($quote['issued_at'],true) ?></small>
            <dl class="facts">
                <dt>Vehicle</dt><dd><?= h($quote['vehicle']) ?></dd>
                <dt>Service</dt><dd><?= h($quote['service']) ?></dd>
                <?php if ($quote['road_km']): ?><dt>Road estimate</dt><dd><?= (float)$quote['road_km'] ?> km</dd><?php endif ?>
                <dt>Pickup</dt><dd><?= prettyDate($request['pickup_date']) ?> <?= h($quote['pickup_window']??'') ?></dd>
                <dt>Valid through</dt><dd><?= prettyDate($quote['expires_on']) ?> · Ghana time</dd>
                <?php if ($quote['notes']): ?><dt>Notes</dt><dd><?= h($quote['notes']) ?></dd><?php endif ?>
                <?php if ($quote['responded_at']): ?><dt>Decision recorded</dt><dd><?= prettyDate($quote['responded_at'],true) ?></dd><?php endif ?>
            </dl>
            <?php if ($quote['booking_ref']): ?>
                <a class="btn" href="<?= linkTo('booking',['ref'=>$quote['booking_ref']]) ?>">View booking <?= icon('arrow') ?></a>
            <?php elseif ($stale): ?>
                <p class="notice warn">This offer has expired. <?= $openDate?'A new offer is needed to continue.':'Submit a new request for a future pickup.' ?></p>
                <?php if (!$isStaff): ?><a class="btn secondary" href="<?= linkTo('new',['from'=>$request['ref']]) ?>">Reschedule / clone request <?= icon('arrow') ?></a><?php endif ?>
            <?php elseif ($canRespond && !$isStaff): ?>
                <p>Accepting creates a booking. Full payment via Mobile Money or Card on Paystack confirms it. <a href="<?= linkTo('terms') ?>">Review service terms</a></p>
                <?php if ($config['full_payment_before_confirmation']): ?>
                <div class="actions">
                    <form method="post"><?= csrf() ?>
                        <input type="hidden" name="quote" value="<?= h($quote['ref']) ?>">
                        <button class="btn" name="action" value="accept">Accept quote <?= icon('check') ?></button>
                    </form>
                    <button type="button" class="btn secondary" id="print" hidden><?= icon('doc') ?> Print quote</button>
                </div>
                <?php else: ?><p>New bookings are paused.</p><?php endif ?>
            <?php elseif (!$index && !$isStaff && $quote['status']==='Declined'): ?>
                <a class="text-link green" href="<?= linkTo('new',['from'=>$request['ref']]) ?>">Clone request for a new trip <?= icon('arrow') ?></a>
            <?php endif ?>
            <?php if (!$index && !$isStaff && !$revision && $openDate && !$quote['booking_ref']): ?>
                <?php foreach ($canRespond ? ['negotiate','decline'] : ['negotiate'] as $choice):
                    $bargain = $choice==='negotiate';
                    $retry = ($_POST['action']??'')===$choice;
                ?>
                <details class="decision <?= $bargain?'counter':'turn-down' ?>" name="respond" <?= $retry?'open':'' ?>>
                    <summary><?= $bargain ? ($canRespond?'Negotiate a quote':'Ask for a revised quote') : 'Decline quote' ?></summary>
                    <p><?= $bargain ? 'Suggest a price or describe a change. This closes the current offer and asks staff for a new one. No booking is made.' : 'This closes the offer without a booking. You can still discuss the job with staff.' ?></p>
                    <form method="post" class="form">
                        <?= csrf() ?><input type="hidden" name="quote" value="<?= h($quote['ref']) ?>">
                        <label><?= $bargain?'What should change?':'Reason for declining' ?> <small>Optional</small>
                        <select name="reason"><option value="">Choose a reason</option><?= options(Conversation::REASONS,$retry?($_POST['reason']??''):'') ?></select></label>
                        <?php if ($bargain): ?>
                        <label>Your proposed price (GHS) <small>Optional</small><input type="number" name="proposal" min="0.01" max="99999999.99" step="0.01" value="<?= $retry?old('proposal'):'' ?>" placeholder="e.g. 1200"></label>
                        <?php endif ?>
                        <label><?= $bargain?'What would work for you?':'Tell the team why' ?> <small><?= $bargain?'Required without a price':'Optional' ?></small>
                            <textarea name="details" maxlength="1000" rows="3" placeholder="<?= $bargain?'We can load the truck ourselves. Would that reduce the price?':'What could we improve?' ?>"><?= $retry?old('details'):'' ?></textarea></label>
                        <button class="btn <?= $bargain?'':'secondary' ?>" name="action" value="<?= $choice ?>"><?= $bargain?'Send proposal':'Confirm decline' ?> <?= icon('arrow') ?></button>
                    </form>
                </details>
                <?php endforeach ?>
            <?php endif ?>
        </section>
        <?php if ($index): ?></details><?php endif ?>
        <?php endforeach ?>
    </div>
</div>
