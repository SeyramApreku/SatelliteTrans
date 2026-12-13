<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
class InputError extends RuntimeException {}
class PageError extends RuntimeException {}

function db(): Database
{
    global $config;
    static $connection;
    return $connection ??= new Database($config);
}

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page = 'home', array $args = []): string
{
    global $config;
    return $config['base_url'] . '/index.php?' . http_build_query(['p' => $page] + $args, '', '&', PHP_QUERY_RFC3986);
}

function linkTo(string $page = 'home', array $args = []): string
{
    return h(url($page, $args));
}

function go(string $page, array $args = [], string $message = ''): never
{
    if ($message !== '') {
        $_SESSION['message'] = $message;
    }
    header('Location: ' . url($page, $args), true, 303);
    exit;
}

function render(string $view, string $title, array $vars = []): never
{
    global $user, $company, $config, $page, $error, $message, $isStaff;
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/views/layout.php';
    exit;
}

function guard(bool $allowed, string $detail = 'This page is unavailable.', int $code = 404): void
{
    if (!$allowed) {
        throw new PageError($detail, $code);
    }
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function reference(string $prefix): string
{
    return $prefix . '-' . strtoupper(bin2hex(random_bytes($prefix === 'ST' ? 14 : 7)));
}

function money(int $amount): string
{
    return 'GHS ' . number_format(intdiv($amount, 100)) . '.' . sprintf('%02d', $amount % 100);
}

function prettyDate(string $date, bool $time = false): string
{
    return date($time ? 'd/m/Y · H:i' : 'd/m/Y', strtotime($date));
}

function today(): string
{
    return date('Y-m-d');
}

function badge(string $status): string
{
    $tone = match ($status) {
        'Cancelled','Expired','Failed','Declined','Review' => 'bad',
        'Negotiating','Revision requested','Awaiting review','Awaiting approval','Unpaid','Pending','Awaiting payment','Starting' => 'wait',
        'Superseded','Refunded' => 'muted',
        default => 'good'
    };
    return '<span class="badge ' . $tone . '">' . h($status) . '</span>';
}

function old(string $key, mixed $default = ''): string
{
    return h(is_string($_POST[$key] ?? null) ? $_POST[$key] : $default);
}

function options(array $items, string $selected = ''): string
{
    $html = '';
    foreach ($items as $item) {
        $html .= '<option' . ($selected === $item ? ' selected' : '') . '>' . h($item) . '</option>';
    }
    return $html;
}

function bookingLink(array $item): string
{
    return linkTo('booking', ['ref' => $item['ref']]);
}

function quoteLink(array $item): string
{
    return linkTo('request', ['ref' => $item['ref']]);
}

function safeLog(Throwable $e): void
{
    // Avoid logging form values, access tokens, raw provider responses and SQL parameters.
    error_log(sprintf('Satellite Trans %s (%s) at %s line %d',
        get_class($e), $e->getCode(), basename($e->getFile()), $e->getLine()));
}

// A text field keeps the order consistent even when the browser uses a US locale.
function dateField(string $key, string $label, string $max='9999-12-31'): string
{
    $id = h($key);
    $value = $_POST[$key] ?? '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)) {
        $value = prettyDate($value);
    }
    return '<div class="date-entry"><label for="'.$id.'">'.h($label).'</label>'
        .'<div class="date-control"><input name="'.$id.'" id="'.$id.'" class="gh-date" type="text"'
        .' data-first="'.today().'" data-last="'.h($max).'" placeholder="DD/MM/YYYY" inputmode="numeric"'
        .' maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" value="'.h($value).'" autocomplete="off" required>'
        .'<button type="button" hidden class="pick-day" aria-expanded="false" aria-label="Choose '.h(strtolower($label)).'">'.icon('calendar',21).'</button></div>'
        .'<div class="month-panel" role="group" aria-label="Calendar" hidden></div></div>';
}
