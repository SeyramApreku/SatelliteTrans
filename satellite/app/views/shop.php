<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
// The shop front: choose a truck, see the price, book and pay online.
defined('ST_APP') || exit;
require __DIR__ . '/vehicle.php';
?>
<section class="wrap section shop-head">
    <div class="eyebrow dash">Online booking</div>
    <h1>Book a truck. <span class="accent">Pay online.</span></h1>
    <p class="intro">Pick a truck, see the fixed price for your route and pay with Mobile Money or card. No waiting for a quote.</p>
    <?php require __DIR__ . '/products.php' ?>
    <p class="custom-quote">Moving something unusual, or going somewhere not on our list? <a href="<?= linkTo('new') ?>">Request a custom quote</a> and our team will price it.</p>
</section>
<?php require __DIR__ . '/fleet.php' ?>
