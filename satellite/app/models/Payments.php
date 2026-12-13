<?php
// AI assistance ~10% · Student work ~90%. AI assisted with payment verification and refund error-handling edge cases; student authored the code.
defined('ST_APP') || exit;
final class Payments
{
    public function __construct(private Gateway $gateway, private array $config) {}

    public static function attempts(int $bookingId): array
    {
        return db()->all('SELECT * FROM st_payments WHERE booking_id=? ORDER BY id DESC', [$bookingId]);
    }

    private static function checkout(string $url): string
    {
        if (!preg_match('~^https://checkout\.paystack\.com/[A-Za-z0-9_-]+$~D', $url)) {
            throw new InputError('The checkout link could not be verified. Please try again.');
        }
        return $url;
    }

    public function start(string $bookingRef, array $user): string
    {
        guard($user['role'] === 'customer','Only the customer can pay.',403);
        guard($this->config['full_payment_before_confirmation'],'Payments are paused.',409);
        // Reserve one attempt under a row lock, then release it before calling the network.
        [$booking,$attempt] = db()->transaction(function () use ($bookingRef,$user) {
            $booking = Transport::booking($bookingRef, $user, true);
            guard($booking['status'] === 'Awaiting payment' && $booking['expires_on'] >= today()
                && in_array($booking['payment_status'],['Pending','Unpaid'],true),
                'Payment is unavailable for this booking. Check its status and quotation expiry.',409);
            $last = self::attempts($booking['id'])[0] ?? null;
            if ($last && $last['status'] === 'Pending') {
                guard($last['mode'] === $this->config['paystack_mode'], 'Please contact staff to check the earlier payment.',409);
                return [$booking,$last];
            }
            if ($last && $last['status'] === 'Starting') {
                guard(strtotime($last['created_at']) < time() - 90, 'Checkout is starting. Please wait a moment.',409);
                db()->run("UPDATE st_payments SET status='Failed' WHERE id=?", [$last['id']]);
            }
            $attempt = ['ref'=>reference('ST'), 'mode'=>$this->config['paystack_mode']];
            db()->run("INSERT INTO st_payments(ref,booking_id,email,mode,amount,status) VALUES (?,?,?,?,?,'Starting')",
                [$attempt['ref'],$booking['id'],$booking['email'],$attempt['mode'],$booking['amount']]);
            db()->run("UPDATE st_bookings SET payment_status='Pending' WHERE id=?", [$booking['id']]);
            return [$booking,$attempt];
        });
        if (isset($attempt['checkout_url'])) {
            return self::checkout($attempt['checkout_url']);
        }
        $ref = $attempt['ref'];
        try {
            $fields = [
                'amount' => (string)$booking['amount'], 'currency'=>'GHS', 'email'=>$booking['email'],
                'reference'=>$ref, 'channels'=>['card','mobile_money'], 'callback_url'=>url('return'),
                'metadata'=>json_encode(['booking'=>$bookingRef,'customer'=>(string)$user['id'],
                    'cancel_action'=>url('return',['reference'=>$ref,'cancel'=>'1'])],JSON_THROW_ON_ERROR)
            ];
            $data = $this->gateway->initialise($fields);
            if (($data['reference'] ?? '') !== $ref) {
                throw new InputError('We could not verify the checkout reference.');
            }
            $checkout = self::checkout($data['authorization_url'] ?? '');
            $change = db()->run("UPDATE st_payments SET checkout_url=?,status='Pending' WHERE ref=? AND status='Starting'",
                [$checkout,$ref]);
            guard($change->rowCount() === 1, 'Checkout changed. Check your booking.',409);
            return $checkout;
        } catch (Throwable $e) {
            db()->transaction(function () use ($booking,$ref) {
                db()->one('SELECT id FROM st_bookings WHERE id=? FOR UPDATE',[$booking['id']]);
                $changed = db()->run("UPDATE st_payments SET status='Failed' WHERE ref=? AND status='Starting'",[$ref]);
                if ($changed->rowCount()) {
                    db()->run("UPDATE st_bookings SET payment_status='Unpaid' WHERE id=? AND payment_status='Pending'",[$booking['id']]);
                }
            });
            throw $e;
        }
    }

    // Only the signed webhook calls this without a user. Browser returns and rechecks require ownership or staff.
    public function check(string $ref, ?array $user, ?string $expectedBooking = null): array
    {
        $row = db()->one("SELECT b.ref AS booking_ref,b.id AS booking_id,r.user_id,p.mode,p.status
            FROM st_payments p JOIN st_bookings b ON b.id=p.booking_id JOIN st_quotations q ON q.id=b.quotation_id
            JOIN st_quote_requests r ON r.id=q.request_id WHERE p.ref=?",[$ref]);
        guard($row && (!$user || $user['role'] === 'admin' || $row['user_id'] == $user['id']));
        guard($expectedBooking === null || $expectedBooking === $row['booking_ref']);
        if ($row['status'] === 'Verified') {
            return [$row['booking_ref'],'Verified'];
        }
        guard($row['mode'] === $this->config['paystack_mode'],'Contact staff about this earlier transaction.',409);
        $data = $this->gateway->verify($ref);
        $state = db()->transaction(function () use ($row,$ref,$data) {
            $b = db()->one("SELECT b.*,q.amount,q.expires_on,r.user_id FROM st_bookings b
                JOIN st_quotations q ON q.id=b.quotation_id JOIN st_quote_requests r ON r.id=q.request_id
                WHERE b.id=? FOR UPDATE",[$row['booking_id']]);
            $p = db()->one('SELECT * FROM st_payments WHERE ref=? AND booking_id=? FOR UPDATE',[$ref,$b['id']]);
            if ($p['status'] === 'Verified') {
                return 'Verified';
            }
            $latest = db()->one('SELECT MAX(id) AS id FROM st_payments WHERE booking_id=?',[$b['id']])['id'];
            $meta = $data['metadata'] ?? [];
            if (is_string($meta)) {
                $meta = json_decode($meta,true);
            }
            $matches = ($data['reference'] ?? null) === $ref && ($data['currency'] ?? null) === 'GHS'
                && (string)($data['amount'] ?? '') === (string)$p['amount'] && (int)$p['amount'] === (int)$b['amount']
                && ($data['domain'] ?? null) === $p['mode']
                && strtolower($data['customer']['email'] ?? '') === strtolower($p['email'])
                && ($meta['booking'] ?? null) === $b['ref'] && (string)($meta['customer'] ?? '') === (string)$b['user_id'];
            $status = $data['status'] ?? '';
            if (($data['reference'] ?? '') !== $ref) {
                throw new InputError('We could not match that transaction. Please contact the team.');
            }
            if ($status !== 'success' && $status !== 'reversed') {
                if ($p['status'] === 'Review') {
                    return $p['status'];
                }
                $state = match ($status) {
                    'abandoned','cancelled','canceled' => 'Cancelled',
                    'failed' => 'Failed',
                    default => 'Pending'
                };
                if ($p['status'] === 'Starting' && $state === 'Pending') {
                    return 'Starting';
                }
                // An abandoned checkout can receive a late success. It never grants value here.
                if ($state === 'Pending' && $p['status'] !== 'Pending') {
                    return $p['status'];
                }
                db()->run('UPDATE st_payments SET status=? WHERE id=?',[$state,$p['id']]);
                if ($latest == $p['id'] && $state !== 'Pending') {
                    db()->run("UPDATE st_bookings SET payment_status='Unpaid' WHERE id=? AND payment_status='Pending'",[$b['id']]);
                }
                return $state;
            }
            $timestamp = strtotime($data['paid_at'] ?? $data['paidAt'] ?? '');
            $provider = (string)($data['id'] ?? '');
            $eligible = $status === 'success' && $matches && preg_match('/^[0-9]+$/D',$provider) && strlen($provider) <= 32
                && $timestamp && $timestamp <= time()+300 && $timestamp >= strtotime($p['created_at'])-300
                && date('Y-m-d',$timestamp) <= $b['expires_on']
                && $b['status'] === 'Awaiting payment' && $b['payment_status'] !== 'Paid';
            if (!$eligible) {
                db()->run("UPDATE st_payments SET status='Review' WHERE id=?",[$p['id']]);
                db()->run("UPDATE st_bookings SET payment_status='Review' WHERE id=? AND payment_status<>'Paid'",[$b['id']]);
                error_log('Payment needs staff review: ' . $ref);
                return 'Review';
            }
            db()->run("UPDATE st_payments SET status='Verified',provider_id=?,channel=?,paid_at=?,verified_at=UTC_TIMESTAMP(),
                checkout_url=NULL WHERE id=?",[$provider,substr($data['channel'] ?? 'Paystack',0,48),date('Y-m-d H:i:s',$timestamp),$p['id']]);
            db()->run("UPDATE st_bookings SET payment_status='Paid' WHERE id=?",[$b['id']]);
            Transport::record($b['id'],'Confirmed', $p['mode'] === 'test' ? 'Test payment verified. Demo booking only.' : 'Payment verified by Paystack.');
            return 'Verified';
        });
        return [$row['booking_ref'],$state];
    }

    public function refundBooking(array $booking, array $staff): bool
    {
        guard($staff['role'] === 'admin','Staff access required.',403);
        $verified = db()->one("SELECT * FROM st_payments WHERE booking_id=? AND status='Verified' ORDER BY id DESC LIMIT 1",[$booking['id']]);
        if (!$verified) {
            return false;
        }
        guard($verified['mode'] === $this->config['paystack_mode'],'Payment mode does not match current Paystack configuration.',409);
        $this->gateway->refund($verified['ref']);
        db()->transaction(function () use ($verified,$booking) {
            db()->run("UPDATE st_payments SET status='Refunded' WHERE id=? AND status='Verified'",[$verified['id']]);
            db()->run("UPDATE st_bookings SET payment_status='Refunded' WHERE id=? AND payment_status='Paid'",[$booking['id']]);
        });
        return true;
    }
}
