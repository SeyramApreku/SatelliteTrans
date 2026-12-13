<?php
// AI assistance ~10% · Student work ~90%. AI assisted with targeted debugging and edge-case validation; student authored the code.
defined('ST_APP') || exit;
// Each form has an explicit destination, role gate and list of permitted fields.
$action = $_POST['action'] ?? '';
switch ($page) {
    case 'register':
        Accounts::register($config['staff_activation']);
        go('login', [], $config['staff_activation']
            ? 'Account created. Staff must activate your account before you can log in.'
            : 'Account created. Please log in.');
    case 'login':
        $return = $_SESSION['return_ref'] ?? '';
        $new = $_SESSION['new_request'] ?? false;
        $vehicle = $_SESSION['vehicle'] ?? '';
        $pickup = $_SESSION['pickup'] ?? '';
        $destination = $_SESSION['destination'] ?? '';
        $book = $_SESSION['book_request'] ?? false;
        $account = Accounts::login();
        if ($return !== '') {
            go('return',['reference'=>$return]);
        }
        if ($book && $account['role'] === 'customer') {
            go('book',array_filter(['vehicle'=>$vehicle,'pickup'=>$pickup,'destination'=>$destination]));
        }
        if ($new && $account['role'] === 'customer') {
            $params = array_filter(['vehicle'=>$vehicle,'pickup'=>$pickup,'destination'=>$destination]);
            go('new',$params);
        }
        go('dashboard');
    case 'logout':
        $_SESSION = [];
        session_regenerate_id(true);
        go('home',[],'You are logged out.');
    case 'profile':
        Accounts::edit($user['id']);
        go('profile',[],'Changes saved.');
    case 'customers':
        guard($isStaff && $action === 'activate','Staff access required.',403);
        Accounts::activate();
        go('customers',[],'Account activated. The customer can now log in.');
    case 'new':
        $requestRef = Transport::submit($user['id'],Input::cargo($company),Stops::input());
        go('request',['ref'=>$requestRef],'Request received. Check here for your quotation after staff review.');
    case 'book':
        // Instant checkout: price is computed on the server, then staff approve before payment.
        $bookingRef = Transport::instant($user['id'],Input::instant($company),$company,$user);
        go('booking',['ref'=>$bookingRef],'Order placed. Staff will review and approve it before payment.');
    case 'request':
        if ($action === 'read') {
            Conversation::acknowledge($ref,$user);
            if (($_SERVER['HTTP_X_REQUESTED_WITH']??'') === 'fetch') {
                http_response_code(204);
                exit;
            }
            go('request',['ref'=>$ref],'Messages marked as read.');
        }
        if ($action === 'message') {
            Conversation::send($ref,$user);
            if (($_SERVER['HTTP_X_REQUESTED_WITH']??'') === 'fetch') {
                http_response_code(204);
                exit;
            }
            header('Location: '.url('request',['ref'=>$ref]).'#conversation', true, 303);
            exit;
        }
        if ($action === 'negotiate') {
            Conversation::negotiate($ref,$user);
            go('request',['ref'=>$ref],'Revision requested. We’ll reply here with any questions or a new offer.');
        }
        if ($isStaff && $action === 'issue') {
            Transport::issue($ref,$user);
            go('request',['ref'=>$ref],'Quotation issued. The customer can now review it.');
        }
        guard(!$isStaff && in_array($action,['accept','decline'],true),'That action is unavailable.',403);
        guard($action !== 'accept' || $config['full_payment_before_confirmation'],'New bookings are paused.',409);
        $bookingRef = Transport::respond($ref,$user,$action === 'accept');
        if ($bookingRef) {
            go('booking',['ref'=>$bookingRef],'Quotation accepted. Pay to confirm your booking.');
        }
        go('request',['ref'=>$ref],'Quotation declined. No booking was created.');
    case 'booking':
        if ($action === 'check') {
            Input::fields('transaction');
            [$bookingRef,$state] = $payments->check($_POST['transaction'] ?? '',$user,$ref);
            go('booking',['ref'=>$bookingRef], 'Payment status · ' . $state);
        }
        if ($action === 'cancel') {
            Transport::cancelByCustomer($ref,$user);
            go('booking',['ref'=>$ref],'Booking cancelled. No payment was taken.');
        }
        guard($isStaff && $action === 'update','Only staff can update delivery progress.',403);
        Transport::change($ref,$user,$payments);
        go('booking',['ref'=>$ref],'Booking updated.');
    case 'payment':
        Input::fields('');
        guard($gateway->ready(),'Online payment is currently unavailable.',409);
        $checkout = $payments->start($ref,$user);
        header('Location: ' . $checkout,true,303);
        exit;
    default:
        throw new PageError('That action is unavailable.',405);
}
