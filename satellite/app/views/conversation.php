<?php
// AI assistance ~10% · Student work ~90%. Student requested direct, job-specific communication.
defined('ST_APP') || exit;
?>
<section id="conversation" class="conversation" aria-labelledby="thread-title">
    <div class="between">
        <h2 id="thread-title">Conversation</h2>
        <a class="text-link green refresh-chat" href="<?= quoteLink($request) ?>#conversation">Refresh <?= icon('down',15) ?></a>
    </div>
    <p><?= $isStaff?'You and your team can reply to '.h($request['name']).' here.':'Only you and the Satellite Trans team can see this thread.' ?> Times are local to Ghana.</p>
    <ol class="thread-log" tabindex="0" aria-label="Messages in time order" aria-live="polite" aria-relevant="additions"><?php require __DIR__ . '/entries.php' ?></ol>
    <form method="post" class="read-receipt" <?= $unread?'':'hidden' ?>><?= csrf() ?>
        <input type="hidden" name="through" value="<?= (int)($thread ? end($thread)['id'] : 0) ?>">
        <button class="text-link green" name="action" value="read">Mark as read <?= icon('check',15) ?></button>
    </form>
    <small role="status" class="chat-state"></small>
    <a href="<?= quoteLink($request) ?>#offer" class="inline change-link" hidden>View the latest quote status</a>
    <form method="post" class="form send-note">
        <?= csrf() ?>
        <label><?= $isStaff?'Message to customer':'Message to staff' ?>
            <textarea name="message" rows="2" required maxlength="1000" placeholder="<?= $isStaff?'Ask about access, load size or preferred timing…':'Ask a question or add details about this job…' ?>"><?= old('message') ?></textarea>
        </label>
        <small>Messages don’t change a booking or price. Never share payment codes or passwords here.</small>
        <button class="btn small" name="action" value="message">Send message <?= icon('arrow',17) ?></button>
    </form>
</section>
