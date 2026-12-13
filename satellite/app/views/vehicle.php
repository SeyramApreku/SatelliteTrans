<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<?php /* Reusable original truck artwork. A symbol lets each fleet card change only the load and trailer. */ ?>
<svg class="art-defs" width="0" height="0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
<defs>
    <linearGradient id="paint" x2="0.3" y2="1">
        <stop stop-color="#4fba79"/><stop offset=".28" stop-color="#059450"/><stop offset=".68" stop-color="#047044"/><stop offset="1" stop-color="#00432f"/>
    </linearGradient>
    <linearGradient id="front" x2=".2" y2="1">
        <stop stop-color="#069459"/><stop offset=".5" stop-color="#005338"/><stop offset="1" stop-color="#073d30"/>
    </linearGradient>
    <linearGradient id="aluminium" x2="0" y2="1">
        <stop stop-color="#9ea9a2"/><stop offset=".18" stop-color="#f6f7ee"/><stop offset=".56" stop-color="#cfdbd6"/><stop offset=".75" stop-color="#a5b7b6"/><stop offset="1" stop-color="#72898a"/>
    </linearGradient>
    <linearGradient id="trailer" x2=".25" y2="1">
        <stop stop-color="#fffef7"/><stop offset=".54" stop-color="#f7f6ed"/><stop offset="1" stop-color="#c6d2ce"/>
    </linearGradient>
    <linearGradient id="glass" x1="0" y1="0" x2=".75" y2="1">
        <stop stop-color="#638d91"/><stop offset=".5" stop-color="#243f46"/><stop offset="1" stop-color="#0d232a"/>
    </linearGradient>
    <pattern id="ribs" width="13" height="180" patternUnits="userSpaceOnUse">
        <path d="M2 0v180" stroke="#7e8f88" stroke-opacity=".14" stroke-width="2"/>
        <path d="M5 0v180" stroke="#fff" stroke-opacity=".7" stroke-width="2"/>
    </pattern>
    <pattern id="reflect" width="38" height="6" patternUnits="userSpaceOnUse">
        <rect width="38" height="6" fill="#fff7db"/><rect width="20" height="6" fill="#d74731"/>
    </pattern>
    <g id="wheel">
        <path d="M0-34H13a32 34 0 0 1 0 68H0Z" fill="#0a171e"/>
        <circle r="34" fill="#13252a"/><circle r="29" fill="#203038" stroke="#39484b" stroke-width="1.5"/>
        <circle r="23" fill="#0c171f"/><circle r="20" fill="url(#aluminium)" stroke="#a8b6b3" stroke-width="2"/>
        <g class="hub">
            <circle r="13.7" fill="#637678" stroke="#243b40" stroke-width="4" stroke-dasharray="5 5.76"/>
            <circle r="10" fill="#879898" stroke="#d4dcd7" stroke-width="1.8"/>
            <circle r="6" fill="#283d43"/><path d="M-5-2l2-3h5" stroke="#e8e9d8" stroke-width="2" fill="none"/>
            <path d="M-25 1h4M21 1h4" stroke="#a8bab7" stroke-width="2"/>
        </g>
    </g>
    <g id="rig">
        <path d="M12 177H692V218H29L18 224H9Z" fill="#11272a"/>
        <path d="M18 184H510v9H18Z" fill="#385055"/>
        <path d="M9 192h13v42H7v-9h6Z" fill="#344346"/>
        <path d="M7 196h9v10H7Z" fill="#fe6338"/><path d="M13 228h10" stroke="#efca69" stroke-width="5"/>
        <rect x="228" y="193" width="154" height="38" rx="3" fill="#263e41"/>
        <path d="M232 195h145v4H232ZM232 211h145v4H232ZM232 226h145v4H232Z" fill="url(#aluminium)"/>
        <path d="M253 197v32M350 197v32" stroke="#596669" stroke-width="5"/>
        <rect x="391" y="193" width="56" height="31" fill="url(#aluminium)" rx="5"/>
        <path d="M401 194v29M434 194v29" stroke="#4c5e5c" stroke-width="4"/>
        <path d="M29 210l12-22h149l14 23M443 211l15-24h117l13 24" stroke="#0b1d22" stroke-width="10" fill="none"/>
        <use href="#wheel" transform="translate(66 220)"/><use href="#wheel" transform="translate(139 220)"/>
        <use href="#wheel" transform="translate(479 220)"/><use href="#wheel" transform="translate(552 220)"/>
    </g>
    <g id="cab">
        <path d="M543 186V46L555 9L623 8L666 31L650 151V184Z" fill="#164435"/>
        <path d="M551 175V47L562 8Q606 1 641 9L667 36L685 108V184Z" fill="url(#paint)"/>
        <path d="M560 12Q594 5 633 12L653 34H557Z" fill="#45b66e"/>
        <path d="M561 14h70l18 19h-92Z" fill="url(#paint)"/>
        <path d="M563 47h99l19 74v53l-78 12-45-12Z" fill="url(#paint)"/>
        <path d="M634 9L695 13Q716 16 720 42L733 109V213L717 231H673L670 109L656 38Z" fill="url(#front)"/>
        <path d="M552 38L654 34L717 40L723 50L657 46L552 48Z" fill="#094632"/>
        <path d="M564 38h85l2 4h-88z" fill="#0d6841"/>
        <path d="M670 39l11 1m21 1 11 1" stroke="#ffe4a4" stroke-width="3"/>
        <path d="M587 52L643 51L655 113L624 113L588 98Z" fill="#0a2c2c"/>
        <path d="M591 56l49-1 10 51h-25l-34-12Z" fill="url(#glass)"/>
        <path d="M595 57l40-1-32 41-9-4Z" fill="#88b5b6" opacity=".4"/>
        <path d="M660 52L720 55L731 114L672 113Z" fill="#071d21"/>
        <path d="M664 54L718 57L728 108H675Z" fill="url(#glass)"/>
        <path d="M666 57l41 2-31 43ZM707 60l5 1-33 45h-3Z" fill="#87abad" opacity=".45"/>
        <path d="M678 106l18-5m7 5 17-5" stroke="#111f23" stroke-width="3"/>
        <path d="M651 60l-18-1v39h22M729 68h10v28h-9" fill="none" stroke="#10272a" stroke-width="3"/>
        <rect x="627" y="60" width="13" height="32" rx="4" fill="#0c292b"/>
        <rect x="629" y="62" width="6" height="25" rx="2" fill="#345257"/>
        <rect x="735" y="68" width="8" height="25" rx="3" fill="#0e2b2c"/>
        <path d="M559 54h13v97h-13Z" fill="#005838"/><path d="M563 57v85M578 49v106" stroke="#42b775" stroke-width="2"/>
        <path d="M584 50v114l66 1 8-6v-42l-12-65" fill="none" stroke="#024e36" stroke-width="2"/>
        <path d="M583 126h17" stroke="#193e35" stroke-width="6"/>
        <path d="M544 174l52-33 70-16v8l-69 19-45 29Z" fill="#f8edcf"/>
        <path d="M546 180l55-25 66-17v6l-71 17-42 23Z" fill="#ed4935"/>
        <path d="M669 124L733 125V205L673 202Z" fill="#002b25"/>
        <?php for ($i=0;$i<6;$i++): ?>
        <path d="M674 <?=130+$i*12?>l55 1" stroke="#39615a" stroke-width="4"/>
        <?php endfor; ?>
        <path d="M696 146l18 1-9 10Z" fill="#c9d4c1"/>
        <path d="M552 170h96l24 26v37h-10q-5-54-51-47L582 214l-5-24-27-8Z" fill="#005332"/>
        <path d="M572 194l17-19h55l20 20 5 35h-14l-9-32h-51l-12 14Z" fill="#123131"/>
        <use href="#wheel" transform="translate(621 220)"/>
        <path d="M663 196l73 1 1 23-7 10-66 4Z" fill="#045339"/>
        <path d="M669 198l25 1-6 14-18 1ZM721 200h12v12h-15Z" fill="#fff5c0" stroke="#b3bdb0" stroke-width="2"/>
        <path d="M667 216h22m34-1h10" stroke="#ed7921" stroke-width="4"/>
        <path d="M691 219h30v9h-30Z" fill="#102b2d"/><path d="M694 219h20v7h-20Z" fill="#f7c241"/>
        <path d="M556 172l25-1" stroke="#ffa921" stroke-width="5"/>
    </g>
    <g id="trailer-box">
        <path d="M4 12L518 8L535 18V178L516 183H4Z" fill="#879e99"/>
        <path d="M5 13L517 10V176H5Z" fill="url(#trailer)"/>
        <path d="M10 17L512 14V172H10Z" fill="url(#ribs)"/>
        <path d="M5 135C145 182 295 180 516 94V178H5Z" fill="#007144"/>
        <path d="M6 129C140 170 302 174 516 81V90C320 169 166 181 6 131Z" fill="#e6442e"/>
        <path d="M5 166L166 174H285Q365 167 516 122V174H5Z" fill="#00523d"/>
        <g transform="translate(87 29) scale(1.27)"><?= wordmark() ?></g>
        <path d="M5 12v163m509-164v167" stroke="#9aaba9" stroke-width="6"/>
        <path d="M9 15H511M9 174H511" stroke="#fff9e6" stroke-width="3"/>
        <path d="M2 178h513v6H2Z" fill="url(#reflect)"/>
        <path d="M8 20h9m481 0h11M7 162h9m483 0h10" stroke="#eb9030" stroke-width="5"/>
    </g>
    <g id="trailer-flat">
        <path d="M2 171h521v12H2Z" fill="#11624c"/><path d="M2 177h521v6H2Z" fill="url(#reflect)"/>
        <?php foreach ([30,187,344] as $x): ?>
        <g transform="translate(<?= $x ?> 0)">
            <path fill="#c48348" d="M0 76h143v95H0z"/>
            <path fill="#eab977" d="M5 81h133v85H5z"/>
            <path d="M0 80l138 86M138 80L4 166" stroke="#d39757" stroke-width="9"/>
            <path d="M15 77v94M126 77v94" stroke="#445553" stroke-width="6"/>
        </g><?php endforeach ?>
    </g>
    <g id="trailer-tank">
        <rect x="10" y="32" width="508" height="138" rx="65" fill="url(#aluminium)"/>
        <path d="M12 101h505" stroke="#007045" stroke-width="26"/>
        <path d="M13 121h502" stroke="#cd4128" stroke-width="6"/>
        <path d="M99 26h310V10H99Zm11 0v6m286-6v6M24 157h467" fill="none" stroke="#617573" stroke-width="6"/>
        <path d="M83 34v136M227 34v136M398 34v136" stroke="#576769" stroke-width="9"/>
        <path d="M86 34v136M230 34v136M401 34v136" stroke="#ecf5dd" stroke-width="3"/>
    </g>
    <g id="trailer-container">
        <rect x="14" y="16" width="500" height="163" fill="#aa3c25"/><rect x="20" y="22" width="488" height="150" fill="#dd603e"/>
        <?php for($x=32;$x<505;$x+=20): ?><path d="M<?= $x ?> 27v140" stroke="#bb462c" stroke-width="10"/><?php endfor ?>
        <path d="M14 178h500v6H14Z" fill="url(#reflect)"/>
    </g>
</defs>
</svg>
