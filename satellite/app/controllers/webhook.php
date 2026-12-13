<?php
// AI assistance ~10% · Student work ~90%. AI assisted with webhook signature and error-handling checks; student authored the code.
defined('ST_APP') || exit;
// Paystack cannot supply a browser session. Authenticate the exact bytes before looking up a payment.
guard($post,'POST required.',405);
$raw = file_get_contents('php://input',false,null,0,1048577);
guard(is_string($raw) && strlen($raw) <= 1048576 && $gateway->signed($raw,$_SERVER),'Invalid signature.',401);
$event = json_decode($raw,true);
guard(is_array($event),'Invalid payload.',400);
if (($event['event'] ?? '') === 'charge.success') {
    $transaction = $event['data']['reference'] ?? '';
    if (is_string($transaction) && db()->one('SELECT id FROM st_payments WHERE ref=? AND mode=?',[$transaction,$config['paystack_mode']])) {
        // Idempotent and safe to retry on transient API failures.
        [, $state] = $payments->check($transaction,null);
        guard(in_array($state,['Verified','Review'],true),'Retry later.',503);
    }
}
http_response_code(200);
exit;
