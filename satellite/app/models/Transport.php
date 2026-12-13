<?php
// AI assistance ~10% · Student work ~90%. AI assisted with targeted debugging and edge-case validation; student authored the code.
defined('ST_APP') || exit;
final class Transport
{
    public const STAGES = ['Awaiting approval','Awaiting payment','Confirmed','Scheduled','Picked up','In transit','Delivered'];

    public static function submit(int $userId, array $values, array $pins=[]): string
    {
        $ref = reference('RQ');
        return db()->transaction(function () use ($userId,$values,$pins,$ref) {
            $id = db()->insert('INSERT INTO st_quote_requests
            (ref,user_id,pickup,destination,cargo,category,weight,unit,quantity,dimensions,pickup_date,
            contact_name,contact_phone,preference,instructions) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$ref,$userId,...$values]);
            Stops::save($id,$pins);
            return $ref;
        });
    }


    // Instant checkout: the system prices the trip, so the request, quotation and booking are created
    // together and the customer goes straight to payment. Staff still handle dispatch afterwards.
    public static function instant(int $userId, array $v, array $company, array $customer): string
    {
        [$amount,$km] = Pricing::quote($company,$v['vehicle'],$v['from'],$v['to']);
        $expires = min($v['pickup_date'], date('Y-m-d', strtotime('+' . (int)$company['instant_pay_days'] . ' days')));
        return db()->transaction(function () use ($userId,$v,$amount,$km,$expires,$customer) {
            $req = reference('RQ');
            $id = db()->insert("INSERT INTO st_quote_requests
                (ref,user_id,pickup,destination,cargo,category,weight,unit,pickup_date,contact_name,contact_phone,preference,status,order_type)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'Awaiting review','instant')",
                [$req,$userId,$v['from'],$v['to'],$v['cargo'],$v['category'],$v['weight'],$v['unit'],$v['pickup_date'],
                 $v['contact_name'],$v['contact_phone'],$v['vehicle']]);
            $q = db()->insert("INSERT INTO st_quotations (ref,request_id,staff_id,service,vehicle,amount,notes,expires_on,status,responded_at)
                VALUES (?,?,NULL,?,?,?,?,?,'Accepted',UTC_TIMESTAMP())",
                [reference('QT'),$id,'Fixed-price instant booking: ' . $v['from'] . ' to ' . $v['to'],$v['vehicle'],$amount,
                 'Priced automatically from the published rate card.',$expires]);
            db()->run('INSERT INTO st_quote_plans (quotation_id,road_km,pickup_window) VALUES (?,?,?)',[$q,$km,'']);
            Conversation::add($id,$q,$customer,'accept');
            $booking = reference('BK');
            $b = db()->insert("INSERT INTO st_bookings(ref,quotation_id,status) VALUES (?,?,'Awaiting approval')",[$booking,$q]);
            self::record($b,'Awaiting approval','Order placed. Staff will review and approve before payment.');
            return $booking;
        });
    }

    // A customer's account ID comes only from the session. The same ref can safely be used by staff.
    public static function request(string $ref, array $user, bool $lock = false): array
    {
        $sql = 'SELECT r.*,u.name,u.email,u.company,u.phone,p.pickup_lat,p.pickup_lng,p.destination_lat,p.destination_lng
            FROM st_quote_requests r JOIN st_users u ON u.id=r.user_id
            LEFT JOIN st_route_pins p ON p.request_id=r.id WHERE r.ref=?';
        $args = [$ref];
        if ($user['role'] !== 'admin') {
            $sql .= ' AND r.user_id=?';
            $args[] = $user['id'];
        }
        $row = db()->one($sql . ($lock ? ' FOR UPDATE' : ''), $args);
        guard((bool)$row);
        return $row;
    }

    public static function quotes(int $requestId, bool $lock = false): array
    {
        return db()->all('SELECT q.*,b.ref AS booking_ref,b.status AS delivery,b.payment_status,plan.road_km,plan.pickup_window,
            (SELECT MAX(m.id) FROM st_request_messages m WHERE m.quotation_id=q.id AND m.kind=\'counter\') AS counter_id
            FROM st_quotations q LEFT JOIN st_bookings b ON b.quotation_id=q.id
            LEFT JOIN st_quote_plans plan ON plan.quotation_id=q.id
            WHERE q.request_id=? ORDER BY q.id DESC' . ($lock ? ' FOR UPDATE' : ''), [$requestId]);
    }

    public static function canIssue(array $request, ?array $latest): bool
    {
        if ($request['pickup_date'] < today()) {
            return false;
        }
        if ($request['status'] !== 'Accepted') {
            return true;
        }
        return $latest && $latest['delivery'] === 'Awaiting payment' &&
            $latest['payment_status'] === 'Unpaid' && $latest['expires_on'] < today();
    }

    public static function issue(string $ref, array $staff): void
    {
        guard($staff['role'] === 'admin', 'Staff access required.', 403);
        Input::fields('service vehicle price notes expires_on version road_km pickup_window decision');
        $service = Input::text('service','Service details',700,3);
        $vehicle = Input::text('vehicle','Vehicle',100,2);
        $amount = Input::price();
        $notes = Input::text('notes','Quotation notes',800,0);
        $expires = Input::date('expires_on');
        $km = trim($_POST['road_km'] ?? '');
        if ($km!=='' && (!preg_match('/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D',$km) || (float)$km<=0)) {
            throw new InputError('Use a positive road distance in kilometres with up to two decimal places.');
        }
        $window = Input::text('pickup_window','Pickup window',95,0);

        db()->transaction(function () use ($ref,$staff,$service,$vehicle,$amount,$notes,$expires,$window,$km) {
            $request = self::request($ref,$staff,true);
            $latest = self::quotes($request['id'],true)[0] ?? null;
            guard(self::canIssue($request,$latest), 'This request cannot be revised. Check the booking or request a new pickup date.', 409);
            guard(($_POST['version'] ?? '') === ($latest['ref'] ?? '')
                && ($_POST['decision'] ?? '') === ($latest ? $latest['status'].'/'.($latest['counter_id']??0) : ''), 'A new version is available. Reopen the request.', 409);
            if ($expires > $request['pickup_date']) {
                throw new InputError('The quote must expire on or before the pickup date.');
            }
            if ($latest && $latest['status'] === 'Issued') {
                db()->run("UPDATE st_quotations SET status='Superseded' WHERE id=?", [$latest['id']]);
            }
            if ($latest && $latest['status'] === 'Accepted') {
                // Only an expired, unpaid booking can be closed to issue a fresh offer.
                $old = self::booking($latest['booking_ref'], $staff, true);
                self::record($old['id'], 'Cancelled', 'Expired before payment. A new quotation is available.', $staff['id']);
            }
            $quoteId = db()->insert('INSERT INTO st_quotations (ref,request_id,staff_id,service,vehicle,amount,notes,expires_on)
                VALUES (?,?,?,?,?,?,?,?)', [reference('QT'),$request['id'],$staff['id'],$service,$vehicle,$amount,$notes,$expires]);
            if ($km!=='' || $window!=='') {
                db()->run("INSERT INTO st_quote_plans (quotation_id,road_km,pickup_window) VALUES (?,?,?)",
                    [$quoteId,$km!==''?$km:null,$window]);
            }
            Conversation::add($request['id'],$quoteId,$staff,'quote');
            db()->run("UPDATE st_quote_requests SET status='Quoted' WHERE id=?", [$request['id']]);
        });
    }

    public static function respond(string $ref, array $customer, bool $accept): ?string
    {
        guard($customer['role'] === 'customer', 'Customer access required.', 403);
        Input::fields($accept ? 'quote' : 'quote reason details');
        return db()->transaction(function () use ($ref,$customer,$accept) {
            $request = self::request($ref,$customer,true);
            $quote = self::quotes($request['id'],true)[0] ?? null;
            guard($quote && $quote['ref'] === ($_POST['quote'] ?? '') && $quote['status'] === 'Issued'
                && $request['status'] === 'Quoted', 'That quotation is no longer available. Check the latest version.', 409);
            guard($quote['expires_on'] >= today(), 'That quotation has expired. Ask staff for a new one.', 409);
            $state = $accept ? 'Accepted' : 'Declined';
            db()->run('UPDATE st_quotations SET status=?,responded_at=UTC_TIMESTAMP() WHERE id=?', [$state,$quote['id']]);
            db()->run('UPDATE st_quote_requests SET status=? WHERE id=?', [$state,$request['id']]);
            if (!$accept) {
                [$why] = Conversation::explain(false);
                Conversation::add($request['id'],$quote['id'],$customer,'decline',$why);
                return null;
            }
            Conversation::add($request['id'],$quote['id'],$customer,'accept');
            $booking = reference('BK');
            $id = db()->insert("INSERT INTO st_bookings(ref,quotation_id,status) VALUES (?,?,'Awaiting payment')", [$booking,$quote['id']]);
            self::record($id,'Awaiting payment','Quotation accepted. Payment is due before confirmation.');
            return $booking;
        });
    }

    public static function booking(string $ref, array $user, bool $lock = false): array
    {
        $sql = "SELECT r.*,r.ref AS request_ref,r.status AS request_status,q.ref AS quotation_ref,q.vehicle,
            p.pickup_lat,p.pickup_lng,p.destination_lat,p.destination_lng,plan.road_km,plan.pickup_window,
            q.service,q.amount,q.expires_on,q.notes,u.email,u.name,u.company,u.phone,b.id,b.ref,b.status,
            b.quotation_id,b.payment_status,b.created_at FROM st_bookings b
            JOIN st_quotations q ON b.quotation_id=q.id AND q.status='Accepted'
            JOIN st_quote_requests r ON r.id=q.request_id JOIN st_users u ON u.id=r.user_id
            LEFT JOIN st_route_pins p ON p.request_id=r.id
            LEFT JOIN st_quote_plans plan ON plan.quotation_id=q.id WHERE b.ref=?";
        $args = [$ref];
        if ($user['role'] !== 'admin') {
            $sql .= ' AND r.user_id=?';
            $args[] = $user['id'];
        }
        $row = db()->one($sql . ($lock ? ' FOR UPDATE' : ''), $args);
        guard((bool)$row);
        return $row;
    }

    public static function history(int $id): array
    {
        return db()->all('SELECT * FROM st_booking_status_history WHERE booking_id=? ORDER BY id DESC', [$id]);
    }

    public static function record(int $bookingId, string $status, string $note, ?int $staff = null): void
    {
        db()->run('UPDATE st_bookings SET status=? WHERE id=?', [$status,$bookingId]);
        db()->run('INSERT INTO st_booking_status_history(booking_id,status,note,staff_id) VALUES (?,?,?,?)',
            [$bookingId,$status,$note,$staff]);
    }

    public static function next(array $booking): array
    {
        if ($booking['payment_status'] === 'Review' || $booking['payment_status'] === 'Pending') {
            return [];
        }
        if ($booking['status'] === 'Awaiting approval') {
            return ['Awaiting payment','Cancelled'];
        }
        if ($booking['status'] === 'Awaiting payment') {
            return ['Cancelled'];
        }
        if ($booking['payment_status'] !== 'Paid') {
            return [];
        }
        return match ($booking['status']) {
            'Confirmed' => ['Scheduled','Cancelled'],
            'Scheduled' => ['Picked up','Cancelled'],
            'Picked up' => ['In transit'],
            'In transit' => ['Delivered'],
            default => []
        };
    }

    public static function change(string $ref, array $staff, ?Payments $payments = null): void
    {
        guard($staff['role'] === 'admin','Staff access required.',403);
        Input::fields('status note');
        $booking = self::booking($ref,$staff);
        $status = Input::choice('status', self::next($booking));
        $note = Input::text('note','Customer note',500,$status === 'Cancelled' ? 3 : 0);
        $refunded = false;
        if ($status === 'Cancelled' && $booking['payment_status'] === 'Paid' && $payments !== null) {
            $refunded = $payments->refundBooking($booking, $staff);
        }
        db()->transaction(function () use ($ref,$staff,$status,$note,$refunded) {
            $locked = self::booking($ref,$staff,true);
            guard(in_array($status, self::next($locked), true) || ($refunded && $status === 'Cancelled'), 'This booking changed. Reload and try again.', 409);
            if ($status === 'Awaiting payment') {
                db()->run("UPDATE st_quote_requests r JOIN st_quotations q ON q.request_id=r.id SET r.status='Accepted' WHERE q.id=?", [$locked['quotation_id']]);
                if ($note === '') {
                    $note = 'Order approved by staff. Ready for payment.';
                }
            }
            if ($refunded) {
                $note .= ' (Paystack refund initiated.)';
            }
            self::record($locked['id'],$status,$note,$staff['id']);
        });
    }

    public static function cancelByCustomer(string $ref, array $customer): void
    {
        guard($customer['role'] === 'customer','Customer access required.',403);
        Input::fields('');
        db()->transaction(function () use ($ref,$customer) {
            $booking = self::booking($ref,$customer,true);
            guard(in_array($booking['status'], ['Awaiting approval','Awaiting payment'], true) && $booking['payment_status'] === 'Unpaid',
                'Only unpaid bookings awaiting approval or payment can be cancelled directly.',409);
            self::record($booking['id'],'Cancelled','Cancelled by customer before payment.');
        });
    }
}
