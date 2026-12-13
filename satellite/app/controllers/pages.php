<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
switch ($page) {
    case 'home':
        render('home','Trucking in Ghana');
    case 'shop':
        render('shop','Book a truck online');
    case 'book':
        render('book','Book and pay online');
    case 'track':
        $found = null;
        $code = strtoupper(trim($_GET['code'] ?? ''));
        if ($code !== '') {
            guard(strlen($code) <= 45);
            // Only the milestone is shown, never names, addresses or prices. References are 56-bit random values.
            $found = db()->one("SELECT b.ref,b.status,b.payment_status,r.pickup,r.destination FROM st_bookings b
                JOIN st_quotations q ON q.id=b.quotation_id JOIN st_quote_requests r ON r.id=q.request_id WHERE b.ref=?",[$code]);
        }
        render('track','Track a delivery',['found'=>$found,'code'=>$code]);
    case 'about':
    case 'services':
    case 'how':
    case 'contact':
    case 'privacy':
    case 'terms':
        $titles = ['about'=>'About Satellite Trans','services'=>'Trucking services','how'=>'How it works',
            'contact'=>'Contact us','privacy'=>'Privacy notice','terms'=>'Terms and service policies'];
        render('public',$titles[$page]);
    case 'login':
    case 'register':
    case 'profile':
        render('account', ['login'=>'Log in','register'=>'Create an account','profile'=>'Your profile'][$page]);
    case 'new':
        $clone = null;
        if (!empty($_GET['from']) && is_string($_GET['from']) && strlen($_GET['from']) <= 45) {
            try {
                $clone = Transport::request($_GET['from'],$user);
            } catch (PageError) {
                $clone = null;
            }
        }
        render('new','Request a quote',['recent'=>Stops::recent($user['id']),'clone'=>$clone]);
    case 'dashboard':
        $summary = Dashboard::summary($user);
        $requests = Dashboard::listing($user,'requests','','',1,4);
        $bookings = Dashboard::listing($user,'bookings','','',1,4);
        render('dashboard', $isStaff ? 'Staff dashboard' : 'My account', compact('summary','requests','bookings'));
    case 'requests':
    case 'bookings':
    case 'payments':
    case 'customers':
        $list = Dashboard::listing($user,$page,trim($_GET['q'] ?? ''),$_GET['status'] ?? '',(int)($_GET['n'] ?? 1));
        $listTitle = $page === 'requests' ? 'Requests & quotes' : ucfirst($page);
        if ($page==='bookings' && $list['filter']==='Dispatch') $listTitle='Dispatch list';
        render('list',$listTitle,['list'=>$list]);
    case 'request':
        $request = Transport::request($ref,$user);
        if ($poll) {
            guard((bool)preg_match('/^[0-9]{1,10}$/D',$_GET['after']), 'Invalid message reference.',400);
            // Request ownership was checked above, before fetching any part of the discussion.
            $thread = Conversation::thread($request['id'], (int)$_GET['after']);
            if (!$thread) {
                http_response_code(204);
                exit;
            }
            header('Content-Type: application/json; charset=utf-8');
            ob_start();
            require __DIR__ . '/../views/entries.php';
            echo json_encode(['items'=>ob_get_clean()], JSON_THROW_ON_ERROR);
            exit;
        }
        $quotes = Transport::quotes($request['id']);
        $latest = $quotes[0] ?? null;
        $thread = Conversation::thread($request['id']);
        render('request','Quote request',compact('request','quotes','latest','thread'));
    case 'booking':
    case 'payment':
    case 'receipt':
        $booking = Transport::booking($ref,$user);
        $attempts = Payments::attempts($booking['id']);
        $last = $attempts[0] ?? null;
        $verified = array_values(array_filter($attempts,fn($p) => $p['status'] === 'Verified'))[0] ?? null;
        $history = Transport::history($booking['id']);
        $ready = $gateway->ready() && $config['full_payment_before_confirmation'];
        $payable = !$isStaff && $booking['status'] === 'Awaiting payment' && $booking['expires_on'] >= today()
            && in_array($booking['payment_status'],['Unpaid','Pending'],true);
        guard($page !== 'receipt' || $verified, 'There is no verified receipt for this booking.',404);
        guard($page !== 'payment' || $payable, 'This booking is not open for payment.',409);
        $titles = ['booking'=>'Booking details','payment'=>'Confirm and pay','receipt'=>'Payment receipt'];
        render($page,$titles[$page],compact('booking','attempts','last','verified','history','ready','payable'));
    case 'return':
        $transaction = $_GET['reference'] ?? '';
        try {
            [$bookingRef,$state] = $payments->check($transaction,$user);
            $notice = match ($state) {
                'Verified' => 'Payment verified. Your receipt is ready.',
                'Review' => 'Please contact staff to check this payment. Do not pay again.',
                'Failed','Cancelled' => 'Payment ' . strtolower($state) . '. You can try again if the quote is still valid.',
                default => 'Checkout closed. Payment is not yet confirmed. Check the status before trying again.'
            };
            go('booking',['ref'=>$bookingRef],$notice);
        } catch (InputError $e) {
            go('bookings',[],'Payment could not be confirmed yet. Open your booking and check payment status.');
        }
    default:
        throw new PageError('This page is unavailable.',404);
}
