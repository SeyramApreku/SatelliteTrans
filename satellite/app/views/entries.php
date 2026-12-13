<?php
// AI assistance ~10% · Student work ~90%. Shared HTML for the initial conversation and subsequent replies.
defined('ST_APP') || exit;
?>
        <?php foreach ($thread as $entry):
            $mine = $user['role']===$entry['sender_role'];
            $author = $mine ? ($isStaff && $user['id']!==$entry['sender_id'] ? $entry['name'].' · Staff' : 'You')
                : ($isStaff?$entry['name']:'Satellite Trans');
            $summaryText = match ($entry['kind']) {
                'counter' => 'Asked for a revision',
                'decline' => 'Declined the quote',
                'quote' => 'Issued a quote for '.money($entry['quoted_price']),
                'accept' => 'Accepted the quote for '.money($entry['quoted_price']),
                default => ''
            };
        ?>
        <li data-message="<?= (int)$entry['id'] ?>" class="<?= $mine?'outgoing':'incoming' ?> <?= $entry['kind']==='message'?'':'event' ?>">
            <div class="thread-meta"><b><?= h($author) ?></b> <small><?= prettyDate($entry['created_at'],true) ?></small></div>
            <?php if ($summaryText): ?>
            <strong><?= h($summaryText) ?></strong>
            <?php if ($entry['proposed_amount']): ?><strong>Proposed <?= money($entry['proposed_amount']) ?></strong><?php endif ?>
            <small><?= h($entry['quote_ref']) ?></small>
            <?php endif ?>
            <?php if ($entry['body']!==''): ?><p class="message-body"><?= h($entry['body']) ?></p><?php endif ?>
        </li>
        <?php endforeach ?>
