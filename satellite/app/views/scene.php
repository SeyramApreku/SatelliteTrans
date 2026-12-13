<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<div class="landscape" aria-hidden="true">
<svg viewBox="0 0 1600 660" class="panorama" xmlns="http://www.w3.org/2000/svg">
<defs>
    <linearGradient id="sky" x1=".05" x2=".8" y2=".25">
        <stop stop-color="#fbfaf1"/><stop offset=".48" stop-color="#faf9ec"/><stop offset="1" stop-color="#d9eee9"/>
    </linearGradient>
    <linearGradient id="mist" x2="0" y2="1">
        <stop stop-color="#fff2ce" stop-opacity="0"/><stop offset="1" stop-color="#ffedc7"/>
    </linearGradient>
    <linearGradient id="fade">
        <stop stop-color="#fbfaf1"/><stop offset=".365" stop-color="#fbfaf1"/><stop offset=".5" stop-color="#fbfaf1" stop-opacity="0"/>
    </linearGradient>
    <linearGradient id="road" x2="0" y2="1">
        <stop stop-color="#61756e"/><stop offset="1" stop-color="#364e4b"/>
    </linearGradient>
    <g id="palm">
        <path d="M0 0Q33 93 13 206H-3Q23 86-4 0Z"/>
        <path d="M0 6Q-65-34-115 31Q-100 22-81 24L-70 13L-73 21L-48 17L-44 10L-45 18Z
            M0 5Q-8-61-95-49L-72-41L-64-42L-67-38L-41-27L-32-28L-35-22Z
            M-3 0Q28-79 98-40L74-37L63-40L65-36L40-26L27-28L33-23Z
            M-1 1Q85-39 108 26L82 15L71 6L71 12L45 5L42-2L41 6Z
            M-1 0Q-71 2-68 76L-53 53L-52 40L-49 46L-31 25Z
            M-2 0Q54-4 70 73L55 55L48 40L49 47L29 24L23 12L22 18Z
            M-1 1Q-32-22-16-84L-8-64L-9-56L-5-59L2-28Z"/>
    </g>
    <g id="cloud" fill="#fffef4">
        <path d="M0 40Q13 26 37 29Q63-3 93 17Q125-22 173 25Q188 18 209 35L249 41Z"/>
        <path d="M36 49h120l-46 3Z"/>
    </g>
    <g id="crane" fill="currentColor">
        <path d="M0 231L40 63H72L111 231H97L62 88H48L13 231Z"/>
        <path d="M25 124H83V135H25ZM31 98H81V103H31ZM6 196H103V203H6Z"/>
        <path d="M36 61L46-7H53L69 61ZM44 54H55L50 17Z" fill-rule="evenodd"/>
        <path d="M-25 55H203V64H-25ZM-23 66H10V89H-23ZM136 66H155V80H136Z"/>
        <path d="M-22 55L47-3L201 55M50 2L129 56M141 77V150H151V77M34 70L76 122M74 70L33 121" fill="none" stroke="currentColor" stroke-width="3"/>
        <path d="M103 148h85v35h-85Z"/>
    </g>
    <g id="crate">
        <path fill="#bf7840" d="M0 0h46v44H0Z"/><path fill="#ebb26e" d="M2 2h39v38H2Z"/>
        <path d="M2 2l39 38M41 2L2 40" stroke="#ce8847" stroke-width="4"/>
    </g>
    <g id="shrub">
        <path d="M0 0q-41-21-43-48 30 2 40 31-12-40 8-68 24 19 10 63 20-41 54-36-3 30-44 49 26-17 54-9L54 1Z"/>
    </g>
</defs>
<path fill="url(#sky)" d="M0 0h1600v660H0Z"/>
<path fill="url(#mist)" d="M540 50h1060v481H540Z"/>
<circle cx="1154" cy="245" r="167" fill="#fff9dd" opacity=".78"/>
<circle cx="1154" cy="245" r="132" fill="#ffdb82"/>
<g class="clouds">
    <use href="#cloud" transform="translate(750 123) scale(.88)"/>
    <use href="#cloud" transform="translate(1153 68) scale(.58)"/>
    <use href="#cloud" transform="translate(1350 170) scale(1.5)"/>
    <use href="#cloud" transform="translate(1020 205) scale(.52)"/>
</g>
<g fill="none" stroke="#497569" stroke-width="3.4" stroke-linecap="round">
    <path d="M937 86q10-4 17 4 2-10 15-12m-79 12q7 1 11 6 6-10 16-9m20 22q6-3 11 2 3-6 10-7"/>
</g>
<path d="M0 388Q250 296 449 409Q618 398 727 338Q836 278 988 347Q1137 289 1271 332Q1454 241 1600 283V509H0Z" fill="#c2d7bf"/>
<path d="M0 420Q331 367 628 413Q739 392 841 360T1080 399Q1252 406 1430 328Q1540 295 1600 326V530H0Z" fill="#97bca6"/>
<g fill="#8eb6ab">
    <?php foreach ([[588,88,54],[670,101,45],[712,126,42],[762,90,24],[797,160,53],[857,133,44],[954,140,71],[1025,109,52],[1119,166,64],[1186,153,40],[1242,201,48],[1297,184,36],[1340,95,78],[1417,156,50],[1482,143,37]] as [$x,$height,$width]): ?>
        <g transform="translate(<?= $x ?> <?= 465-$height ?>)">
            <rect width="<?= $width ?>" height="<?= $height ?>"/>
            <path d="M<?= $width-13 ?> 0h13v<?= $height ?>h-13Z" fill="#709e95"/>
            <?php for ($y=10;$y<$height;$y+=14): ?><path d="M5 <?= $y ?>h<?= $width-22 ?>" stroke="#b7cfc3" stroke-width="5" stroke-dasharray="6 3"/><?php endfor ?>
        </g>
    <?php endforeach ?>
</g>
<g color="#729b8d"><use href="#crane" transform="translate(847 180) scale(.95)"/></g>
<g color="#5f9183"><use href="#crane" transform="translate(1043 141) scale(1.06)"/></g>
<g color="#87aa99"><use href="#crane" transform="translate(1273 218) scale(.78)"/></g>
<path d="M0 456Q133 402 347 463T677 434Q836 392 959 443T1267 414Q1457 351 1600 407V542H0Z" fill="#729779"/>
<path d="M669 406C730 280 824 296 846 251C893 151 786 134 813 217C853 339 1017 110 1154 198C1303 293 1405 179 1422 154" fill="none" stroke="#ec613e" stroke-width="3.5" stroke-dasharray="9 10" stroke-linecap="round"/>
<g transform="translate(1423 104)">
    <ellipse cx="0" cy="56" rx="21" ry="5" fill="#cd743c" opacity=".24"/>
    <path d="M0 53C-9 38-36 16-36-6a36 36 0 0 1 72 0C36 16 9 38 0 53Z" fill="#e5422e"/>
    <circle cy="-6" r="15" fill="#fffae8"/>
</g>
<use href="#palm" fill="#4c8973" transform="translate(1433 302) scale(.87)"/>
<use href="#palm" fill="#357760" transform="translate(1545 229) scale(1.28)"/>
<use href="#palm" fill="#588969" transform="translate(731 359) scale(.72)"/>
<use href="#palm" fill="#336b55" transform="translate(766 312) scale(-.87 .95)"/>
<g transform="translate(1394 335)">
    <path fill="#f0c68a" d="M0 53L110 9L248 58V194H0Z"/>
    <path fill="#e6ad6e" d="M10 64h228v125H10Z"/>
    <path fill="#42625c" d="M-13 58L109 3L248 48V62L111 22L-13 72Z"/>
    <path d="M51 191V89H149V191M170 191V89H250V191" stroke="#f9dfa2" stroke-width="7" fill="#47665e"/>
    <path d="M55 100h91M55 108h91M174 100h80M174 108h80" stroke="#8b9d8e" stroke-width="5"/>
    <use href="#crate" x="126" y="143"/><use href="#crate" x="174" y="143"/><use href="#crate" x="149" y="99"/>
</g>
<path d="M0 480Q336 403 596 490Q715 438 869 480L1235 440V529H0Z" fill="#5e8a65"/>
<g fill="#306b50"><use href="#shrub" transform="translate(644 516) scale(.9)"/><use href="#shrub" transform="translate(712 522) scale(1.3)"/></g>
<path d="M0 0H1600V520H0Z" fill="url(#fade)"/>
<path d="M0 501Q166 510 260 514T613 513Q694 486 836 515L1360 523H1600V543H0Z" fill="#abc072"/>
<path d="M0 511L1600 529V548H0Z" fill="#e7bb71"/>
<g fill="#477146">
    <?php foreach ([0,60,124,220,290,395,540,600,760,1587] as $x): ?>
    <use href="#shrub" transform="translate(<?= $x ?> 527) scale(.54 .29)"/>
    <?php endforeach ?>
</g>
<path d="M0 532H1600V660H0Z" fill="url(#road)"/>
<path d="M0 538H1600M0 623H1600" stroke="#f6ecbc" stroke-width="5"/>
<path d="M-420 589H2040" stroke="#eee7ca" stroke-width="7" stroke-dasharray="116 112" class="markings"/>
<path d="M0 634H1600V660H0Z" fill="#daad6b"/>
<path d="M0 641H1600V660H0Z" fill="#79965c"/>
<path d="M0 620Q103 625 264 656Q508 634 745 660Q962 643 1109 660L1600 622V660H0Z" fill="#32634b"/>
<g fill="#174e3a">
    <?php foreach ([[8,1.2],[94,.75],[141,.55],[232,.38],[1317,.48],[1360,.65],[1486,.32],[1582,1.02]] as [$x,$scale]): ?>
        <use href="#shrub" transform="translate(<?= $x ?> 665) scale(<?= $scale ?>)"/>
    <?php endforeach ?>
</g>
<g class="lorry">
    <g transform="translate(763 300) scale(1.055)">
        <ellipse cx="372" cy="252" rx="385" ry="14" fill="#182c2b" opacity=".45"/>
        <ellipse cx="370" cy="250" rx="368" ry="8" fill="#112a27" opacity=".72"/>
        <use href="#rig"/><use href="#trailer-box"/><use href="#cab"/>
    </g>
</g>
</svg>
</div>
