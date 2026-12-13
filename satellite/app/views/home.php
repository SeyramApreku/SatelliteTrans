<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<?php require __DIR__ . '/vehicle.php' ?>
<section class="hero" aria-labelledby="headline">
    <?php require __DIR__ . '/scene.php' ?>
    <div class="wrap hero-content">
        <div class="eyebrow"><span class="flag" aria-hidden="true"></span> Online truck booking in Ghana</div>
        <h1 id="headline">Book a truck.<br><span>Pay online<span class="period">.</span></span></h1>
        <p>See the price, book your truck and pay with Mobile Money or card. Then follow your cargo from pickup to delivery.</p>
        <div class="actions">
            <a class="btn red" href="<?= linkTo($isStaff?'dashboard':'shop') ?>"><?= $isStaff?'Staff dashboard':'Book a truck' ?> <?= icon('arrow',22) ?></a>
            <a class="text-link" href="#estimator">See prices <?= icon('down',19) ?></a>
        </div>
    </div>
    <button hidden class="motion" type="button" aria-label="Pause animation"><?= icon('pause',19) ?><?= icon('play',18) ?></button>
</section>
<section class="wrap home-shop" aria-labelledby="shop-title">
    <div class="section-top"><div><div class="eyebrow dash">Our trucks</div><h2 id="shop-title">Pick a truck, <span class="accent">book in minutes</span></h2></div>
        <a class="text-link green" href="<?= linkTo('shop') ?>">See the full shop <?= icon('arrow') ?></a></div>
    <?php require __DIR__ . '/products.php' ?>
</section>
<?php require __DIR__ . '/fleet.php'; require __DIR__ . '/journey.php'; ?>
