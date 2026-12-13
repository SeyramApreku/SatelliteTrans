<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<div class="route">
    <div><small>Pickup</small><strong><?= h($load['pickup']) ?></strong></div>
    <div><small>Destination</small><strong><?= h($load['destination']) ?></strong></div>
</div>
<div class="route-result saved-route">
    <?php if ($estimate = Stops::estimate($load)): ?>
        <strong><?= h($estimate) ?></strong>
        <?php if (Stops::separation($load)===null): ?>
        <small>Approximate town centres from <a class="inline" target="_blank" rel="noopener noreferrer" href="https://www.geonames.org/">GeoNames</a> (<a target="_blank" rel="noopener noreferrer" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>).</small>
        <?php endif ?>
    <?php endif ?>
    <?php if (strlen(Stops::directions($load))<=2048): ?>
        <a class="text-link green" href="<?= h(Stops::directions($load)) ?>" rel="noopener noreferrer" target="_blank">Check driving route in Google Maps <?= icon('up',17) ?></a>
        <small>Opens both stops in Google Maps. Check truck access separately.</small>
    <?php endif ?>
</div>
<?php if (isset($load['pickup_lat'],$load['destination_lat'])): ?>
<div class="saved-map" role="region" aria-label="Saved route map"
    data-pickup="<?= h(Stops::coordinates($load,'pickup')) ?>"
    data-destination="<?= h(Stops::coordinates($load,'destination')) ?>" hidden></div>
<?php endif ?>
<dl class="facts">
    <?php foreach (['pickup'=>'Pickup pin','destination'=>'Delivery pin'] as $key=>$label):
        if ($pin=Stops::coordinates($load,$key)): ?><dt><?= $label ?></dt><dd><?= h($pin) ?></dd><?php endif; endforeach ?>
    <dt>Pickup date</dt><dd><?= prettyDate($load['pickup_date']) ?></dd>
    <dt>Cargo</dt><dd><?= h($load['category']) ?> · <?= h($load['cargo']) ?></dd>
    <dt>Weight</dt><dd><?= h((float)$load['weight'] . ' ' . $load['unit']) ?></dd>
    <?php foreach (['quantity'=>'Quantity','dimensions'=>'Dimensions','preference'=>'Preferred truck','instructions'=>'Handling instructions'] as $key=>$label):
        if ($load[$key] !== '' && $load[$key] !== null): ?><dt><?= $label ?></dt><dd><?= h($load[$key]) ?></dd><?php endif; endforeach ?>
    <dt>Pickup contact</dt><dd><?= h($load['contact_name']) ?> · <?= h($load['contact_phone']) ?></dd>
    <?php if ($isStaff): ?><dt>Customer account</dt><dd><?= h($load['name']) ?> <?= h($load['company']) ?><br><?= h($load['email']) ?><br><?= h($load['phone']) ?></dd><?php endif ?>
</dl>
