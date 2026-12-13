<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<?php
$kind = $list['kind'];
$headers = match ($kind) {
    'customers'=>['Customer','Company','Phone','Access','Action'],
    'payments'=>['Reference','Customer','Amount','Status','Booking'],
    'requests'=>['Request','Route','Pickup date','Status','Quote'],
    'bookings'=>['Booking','Route','Pickup date','Progress','Payment']
};
?>
<?php if (!$list['rows']): ?>
    <div class="empty"><?= icon('box',28) ?><span><?= $list['filter'] || $list['term'] ? 'No matches. Try a different search or status.' : 'No ' . h($kind) . ' yet.' ?></span></div>
<?php else: ?>
<table>
    <thead><tr><?php foreach ($headers as $label): ?><th scope="col"><?= $label ?></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php foreach ($list['rows'] as $item): ?>
        <tr>
        <?php if ($kind==='customers'): ?>
            <td data-label="Customer"><strong><?= h($item['name']) ?></strong><small><?= h($item['email']) ?></small></td>
            <td data-label="Company"><?= h($item['company'] ?: '—') ?></td>
            <td data-label="Phone"><?= h($item['phone']) ?></td>
            <td data-label="Access"><?= badge($item['active']?'Active':'Pending') ?></td>
            <td data-label="Action"><?php if (!$item['active']): ?>
                <form method="post"><?= csrf() ?><input type="hidden" name="customer" value="<?= (int)$item['id'] ?>">
                <button name="action" value="activate" class="btn small">Activate</button></form>
            <?php else: ?>Activated<?php endif ?></td>
        <?php elseif ($kind==='payments'): ?>
            <td data-label="Reference"><strong><?= h($item['ref']) ?></strong><small><?= prettyDate($item['created_at'],true) ?></small></td>
            <td data-label="Customer"><?= h($item['name']) ?><small><?= h($item['email']) ?></small></td>
            <td data-label="Amount"><?= money($item['amount']) ?><small><?= h(strtoupper($item['mode'])) ?></small></td>
            <td data-label="Status"><?= badge($item['status']) ?></td>
            <td data-label="Booking"><a class="inline" href="<?= linkTo('booking',['ref'=>$item['booking_ref']]) ?>"><?= h($item['booking_ref']) ?></a></td>
        <?php else: $book = $kind==='bookings'; ?>
            <td data-label="<?= $headers[0] ?>"><a class="inline" href="<?= $book?bookingLink($item):quoteLink($item) ?>"><?= h($item['ref']) ?></a>
                <small><?= $isStaff ? h($item['name']) : prettyDate($item['created_at']) ?></small>
                <?php if (!$book && $item['unread']): ?>
                    <a class="new-thread" href="<?= quoteLink($item) ?>#conversation"><?= icon('email',15) ?> <?= (int)$item['unread'] ?> new</a>
                <?php endif ?></td>
            <td data-label="Route"><div><?= h($item['pickup']) ?> <span class="green">→</span> <?= h($item['destination']) ?></div></td>
            <td data-label="Pickup"><?= prettyDate($item['pickup_date']) ?>
                <?php if ($book && $item['pickup_window']): ?><small><?= h($item['pickup_window']) ?></small><?php endif ?>
                <?php if ($book && $isStaff): ?><small><?= h($item['vehicle']) ?></small><?php endif ?></td>
            <td data-label="<?= $headers[3] ?>"><?= badge($item['status']) ?>
                <?php if ($book && $isStaff && $item['payment_status']==='Paid' && Transport::next($item)):
                    $actionText = match($item['status']) {
                        'Confirmed'=>'Schedule pickup', 'Scheduled'=>'Record pickup',
                        'Picked up'=>'Start transit', default=>'Record delivery'
                    }; ?>
                    <small><a class="inline" href="<?= bookingLink($item) ?>#update"><?= $actionText ?></a></small>
                <?php endif ?></td>
            <td data-label="<?= $headers[4] ?>"><?php if ($book): ?>
                <?= badge($item['payment_status']) ?>
                <?php if ($item['paid_mode']==='test'): ?><small class="test-mode">Test booking</small><?php endif ?>
                <?php if ($item['payment_status']==='Paid'): ?><small><a class="inline" href="<?= linkTo('receipt',['ref'=>$item['ref']]) ?>">Receipt</a></small><?php endif ?>
            <?php else:
                $nextText = match($item['status']) {
                    'Awaiting review' => $isStaff ? 'Prepare quote' : 'View request',
                    'Quoted' => $isStaff ? 'Review offer' : 'Review & respond',
                    'Negotiating' => $isStaff ? 'Review proposal' : 'View discussion',
                    'Declined' => 'View response',
                    'Accepted' => 'View booking',
                    default => 'View details'
                }; ?>
                <?php if ($item['proposed_amount'] && $item['status']==='Negotiating'): ?>
                    <small>Offered <?= money($item['amount']) ?></small>
                    Proposed <?= money($item['proposed_amount']) ?>
                <?php elseif ($item['amount']): ?><?= money($item['amount']) ?><?php endif ?>
                <small><a href="<?= $item['booking_ref'] ? linkTo('booking',['ref'=>$item['booking_ref']]) : quoteLink($item) ?>" class="inline"><?= $nextText ?></a></small>
            <?php endif ?></td>
        <?php endif ?>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
<?php endif ?>
