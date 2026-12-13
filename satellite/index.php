<?php
// AI contribution 100% of the school-mode changes. Based on the student-supplied front controller.
// The production HTTPS requirement remains in place. HTTP is limited to the school test site.
declare(strict_types=1);
define('ST_APP', true);
ini_set('display_errors','0');
ini_set('log_errors','1');
date_default_timezone_set('Africa/Accra');
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self' https://checkout.paystack.com");
header('Cache-Control: private, no-store');
$company = require __DIR__ . '/config/company.php';
$defaults = require __DIR__ . '/config/example.php';
$settings = getenv('ST_CONFIG') ?: __DIR__ . '/config/local.php';
$config = $defaults;
$user = null;
$isStaff = false;
$error = $message = '';
$page = 'home';
$webhook = false;
$schoolDemo = false;
ob_start();
require __DIR__ . '/app/helpers.php';
try {
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true);
    if (!is_file($settings)) {
        throw new PageError($local ? 'Copy config/example.php to config/local.php and check the address and database settings.' : 'This site has not been configured.',503);
    }
    $config = array_replace($defaults, require $settings);
    $config['base_url'] = rtrim($config['base_url'],'/');
    $production = $config['environment'] === 'production';
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $schoolDemo = $config['environment'] === 'school_demo';
    guard($production || $schoolDemo || ($config['environment'] === 'local' && $local), 'Local access only.',403);
    // Never construct a base URL from a request header or trust unverified forwarding headers.
    if ($schoolDemo) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        $schoolUrl = 'http://169.239.251.102:442/~seyram.apreku/E-Commerce_Assignments/satellite';
        $path = parse_url($schoolUrl, PHP_URL_PATH);
        $requestPath = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '',PHP_URL_PATH));
        $host = parse_url($schoolUrl, PHP_URL_HOST) . ':' . parse_url($schoolUrl, PHP_URL_PORT);
        guard(!$secure && $config['base_url'] === $schoolUrl && ($_SERVER['HTTP_HOST'] ?? '') === $host
            && in_array($requestPath, [$path, $path . '/', $path . '/index.php'], true),
            'This classroom configuration is limited to the assigned school address.',403);
        guard($config['paystack_mode'] === 'test' && is_string($config['paystack_secret'])
            && ($config['paystack_secret'] === '' || str_starts_with($config['paystack_secret'], 'sk_test_')),
            'School checkout accepts only a Paystack test key. Remove any live key and keep payments in test mode.',503);
        guard(is_string($config['db_password']) && $config['db_password'] !== ''
            && !in_array(strtolower(trim($config['db_user'])),['','root'],true),
            'School setup needs the assigned database user and password in config/local.php.',503);
    } else {
        guard(filter_var($config['base_url'],FILTER_VALIDATE_URL) && (!$production ||
            ($secure && str_starts_with($config['base_url'],'https://') && $config['db_password'] !== '' && $config['db_user'] !== 'root')),
            'A secure address and server configuration are required.',503);
    }
    foreach (['Input','models/Database','models/Accounts','models/Conversation','models/Stops','models/Pricing','models/Transport','models/Paystack','models/Payments','models/Dashboard','icons'] as $file) {
        require __DIR__ . '/app/' . $file . '.php';
    }
    Input::checkShape();
    $page = $_GET['p'] ?? 'home';
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    guard($post || $_SERVER['REQUEST_METHOD'] === 'GET', 'Use GET or POST.',405);
    if ($schoolDemo) {
        // Fail closed if this is not an isolated set of classroom records. No changes to the schema.
        try {
            $other = db()->one("SELECT
                EXISTS(SELECT 1 FROM st_users WHERE LOWER(email) NOT LIKE '%@example.com') AS other_users,
                EXISTS(SELECT 1 FROM st_payments WHERE mode <> 'test') AS other_payments");
        } catch (Throwable $dbError) {
            safeLog($dbError);
            throw new PageError('The school demo could not open its tables. Check the database login, host and the ten st_ tables.',503);
        }
        guard($other && !$other['other_users'] && !$other['other_payments'],
            'School demo requires separate test data. Keep existing accounts and payments intact and use an isolated test database.',503);
    }
    $gateway = new Paystack($config);
    $payments = new Payments($gateway,$config);
    if ($page === 'webhook') {
        $webhook = true;
        require __DIR__ . '/app/controllers/webhook.php';
    }

    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name(($schoolDemo ? 'STdemo' : 'ST') . substr(hash('sha256',$config['base_url']),0,12));
    session_set_cookie_params(['path'=>(parse_url($config['base_url'],PHP_URL_PATH) ?: '') . '/',
        'secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
    if (time() - ($_SESSION['last'] ?? time()) > 1800) {
        $_SESSION = ['message'=>'Your session expired. Please log in again.'];
        session_regenerate_id(true);
    }
    // Background thread checks must not keep an idle account signed in or use up a flash notice.
    $poll = $page==='request' && !$post && isset($_GET['after']);
    if (!$poll) {
        $_SESSION['last'] = time();
        $message = $_SESSION['message'] ?? '';
        unset($_SESSION['message']);
    }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    $user = Accounts::current();
    $isStaff = ($user['role'] ?? '') === 'admin';
    $public = ['home','shop','track','services','how','about','contact','privacy','terms','login','register'];
    $private = ['dashboard','profile','new','book','request','booking','payment','receipt','return','requests','bookings','payments','customers','logout'];
    guard(in_array($page,array_merge($private,$public),true));
    if ($poll && !$user) {
        http_response_code(401);
        exit;
    }
    if (!$user && in_array($page,$private,true)) {
        if ($page === 'return') {
            $_SESSION['return_ref'] = substr($_GET['reference'] ?? '',0,45);
        }
        if ($page === 'book') {
            $_SESSION['book_request'] = true;
            $selection = $_GET['vehicle'] ?? '';
            $_SESSION['vehicle'] = in_array($selection,$company['vehicles'],true) ? $selection : '';
            $_SESSION['pickup'] = substr(trim($_GET['pickup'] ?? ''),0,60);
            $_SESSION['destination'] = substr(trim($_GET['destination'] ?? ''),0,60);
        }
        if ($page === 'new') {
            $_SESSION['new_request'] = true;
            $selection = $_GET['vehicle'] ?? '';
            $_SESSION['vehicle'] = in_array($selection,$company['vehicles'],true) ? $selection : '';
            $_SESSION['pickup'] = substr(trim($_GET['pickup'] ?? ''),0,220);
            $_SESSION['destination'] = substr(trim($_GET['destination'] ?? ''),0,220);
        }
        go('login', [], $page === 'book' ? 'Log in or create an account to book and pay.' : ($page === 'new' ? 'Log in or create an account to request a quote.' : 'Please log in to continue.'));
    }
    if ($user && in_array($page,['login','register'],true)) {
        go('dashboard');
    }
    if (in_array($page,['customers','payments'],true)) {
        guard($isStaff,'Staff access required.',403);
    }
    if ($isStaff && in_array($page,['new','book','payment'],true)) {
        throw new PageError('Use a customer account to request a quote or pay.',403);
    }
    $ref = $_GET['ref'] ?? '';
    guard(strlen($ref) <= 45);
    if ($post) {
        guard(hash_equals($_SESSION['csrf'],$_POST['csrf'] ?? ''),'This form has expired. Reload the page and try again.',403);
        try {
            if ($schoolDemo && in_array($page,['login','register'],true)
                && !str_ends_with(Input::email(),'@example.com')) {
                throw new InputError('Use a made-up example.com address for the school demo.');
            }
            require __DIR__ . '/app/controllers/actions.php';
        } catch (InputError $e) {
            http_response_code(422);
            $error = $e->getMessage();
        }
    }
    require __DIR__ . '/app/controllers/pages.php';
} catch (Throwable $e) {
    ob_clean();
    $known = $e instanceof PageError;
    if (!$known) {
        safeLog($e);
    }
    http_response_code($known ? $e->getCode() : 503);
    if ($webhook) {
        exit;
    }
    $detail = $known ? $e->getMessage() : 'We cannot load this page right now. Please try again shortly.';
    if (session_status() === PHP_SESSION_ACTIVE && function_exists('icon')) {
        $error = $message = '';
        render('error','Unable to continue',['detail'=>$detail]);
    }
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Satellite Trans</title><main><small>School setup page · AI assistance ~10% · My work ~90%</small><p>AI generated this setup error page to explain school hosting issues without showing credentials. The student provided the server details.</p><h1>Satellite Trans</h1><p>' . h($detail) . '</p></main></html>';
}
