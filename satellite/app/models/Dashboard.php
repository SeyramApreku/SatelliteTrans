<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
final class Dashboard
{
    // Only constants below become SQL fragments. Personal searches always have a bound owner.
    private const REQUESTS = " FROM st_quote_requests r JOIN st_users u ON u.id=r.user_id
        LEFT JOIN st_quotations q ON q.id=(SELECT MAX(q2.id) FROM st_quotations q2 WHERE q2.request_id=r.id)";
    private const BOOKINGS = ' FROM st_bookings b JOIN st_quotations q ON q.id=b.quotation_id
        JOIN st_quote_requests r ON r.id=q.request_id JOIN st_users u ON u.id=r.user_id';
    private const PAYMENTS = self::BOOKINGS . ' JOIN st_payments p ON p.booking_id=b.id';
    // A counteroffer closes the old price. Negotiations are linked to the current version only.
    private const STATE = "CASE
        WHEN r.status='Quoted' AND q.expires_on<CURRENT_DATE THEN 'Expired'
        WHEN r.status='Declined' AND EXISTS (SELECT 1 FROM st_request_messages mc
            WHERE mc.quotation_id=q.id AND mc.kind='counter') THEN 'Negotiating'
        ELSE r.status END";
    private static function unread(bool $staff): string
    {
        $from = $staff ? 'customer' : 'admin';
        return "(SELECT COUNT(*) FROM st_request_messages mi WHERE mi.request_id=r.id
            AND mi.sender_role='$from' AND mi.read_at IS NULL)";
    }

    public static function summary(array $user): array
    {
        $staff = $user['role'] === 'admin';
        $scope = $staff ? '' : ' WHERE r.user_id=?';
        $params = $staff ? [] : [$user['id']];
        $counts = db()->one("SELECT COUNT(*) AS requests,SUM(r.status='Awaiting review') AS waiting,
            SUM(r.status='Quoted' AND q.expires_on>=CURRENT_DATE) AS quotes,
            SUM((" . self::STATE . ")='Negotiating') AS negotiating,
            SUM(" . self::unread($staff) . ">0) AS unread" . self::REQUESTS . $scope, $params);
        $counts += db()->one("SELECT COUNT(*) AS bookings,SUM(b.status='Confirmed') AS to_plan,SUM(b.status='Awaiting payment') AS due,
            SUM(b.status='Delivered') AS completed,
            SUM(b.payment_status='Paid' AND b.status IN ('Confirmed','Scheduled','Picked up','In transit')) AS dispatch,SUM(b.status NOT IN ('Delivered','Cancelled')) AS active"
            . self::BOOKINGS . $scope, $params);
        if ($staff) {
            $counts += db()->one("SELECT SUM(CASE WHEN mode='live' THEN amount ELSE 0 END) AS live,
                SUM(CASE WHEN mode='test' THEN amount ELSE 0 END) AS test
                FROM st_payments WHERE status='Verified'");
            $counts += db()->one("SELECT COUNT(*) AS activations FROM st_users WHERE active=0 AND role='customer'");
        }
        return array_map('intval', $counts);
    }

    public static function listing(array $user, string $kind, string $term = '', string $filter = '', int $number = 1, int $limit = 15): array
    {
        $staff = $user['role'] === 'admin';
        guard($staff || in_array($kind, ['requests','bookings'],true), 'Staff access required.', 403);
        $fields = 'r.pickup,r.destination,r.pickup_date,r.cargo,u.name,u.email,q.amount,q.expires_on,q.ref AS quote_ref,';
        $search = ['r.pickup','r.destination','r.cargo','u.name','u.company','u.email','r.ref','q.ref'];
        switch ($kind) {
            case 'requests':
                $from = self::REQUESTS;
                $columns = $fields . 'r.ref,r.created_at,' . self::STATE . ' AS status,'
                    . "(SELECT b.ref FROM st_bookings b WHERE b.quotation_id=q.id) AS booking_ref,
                    (SELECT mc.proposed_amount FROM st_request_messages mc WHERE mc.quotation_id=q.id
                        AND mc.kind='counter' ORDER BY mc.id DESC LIMIT 1) AS proposed_amount,"
                    . self::unread($staff) . ' AS unread,
                    (SELECT MAX(mi.created_at) FROM st_request_messages mi WHERE mi.request_id=r.id) AS activity';
                $state = self::STATE;
                $choices = ['Unread','Awaiting review','Quoted','Negotiating','Accepted','Declined','Expired'];
                $order = '(unread>0) DESC, COALESCE(activity,r.created_at) DESC, r.id DESC';
                break;
            case 'bookings':
                $from = self::BOOKINGS . ' LEFT JOIN st_quote_plans plan ON plan.quotation_id=q.id';
                $columns = $fields . "b.ref,b.created_at,b.status,b.payment_status,plan.pickup_window,q.vehicle,
                    (SELECT sp.mode FROM st_payments sp WHERE sp.booking_id=b.id AND sp.status='Verified' LIMIT 1) AS paid_mode";
                $search[] = 'b.ref';
                $state = 'b.status';
                $choices = ['Active',...Transport::STAGES,'Cancelled'];
                if ($staff) $choices[] = 'Dispatch';
                $order = $staff && in_array($filter,['Dispatch','Confirmed','Scheduled'],true) ?
                    'r.pickup_date ASC, b.id ASC' : 'b.id DESC';
                break;
            case 'payments':
                $from = self::PAYMENTS;
                $columns = 'p.*,u.name,b.ref AS booking_ref';
                array_push($search,'b.ref','p.ref','p.provider_id');
                $state = 'p.status';
                $choices = ['Starting','Pending','Failed','Cancelled','Verified','Refunded','Review'];
                $order = 'p.id DESC';
                break;
            case 'customers':
                $from = " FROM st_users u";
                $columns = 'u.id,u.name,u.company,u.phone,u.active,u.email,u.created_at';
                $state = "IF(u.active=1,'Active','Awaiting activation')";
                $choices = ['Awaiting activation','Active'];
                $search = ['u.name','u.email','u.phone','u.company'];
                $order = 'u.active ASC,u.id DESC';
                break;
            default:
                throw new PageError('Unknown list.',404);
        }
        $conditions = [$kind === 'customers' ? "u.role='customer'" : '1=1'];
        $params = [];
        if (!$staff) {
            $conditions[] = 'r.user_id=?';
            $params[] = $user['id'];
        }
        if ($term !== '') {
            guard(strlen($term) <= 100, 'Please shorten the search.', 400);
            $conditions[] = '(' . implode(' OR ', array_map(fn($c) => "LOCATE(LOWER(?),LOWER($c))>0", $search)) . ')';
            array_push($params, ...array_fill(0,count($search),$term));
        }
        if ($filter !== '') {
            guard(in_array($filter,$choices,true),'Choose an available status.',400);
            if ($kind === 'requests' && $filter === 'Unread') {
                $conditions[] = self::unread($staff) . '>0';
            } elseif ($kind === 'bookings' && $filter === 'Dispatch') {
                $conditions[] = "b.payment_status='Paid' AND b.status IN ('Confirmed','Scheduled','Picked up','In transit')";
            } elseif ($kind === 'bookings' && $filter === 'Active') {
                $conditions[] = "b.status NOT IN ('Delivered','Cancelled')";
            } else {
                $conditions[] = "($state)=?";
                $params[] = $filter;
            }
        }
        $from .= ' WHERE ' . implode(' AND ', $conditions);
        $total = (int)db()->one('SELECT COUNT(*) AS total' . $from,$params)['total'];
        $number = max(1,min($number,(int)ceil($total / $limit)));
        $offset = ($number - 1) * $limit;
        $rows = db()->all("SELECT $columns $from ORDER BY $order LIMIT $limit OFFSET $offset", $params);
        return compact('rows','total','choices','filter','term','kind','number','limit');
    }
}
