<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
// Public order tracking: a booking number shows the delivery stage only, with no personal details.
defined('ST_APP') || exit;
$stages = Transport::STAGES;
?>
<section class="wrap section narrow">
    <div class="eyebrow dash">Order tracking</div>
    <h1>Track a delivery</h1>
    <p class="intro">Enter the booking number from your confirmation (it starts with BK-).</p>
    <form method="get" class="track-form">
        <input type="hidden" name="p" value="track">
        <label class="sr" for="code">Booking number</label>
        <input id="code" name="code" maxlength="45" placeholder="BK-XXXXXXXXXXXXXX" value="<?= h($code) ?>" required>
        <button class="btn"><?= icon('search',19) ?> Track</button>
    </form>
    <?php if ($code !== '' && !$found): ?><p class="notice alert">We could not find that booking number. Check it and try again.</p><?php endif ?>
    <?php if ($found): $cancelled = $found['status']==='Cancelled'; $at = array_search($found['status'],$stages,true); ?>
        <section class="panel track-result">
            <div class="between"><h2><?= h($found['pickup']) ?> → <?= h($found['destination']) ?></h2><?= badge($found['status']) ?></div>
            <?php if ($cancelled): ?><p>This booking was cancelled.</p><?php else: ?>
            <ol class="milestones"><?php foreach ($stages as $i=>$st): ?>
                <li class="<?= $i<=$at?'reached':'' ?>" <?= $i===$at?'aria-current="step"':'' ?>><span><?= $i<=$at?icon('check',17):$i+1 ?></span><strong><?= h($st) ?></strong></li>
            <?php endforeach ?></ol>
            <p>Staff update each stage. This is not live GPS tracking.</p><?php endif ?>
        </section>
    <?php endif ?>
</section>
