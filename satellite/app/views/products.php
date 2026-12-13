<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
// Product cards: every truck is shown like an item in a shop, with a price and a Book now button.
defined('ST_APP') || exit;
?>
<div class="products" id="trucks">
<?php foreach ($company['fleet_specs'] as $name=>$spec): ?>
    <article class="product">
        <svg class="product-art" viewBox="0 0 100 76" aria-hidden="true"><use href="#icon-<?= h($spec['icon']) ?>"/></svg>
        <h3><?= h($name) ?></h3>
        <p class="product-for"><?= h($spec['best_for']) ?></p>
        <ul class="product-facts">
            <li><?= icon('box',17) ?> <?= h($spec['capacity']) ?></li>
            <li><?= icon('route',17) ?> <?= h(Pricing::sample($company,$name)) ?></li>
        </ul>
        <div class="product-buy">
            <p class="price-from"><small>From</small> <strong>GHS <?= number_format($spec['base_ghs']) ?></strong></p>
            <?php if ($isStaff): ?>
                <a class="btn small secondary" href="<?= linkTo('dashboard') ?>">Staff dashboard</a>
            <?php else: ?>
                <a class="btn small red" href="<?= linkTo('book',['vehicle'=>$name]) ?>">Book now <?= icon('arrow',17) ?></a>
            <?php endif ?>
        </div>
    </article>
<?php endforeach ?>
</div>
<ul class="trust" aria-label="Why book online">
    <li><?= icon('shield',20) ?> Secure checkout by Paystack</li>
    <li><?= icon('card',20) ?> MTN MoMo · Telecel Cash · AT Money · Visa · Mastercard</li>
    <li><?= icon('check',20) ?> Fixed price shown before you pay</li>
    <li><?= icon('pin',20) ?> Track your delivery with your booking number</li>
</ul>
