<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;

$milestones = [
    'pickup'  => ['Choose a truck', 'Pick the truck that fits your load and enter your route, cargo and pickup date.'],
    'quote'   => ['See your price', 'A fixed price appears instantly. For special loads, request a custom quote and negotiate with our team.'],
    'pay'     => ['Book and pay', 'Pay by Mobile Money or card through Paystack. Your booking is confirmed once payment is verified.'],
    'transit' => ['Follow the trip', 'Check your booking for staff updates at pickup and along the way.'],
    'arrival' => ['Delivery', 'View the completed trip and print your receipt from your account.']
];
if ($page==='how'): ?>
<link rel="stylesheet" href="assets/road.css">
<script defer src="assets/road.js"></script>
<?php endif ?>
<section id="journey" class="trip" aria-labelledby="trip-title">
    <svg class="trip-hills" viewBox="0 0 1600 210" preserveAspectRatio="none" aria-hidden="true">
        <path fill="#f1f3da" d="M0 16C135 14 322 142 520 128S913 30 1218 64S1495 82 1600 37V210H0Z"/>
        <path fill="#e7eed3" d="M0 42Q128 25 345 105C647 217 1035 22 1240 93Q1460 175 1600 63V210H0Z"/>
        <path fill="#f6f7e8" d="M0 60C211 100 383 182 595 119C781 62 986 65 1228 116Q1470 164 1600 94V210H0Z"/>
    </svg>
    <div class="wrap trip-page">
        <?php if ($page==='how'): ?><h1 id="trip-title">How it works</h1>
        <?php else: ?><h2 id="trip-title">From click to <span>delivery</span></h2><?php endif ?>
        <div class="trip-map">
            <div class="trip-lane" aria-hidden="true">
                <?php foreach ([
                    'wide'=>['0 0 1000 200','M0 99Q56 50 100 50C198 50 202 150 300 150S402 50 500 50S602 150 700 150S802 50 900 50Q946 50 1000 99'],
                    'slim'=>['0 0 100 1000','M56 0Q26 61 26 100C26 180 74 220 74 300S26 420 26 500S74 620 74 700S26 820 26 900Q26 957 56 1000']
                ] as $layout=>[$vb,$curve]): ?>
                <svg class="trip-<?= $layout ?>" viewBox="<?= $vb ?>" preserveAspectRatio="none">
                    <?php if ($layout==='wide'): ?>
                    <g class="trip-beyond">
                        <path d="M-1010 110H-150Q-80 171 0 99M1000 99Q1080 171 1150 110H2010"/>
                    </g>
                    <?php endif ?>
                    <path class="trip-line" d="<?= $curve ?>"/>
                    <path class="trip-dashes" d="<?= $curve ?>"/>
                    <?php if ($layout==='wide'): ?>
                    <path class="trip-dashes" d="M-1010 110H-150Q-80 171 0 99M1000 99Q1080 171 1150 110H2010"/>
                    <?php endif ?>
                </svg>
                <?php endforeach ?>
                <div class="trip-rider"><?= littleTruck() ?></div>
            </div>
            <ol class="trip-stops" role="list">
                <?php foreach ($milestones as $picture=>[$label,$detail]): ?>
                <li>
                    <svg class="trip-picture" viewBox="0 0 136 106" aria-hidden="true">
                        <use href="#road-<?= $picture ?>"/>
                    </svg>
                    <div>
                        <h3><?= h($label) ?></h3>
                        <p><?= h($detail) ?></p>
                    </div>
                </li>
                <?php endforeach ?>
            </ol>
        </div>
        <div class="trip-start"><a class="btn red" href="<?= linkTo($isStaff?'dashboard':'shop') ?>"><?= $isStaff?'Staff dashboard':'Book a truck' ?> <?= icon('arrow') ?></a></div>
    </div>
    <svg class="trip-field" viewBox="0 0 1600 100" preserveAspectRatio="none" aria-hidden="true">
        <path fill="#dce8bf" d="M0 3Q203 81 427 70T872 68Q1488 111 1600 16V100H0Z"/>
        <path fill="#8cab78" d="M0 22Q148 17 355 75Q760 112 1239 62Q1350 41 1600 53V100H0Z"/>
        <path fill="#377451" d="M0 45Q178 71 305 73C677 144 1020 69 1220 79Q1350 104 1600 38V100H0Z"/>
        <path fill="#174e3c" d="M0 51Q133 92 298 88Q469 75 623 100H0ZM1600 67Q1352 75 1207 100H1600Z"/>
    </svg>
</section>

<svg xmlns="http://www.w3.org/2000/svg" class="art-defs" width="0" height="0" aria-hidden="true">
<defs>
    <g id="road-grass">
        <path fill="#7b9d52" d="M1 2Q-14-12-11-32Q2-23 1-11Q8-27 18-25Q18-11 1 2Z"/>
        <path fill="#328464" d="M1 2Q-17-3-22-16Q-6-14 1-5Q8-14 20-12Q17 0 1 2Z"/>
    </g>
    <g id="road-box">
        <path fill="#e69943" d="M0 10 21 0l24 9v25L24 44 0 35Z"/>
        <path fill="#fbc777" d="M0 10 21 0l24 9-21 10Z"/>
        <path fill="#bd6731" d="M24 19 45 9v25L24 44Z"/>
        <path fill="#fff0c5" d="M9 6l6-3 23 9v10l-6 3V15ZM4 25l11 4v5L4 30Z"/>
    </g>
    <g id="road-pickup">
        <ellipse cx="68" cy="99" rx="59" ry="4.5" fill="#bacdad"/>
        <use href="#road-grass" transform="translate(105 94) scale(1.1)"/>
        <use href="#road-grass" transform="translate(21 95) scale(.64)"/>
        <path fill="#b73421" d="M75 70S49 45 49 29a26 26 0 1 1 52 0Q101 44 75 70Z"/>
        <path fill="#ef5432" d="M70 68S45 44 45 29a25 25 0 1 1 50 0Q95 44 70 68Z"/>
        <circle cx="70" cy="28" r="12" fill="#fff7dd"/>
        <use href="#road-box" transform="translate(23 51) scale(1.13)"/>
        <use href="#road-box" transform="translate(70 67) scale(.83)"/>
    </g>
    <g id="road-quote">
        <ellipse cx="68" cy="99" rx="54" ry="4.5" fill="#bacdad"/>
        <g transform="translate(17 22) rotate(-10)">
            <rect x="3" y="3" width="66" height="80" rx="5" fill="#164735"/>
            <rect width="66" height="80" rx="4" fill="#217858"/>
            <path fill="#fff" d="M6 6H60V75H6Z"/>
            <path fill="#e7eacd" d="M13 21h41v9H13Z"/>
            <path fill="#53917e" d="M14 37h26v3H14zM14 45h34v3H14zM14 53h29v3H14zM14 61h36v3H14z"/>
            <rect x="17" y="-3" width="32" height="16" rx="2" fill="#ffba49"/>
            <circle cx="33" cy="-1" r="7" fill="#ffba49"/>
            <circle cx="33" cy="-1" r="3" fill="#145540"/>
        </g>
        <g transform="translate(77 45) rotate(8)">
            <rect width="40" height="53" rx="4" fill="#183b36"/>
            <rect x="5" y="5" width="30" height="11" rx="1" fill="#aedac6"/>
            <path stroke="#f8f7df" stroke-width="6" stroke-dasharray="6 6" d="M5 25h30M5 35h30M5 45h20"/>
            <path fill="#ef5836" d="M29 42h6v6h-6Z"/>
        </g>
        <path fill="none" stroke="#ed6635" stroke-width="4" stroke-linecap="round" d="m100 25 7-11m3 18 12-4"/>
    </g>
    <g id="road-pay">
        <ellipse cx="68" cy="99" rx="58" ry="4.5" fill="#bacdad"/>
        <g transform="translate(22 10) rotate(-4)">
            <rect x="4" width="55" height="91" rx="8" fill="#507f73"/>
            <rect width="55" height="91" rx="7" fill="#173d35"/>
            <rect x="4" y="5" width="47" height="79" rx="5" fill="#fefdf6"/>
            <rect x="16" y="3" width="23" height="7" rx="3" fill="#173d35"/>
            <circle cx="27" cy="38" r="16" fill="#008259"/>
            <path d="m18 37 7 7 12-13" stroke="#fff" stroke-width="4" fill="none" stroke-linejoin="round" stroke-linecap="round"/>
            <path d="M12 64h31M18 71h19" stroke="#93bca9" stroke-width="3"/>
        </g>
        <g transform="translate(65 48) rotate(10)">
            <rect width="64" height="40" rx="5" fill="#eda039"/>
            <path fill="#ffcd61" d="M0 38V5Q0 0 6 0H61Z"/>
            <rect x="6" y="10" width="15" height="11" rx="2" fill="#fff4b7"/>
            <path stroke="#975126" stroke-width="2.4" d="M7 29h26"/>
            <circle cx="46" cy="29" r="6" fill="#d64327"/>
            <circle cx="53" cy="29" r="6" fill="#fff1ae" opacity=".83"/>
        </g>
        <path d="M98 26 116 8M96 13l3-9m14 30 12-2" fill="none" stroke="#e46b3c" stroke-width="4" stroke-linecap="round"/>
    </g>
    <g id="road-transit">
        <circle fill="#ffe08a" cx="53" cy="53" r="39"/>
        <path fill="#fffefa" d="M11 43q10-10 21-6 12-17 27 2l20 4Z"/>
        <path d="M9 94q34-66 62-28 36-48 59 28Z" fill="#8aaf71"/>
        <path d="M85 96q0-37 15-66" fill="none" stroke="#825337" stroke-width="6"/>
        <path fill="#0c7651" d="M99 32Q83 9 61 26l20 1-5 4Q57 29 59 52l18-13-5 12ZM98 32q22-29 37-3l-19-3 6 6q16 1 13 20l-15-12 4 9ZM98 32Q83 17 90 4q13 1 10 19Q105 2 124 5Z"/>
        <ellipse cx="67" cy="99" rx="65" ry="4.5" fill="#bacdad"/>
        <path fill="#087650" d="M6 55h67v40H6zM75 62h21l15 19v14H75Z"/>
        <path fill="#fffcf0" d="M8 57h63v27H8Z"/>
        <path fill="#c3e4d9" d="M82 67h11l9 12H82Z"/>
        <path fill="#db482b" d="M8 79q29 8 63-6v6q-32 14-63 4Z"/>
        <path d="M4 94h109" stroke="#36514c" stroke-width="4"/>
        <g fill="#ffeeba" stroke="#203b37" stroke-width="5"><circle cx="21" cy="96" r="6"/><circle cx="39" cy="96" r="6"/><circle cx="93" cy="96" r="6"/></g>
        <use href="#road-grass" transform="translate(119 97) scale(.63)"/>
    </g>
    <g id="road-arrival">
        <ellipse cx="69" cy="99" rx="64" ry="4.5" fill="#bacdad"/>
        <use href="#road-grass" transform="translate(20 96) scale(.83)"/>
        <path fill="#f6c581" d="M24 49 63 28l42 21v48H24Z"/>
        <path fill="#de9455" d="M102 49 122 53v44h-20Z"/>
        <path fill="#277359" d="M63 23 81 27l47 23-5 7-21-3-39-21-40 23-6-6Z"/>
        <path fill="#153f35" d="m18 48 45-25 46 25-4 9-42-24-42 23Z"/>
        <path fill="#2c5c51" d="M38 54h52v43H38Z"/>
        <path d="M38 58h52M38 64h52" stroke="#91b6a2" stroke-width="4"/>
        <use href="#road-box" transform="translate(69 68) scale(.81)"/>
        <circle cx="101" cy="26" r="23" fill="#08875c" stroke="#f6f7e8" stroke-width="4"/>
        <path d="m90 26 8 8 14-16" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
    </g>
</defs>
</svg>
