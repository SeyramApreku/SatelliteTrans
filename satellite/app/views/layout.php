<?php
// AI contribution 100% of the classroom warning and disclosure update. The student supplied the original layout.
defined('ST_APP') || exit;
?>
<?php
$accountPages = ['dashboard','profile','requests','bookings','request','booking','payment','receipt','customers','payments','new','book'];
$workspace = $user && in_array($page,$accountPages,true);
$publicLinks = ['home'=>'Home','shop'=>'Book a truck','track'=>'Track delivery','how'=>'How it works','about'=>'About','contact'=>'Contact'];
$accountLinks = ['dashboard'=>'Overview','requests'=>'Requests & quotes','bookings'=>'Bookings'];
if ($isStaff) {
    $accountLinks += ['payments'=>'Payments','customers'=>'Customers'];
}
$focus = match ($page) {
    'new','request' => 'requests', 'book','booking','receipt','payment' => 'bookings', default => $page
};
$aiPercent = match ($page) {
    'home' => 15,
    'shop','new','request','about','services','how','contact','privacy','terms' => 10,
    'track','login','register','profile','book','booking','payment','receipt',
    'dashboard','requests','bookings','payments','customers' => 5,
    default => 10
};
?>
<!doctype html>
<html lang="en-GH">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#064e37">
<title><?= h($title) ?> | Satellite Trans</title>
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/dmsans.woff2" as="font" type="font/woff2" crossorigin>
<?php if (in_array($page,['new','request','booking'],true)): ?><link rel="stylesheet" href="assets/leaflet/leaflet.css"><?php endif ?>
<link rel="stylesheet" href="assets/site.css?v=3">
<link rel="stylesheet" href="assets/dispatch.css?v=4">
<link rel="stylesheet" href="assets/shop.css?v=1">
<script src="assets/site.js?v=3" defer></script>
<?php if ($page==='request'): ?><script src="assets/conversation.js?v=4" defer></script><?php endif ?>
<?php if (in_array($page,['new','book','register','login','profile','request'],true)): ?>
<script src="assets/forms.js?v=3" defer></script>
<?php endif ?>
<?php if (in_array($page,['new','request','booking'],true)): ?>
<script src="assets/leaflet/leaflet.js" defer></script>
<script src="assets/locations.js?v=4" defer></script>
<?php endif ?>
</head>
<body class="<?= $workspace ? 'workspace' : '' ?>">
<a class="skip" href="#main">Skip to content</a>
<?php if ($config['environment'] === 'school_demo'): ?>
<div class="declaration" role="note"><p><strong>School demo · HTTP is not private.</strong> Use fictional details and demo passwords only. No real payments.</p></div>
<?php endif ?>
<details class="declaration">
    <summary><?= icon('code',15) ?> <span>AI use</span> <b>AI assistance ~<?= $aiPercent ?>% <i>·</i> My work ~<?= 100-$aiPercent ?>%</b> <?= icon('down',13) ?></summary>
    <p>The estimates above are from the supplied project. The separate school hosting update was 100% AI-assisted. AI adapted the configuration checks and test account forms for HTTP. The student supplied the hosting details and chose the deployment target. HTTP cannot protect private data.<?php if ($page==='new'): ?> The map uses Leaflet with OpenStreetMap tiles and GeoNames place data. Third-party libraries and datasets are excluded from the estimate.<?php endif ?></p>
</details>
<header>
    <div class="wrap top">
        <a class="logo" href="<?= linkTo() ?>" aria-label="Satellite Trans home"><?= wordmark() ?></a>
        <button type="button" class="toggle" aria-expanded="false" aria-controls="main-nav"><?= icon('menu',25) ?><span class="sr">Menu</span></button>
        <nav id="main-nav" aria-label="Main">
            <?php foreach (($workspace ? $accountLinks : $publicLinks) as $key=>$label): ?>
                <a href="<?= linkTo($key) ?>" <?= $focus === $key ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
            <?php endforeach ?>
        </nav>
        <div class="tools">
            <?php if ($workspace): ?>
                <a class="login" href="<?= linkTo('profile') ?>"><?= icon('user',18) ?> <?= $isStaff ? 'Staff profile' : 'Profile' ?></a>
                <form method="post" action="<?= linkTo('logout') ?>"><?= csrf() ?><button class="btn secondary small">Log out</button></form>
            <?php else: ?>
                <a class="login" href="<?= linkTo($user ? 'dashboard':'login') ?>"><?= icon('user',18) ?> <?= $isStaff ? 'Staff dashboard' : ($user ? 'My account' : 'Log in') ?></a>
                <?php if (!$isStaff): ?><a class="btn small nav-quote" href="<?= linkTo('shop') ?>">Book a truck <?= icon('up',17) ?></a><?php endif ?>
            <?php endif ?>
        </div>
    </div>
</header>
<main id="main">
    <?php if ($message): ?><div class="wrap"><div class="notice" role="status"><?= h($message) ?></div></div><?php endif ?>
    <?php if ($error): ?><div class="wrap"><div class="notice alert" role="alert"><?= h($error) ?></div></div><?php endif ?>
    <?php if ($workspace): ?><div class="wrap inner"><?php endif ?>
    <?php require __DIR__ . '/' . $view . '.php'; ?>
    <?php if ($workspace): ?></div><?php endif ?>
</main>
<footer>
    <div class="wrap foot">
        <div><a href="<?= linkTo() ?>" class="logo" aria-label="Satellite Trans home"><?= wordmark() ?></a><p>Community 25, Tema, Ghana</p></div>
        <div><strong>Satellite Trans</strong><a href="<?= linkTo('about') ?>">About us</a><a href="<?= linkTo('shop') ?>">Book a truck</a><a href="<?= linkTo('track') ?>">Track delivery</a><a href="<?= linkTo('how') ?>">How it works</a></div>
        <div><strong>Help & policies</strong><a href="<?= linkTo('contact') ?>">Contact us</a><a href="<?= linkTo('terms') ?>">Terms & insurance</a><a href="<?= linkTo('privacy') ?>">Privacy notice</a></div>
        <div><strong>Get in touch</strong><a href="tel:<?= h(str_replace(' ','',$company['phone'])) ?>"><?= h($company['phone']) ?></a><a href="mailto:<?= h($company['email']) ?>"><?= h($company['email']) ?></a></div>
    </div>
    <div class="wrap bottom">© <?= date('Y') ?> Satellite Trans <a href="<?= linkTo($user ? 'dashboard':'login') ?>"><?= $user ? 'Go to dashboard' : 'Log in' ?> <?= icon('up',15) ?></a></div>
</footer>
</body>
</html>
