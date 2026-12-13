<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<div class="wrap narrow section"><div class="panel"><div class="eyebrow dash">Satellite Trans</div><h1><?= h($title) ?></h1><p><?= h($detail) ?></p>
<a href="<?= linkTo($user ? 'dashboard':'home') ?>" class="btn"><?= icon('back') ?> <?= $user?'Return to overview':'Return home' ?></a></div></div>
