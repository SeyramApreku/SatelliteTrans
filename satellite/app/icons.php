<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
function icon(string $name, int $size = 20): string
{
    $paths = [
        'calendar'=>'M4 5h16v16H4ZM8 3v4M16 3v4M4 10h16M8 14h1m3 0h1m3 0h1m-9 3h1m3 0h1',
        'arrow'=>'M4 12h16m-7-7 7 7-7 7',
        'back'=>'M20 12H4m7-7-7 7 7 7',
        'up'=>'M5 19 19 5M6 5h13v13',
        'down'=>'M5 9l7 7 7-7',
        'user'=>'M20 21v-2a6 6 0 0 0-6-6h-4a6 6 0 0 0-6 6v2 M16 6a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
        'menu'=>'M3 6h18M3 12h18M3 18h18',
        'play'=>'M6 4v16l13-8z',
        'pause'=>'M8 5v14M16 5v14',
        'box'=>'M3 7 12 2l9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5V14',
        'truck'=>'M2 17V5h12v12H8m-5 0h-1m12-9h4l4 5v4h-2m-6 0h1 M8 18a2.5 2.5 0 1 0-5 0 2.5 2.5 0 1 0 5 0M20 18a2.5 2.5 0 1 0-5 0 2.5 2.5 0 1 0 5 0M16 13h6',
        'pin'=>'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
        'dot'=>'M20 12a8 8 0 1 1-16 0 8 8 0 1 1 16 0M14 12a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        'doc'=>'M5 2h10l4 4v16H5zM14 2v5h5M9 11h6M9 15h6M9 19h4',
        'card'=>'M4 5h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2M2 10h20M6 15h4',
        'check'=>'M4 12l5 5L20 6',
        'time'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2',
        'email'=>'M2 5h20v14H2zM2 6l10 7L22 6',
        'phone'=>'M7 3 4 3C0 4 5 19 18 21c3 .5 4-4 3-5l-5-2-2 2Q9 14 8 10l2-2z',
        'shield'=>'M12 2q5 3 9 3v5q0 8-9 12-9-4-9-12V5q4 0 9-3M8 11l3 3 5-5',
        'search'=>'M17 10A7 7 0 1 1 3 10a7 7 0 1 1 14 0m-2 5 6 6',
        'code'=>'M7 7l-5 5 5 5m10-10 5 5-5 5M14 4l-4 16',
        'route'=>'M8 5h9a3.5 3.5 0 0 1 0 7H7a3.5 3.5 0 0 0 0 7h9M8 5a3 3 0 1 1-6 0 3 3 0 1 1 6 0M22 19a3 3 0 1 1-6 0 3 3 0 1 1 6 0'
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}

function wordmark(): string
{
    return '<svg aria-hidden="true" class="brand" width="260" height="59" viewBox="0 0 260 59">
        <path fill="#df3628" d="M1 34C5-4 148-9 257 32 158 3 28 3 12 34Z"/>
        <g transform="translate(12 0) skewX(-12)" font-family="DM Sans,Arial,sans-serif" font-weight="950" font-size="38" letter-spacing="-2">
        <text x="6" y="47" fill="#007141" textLength="143" lengthAdjust="spacingAndGlyphs">Satellite</text>
        <text x="151" y="47" fill="#df3628" textLength="101" lengthAdjust="spacingAndGlyphs">Trans</text></g>
        <path fill="#007141" d="M6 49Q99 66 252 41Q99 73 6 49"/></svg>';
}

function littleTruck(): string
{
    return '<svg viewBox="0 0 50 30" class="mini-truck" aria-hidden="true"><path fill="#fff" stroke="#086245" stroke-width="2" d="M1 3h29v20H1z"/>
        <path fill="#06724c" d="M31 7h10l7 10v7H29V7zM2 20h30v4H2z"/><path d="M2 16h27v3H2z" fill="#e94632"/>
        <path d="M35 10h5l4 6h-9z" fill="#dcece9"/><g fill="#12352c" stroke="#fff" stroke-width="1.5"><circle cx="10" cy="24" r="5"/><circle cx="39" cy="24" r="5"/></g></svg>';
}
