<?php
// AI assistance ~10% · Student work ~90%. The student proposed two-way pricing and reasons for declining.
defined('ST_APP') || exit;

final class Conversation
{
    public const REASONS = ['Price', 'Pickup timing', 'Vehicle', 'Service details', 'Plans changed', 'Other'];

    // Only called with the verified owner or a staff user and an already locked request.
    public static function add(int $request, ?int $quote, array $author, string $kind, string $text = '', ?int $amount = null): void
    {
        db()->run('INSERT INTO st_request_messages
            (request_id,quotation_id,sender_id,sender_role,kind,body,proposed_amount) VALUES (?,?,?,?,?,?,?)',
            [$request,$quote,$author['id'],$author['role'],$kind,$text,$amount]);
    }

    public static function thread(int $request, int $after = 0): array
    {
        return db()->all("SELECT m.*, q.ref AS quote_ref, q.amount AS quoted_price, u.name
            FROM st_request_messages m JOIN st_users u ON u.id=m.sender_id
            LEFT JOIN st_quotations q ON q.id=m.quotation_id AND q.request_id=m.request_id
            WHERE m.request_id=? AND m.id>? ORDER BY m.id", [$request,$after]);
    }

    public static function acknowledge(string $ref, array $user): void
    {
        Input::fields('through');
        $request = Transport::request($ref,$user);
        $through = $_POST['through'] ?? '';
        guard((bool)preg_match('/^[1-9][0-9]{0,9}$/D',$through), 'Invalid message number.',400);
        // A read receipt covers only messages displayed when this page was generated.
        db()->run("UPDATE st_request_messages SET read_at=UTC_TIMESTAMP()
            WHERE request_id=? AND sender_role<>? AND read_at IS NULL AND id<=?",
            [$request['id'],$user['role'],$through]);
    }

    public static function send(string $ref, array $user): void
    {
        Input::fields('message');
        $text = Input::text('message','Message',1000,1);
        db()->transaction(function () use ($ref,$user,$text) {
            $request = Transport::request($ref,$user,true);
            $latest = Transport::quotes($request['id'])[0] ?? null;
            self::add($request['id'],$latest['id']??null,$user,'message',$text);
        });
    }

    public static function explain(bool $negotiating): array
    {
        $reason = Input::choice('reason', ['',...self::REASONS]);
        $details = Input::text('details','Your explanation',1000,0);
        $amount = $negotiating && trim($_POST['proposal']??'') !== '' ? Input::price('proposal') : null;
        if ($negotiating && $details === '' && !$amount) {
            throw new InputError('Suggest a price or tell us what you would like us to change.');
        }
        $note = $reason . ($reason !== '' && $details !== '' ? ' · ' : '') . $details;
        return [$note,$amount];
    }

    public static function negotiating(?array $quote): bool
    {
        return $quote && $quote['status'] === 'Declined' && !empty($quote['counter_id']);
    }

    // A revision can be requested straight away or after declining, on the same job.
    // Close the old price atomically. Only a fresh staff quote can be accepted.
    public static function negotiate(string $ref, array $customer): void
    {
        guard($customer['role']==='customer','Customer access required.',403);
        Input::fields('quote reason details proposal');
        [$body,$amount] = self::explain(true);
        db()->transaction(function () use ($ref,$customer,$body,$amount) {
            $request = Transport::request($ref,$customer,true);
            $quote = Transport::quotes($request['id'],true)[0] ?? null;
            guard($quote && $quote['ref'] === ($_POST['quote']??'')
                && in_array($quote['status'],['Issued','Declined'],true)
                && !self::negotiating($quote) && $request['pickup_date'] >= today(),
                'The quote changed or this request is closed. Reopen the request to see the latest offer.',409);
            if ($quote['status']==='Issued') {
                db()->run("UPDATE st_quotations SET status='Declined',responded_at=UTC_TIMESTAMP() WHERE id=?",[$quote['id']]);
                db()->run("UPDATE st_quote_requests SET status='Declined' WHERE id=?",[$request['id']]);
            }
            self::add($request['id'],$quote['id'],$customer,'counter',$body,$amount);
        });
    }
}
