<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;

// An older profile may have an email address saved in its name field.
$fullName = trim(preg_replace('/\s+/u', ' ', $user['name'] ?? '') ?? '');
$needsName = $fullName === '' || str_contains($fullName, '@') || str_contains($fullName, '＠');
$greeting = $needsName ? 'Welcome back!' : 'Welcome, ' . $fullName . '!';

$tiles = $isStaff ? [
    ['All requests','requests','',$summary['requests'],'doc'],
    ['Awaiting review','requests','Awaiting review',$summary['waiting'],'time'],
    ['All bookings','bookings','',$summary['bookings'],'truck'],
    ['Pending activation','customers','Awaiting activation',$summary['activations'],'user'],
] : [
    ['Quotes to review','requests','Quoted',$summary['quotes'],'doc'],
    ['Awaiting payment','bookings','Awaiting payment',$summary['due'],'card'],
    ['Active bookings','bookings','Active',$summary['active'],'truck'],
    ['Delivered','bookings','Delivered',$summary['completed'],'check']
];
?>
<div class="heading">
    <div>
        <div class="eyebrow dash"><?= $isStaff ? 'Staff workspace' : 'My account' ?></div>
        <?php if ($isStaff): ?>
            <h1>Operations overview</h1>
            <p><?= h($greeting) ?></p>
        <?php else: ?>
            <h1><?= h($greeting) ?></h1>
        <?php endif ?>
        <?php if ($needsName): ?>
            <a class="text-link green" href="<?= linkTo('profile') ?>">Update your name <?= icon('arrow',17) ?></a>
        <?php endif ?>
    </div>
    <?php if (!$isStaff): ?><a href="<?= linkTo('new') ?>" class="btn">Request a quote <?= icon('arrow') ?></a><?php endif ?>
</div>
<section class="queue-line" aria-label="Conversations and priorities">
    <?= littleTruck() ?>
    <div><h2><?= $isStaff?'Dispatch priorities':'Your next steps' ?></h2>
    <div class="queue-links">
        <a href="<?= linkTo('requests',['status'=>'Unread']) ?>"><?= icon('email',18) ?> <?= $summary['unread'] ?> unread <?= $summary['unread']===1?'conversation':'conversations' ?></a>
        <a href="<?= linkTo('requests',['status'=>'Negotiating']) ?>"><?= $summary['negotiating'] ?> in negotiation</a>
        <?php if ($isStaff): ?>
        <a href="<?= linkTo('bookings',['status'=>'Confirmed']) ?>"><?= $summary['to_plan'] ?> to schedule</a>
        <a href="<?= linkTo('bookings',['status'=>'Dispatch']) ?>">Dispatch list (<?= $summary['dispatch'] ?>)</a>
        <?php else: ?>
        <a href="<?= linkTo('requests',['status'=>'Awaiting review']) ?>"><?= $summary['waiting'] ?> awaiting review</a>
        <?php endif ?>
    </div></div>
</section>
<div class="tiles">
    <?php foreach ($tiles as [$label,$where,$status,$value,$symbol]): ?>
        <a class="panel tile" href="<?= linkTo($where,['status'=>$status]) ?>">
            <span class="row"><?= icon($symbol) ?> <?= h($label) ?></span><strong><?= $value ?></strong><?= icon('up',18) ?>
        </a>
    <?php endforeach ?>
</div>
<?php if ($isStaff): ?>
<div class="callout totals">
    <div><h3>Verified payments</h3><p>Gross amounts across all bookings</p></div>
    <div>Live<strong><?= money($summary['live']) ?></strong></div><div>Test only<strong><?= money($summary['test']) ?></strong></div>
    <a class="text-link green" href="<?= linkTo('payments') ?>">View records <?= icon('arrow') ?></a>
</div>
<?php endif ?>
<?php foreach ([$requests,$bookings] as $list): ?>
<section class="panel table-panel">
    <div class="between"><h2><?= $list['kind']==='requests'?'Recent requests & quotes':'Recent bookings' ?></h2>
    <a class="text-link green" href="<?= linkTo($list['kind']) ?>">View all <?= icon('arrow',17) ?></a></div>
    <?php require __DIR__ . '/rows.php'; ?>
</section>
<?php endforeach ?>
