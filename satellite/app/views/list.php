<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<div class="heading">
    <div><div class="eyebrow dash"><?= $isStaff?'Staff workspace':'My account' ?></div><h1><?= h($title) ?></h1></div>
    <?php if (!$isStaff && $page==='requests'): ?><a href="<?= linkTo('new') ?>" class="btn">Request a quote <?= icon('arrow') ?></a><?php endif ?>
</div>
<?php if ($page==='customers'): ?><p class="notice warn">Check the contact details with the customer before activation. Activation allows login with the password set at registration.</p><?php endif ?>
<?php if ($page==='bookings' && $list['filter']==='Dispatch'): ?>
<p class="intro">Paid trips, starting with the earliest pickup date. Test bookings are for practice only. Open a trip to check the route and contact, then record the next milestone. Delivered and cancelled trips leave this list.</p>
<?php endif ?>
<div class="panel table-panel">
<form method="get" class="filters">
    <input type="hidden" name="p" value="<?= h($page) ?>">
    <label>Search<input type="search" name="q" maxlength="100" value="<?= h($list['term']) ?>" placeholder="<?= $page==='customers'?'Name, email, company or phone':'Reference, customer, cargo or location' ?>"></label>
    <label>Status<select name="status"><option value="">All statuses</option><?= options($list['choices'],$list['filter']) ?></select></label>
    <button class="btn small"><?= icon('search',17) ?> Search</button><a class="text-link green" href="<?= linkTo($page) ?>">Reset</a>
</form>
<?php require __DIR__ . '/rows.php'; ?>
<div class="between pagination">
    <p><?= $list['total'] ?> <?= $list['total']===1?'result':'results' ?></p>
    <div class="actions">
        <?php foreach ([-1=>'Previous',1=>'Next'] as $direction=>$label):
            $n = $list['number']+$direction;
            if ($n>0 && ($n-1)*$list['limit']<$list['total']): ?>
            <a class="text-link green" href="<?= linkTo($page,['q'=>$list['term'],'status'=>$list['filter'],'n'=>$n]) ?>"><?= $label ?></a>
        <?php endif; endforeach ?>
    </div>
</div>
</div>
