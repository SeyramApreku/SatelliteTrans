<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;

// Vehicle names match the optional truck preference on the original quote form.
$loads = [
    'plant' => ['Heavy equipment', 'Flatbed truck', 'An open deck gives loaders room to lift machinery onto the truck. Tell us its weight and dimensions.'],
    'boxes' => ['Boxes & furniture', 'Box truck', 'An enclosed body keeps furniture and cartons under cover. Include the number of pieces and the size of the largest one.'],
    'liquid' => ['Bulk liquids', 'Tanker truck', 'Tell us the liquid, volume and loading method. Staff will check that the tank is suitable for your cargo.'],
    'haul' => ['Large shipments', 'Tractor-trailer', 'For a full load or a long haul, share the total weight and how the goods are packed so staff can plan the trip.']
];
?>
<link rel="stylesheet" href="assets/road.css?v=2">
<script defer src="assets/road.js?v=3"></script>
<section class="yard" id="fleet" aria-labelledby="load-title">
    <?php if ($page==='home'): ?>
    <svg class="yard-edge" aria-hidden="true" viewBox="0 0 1600 72" preserveAspectRatio="none">
        <path d="M0 0h1600v14q-150 57-430 28C792 0 554 44 378 37Q134 31 0 60Z" fill="#d5dfb2"/>
        <path d="M0 0h1600v4q-180 53-430 22C862-14 531 28 355 25Q155 14 0 49Z" fill="#769862"/>
        <path d="M0 0h1600v5q-218 34-399 12C910-8 582 20 370 14Q124 11 0 37Z" fill="#32634b"/>
        <path d="M0 0h225Q104 7 0 29M1600 0h-255q133 21 255 1" fill="#194f3b"/>
    </svg>
    <?php endif ?>
    <div class="wrap cargo-picker" role="group" aria-labelledby="load-title">
        <div class="cargo-question">
            <?php if ($page==='services'): ?><p class="yard-label">Trucking services</p><?php endif ?>
            <<?= $page==='home'?'h2':'h1' ?> id="load-title">What are you <span>moving?<svg aria-hidden="true" viewBox="0 0 239 19" preserveAspectRatio="none">
                <path d="M2 16C42 0 141-2 233 8c6 1 5 5-1 5C140 7 81 6 4 18Z" fill="#e35437"/>
                <path d="M55 14Q156 3 213 17Q113 9 55 14" fill="#e35437"/>
            </svg></span></<?= $page==='home'?'h2':'h1' ?>>
            <p>Choose a load to see which truck fits.</p>
        </div>
        <?php foreach ($loads as $key=>[$cargo,$vehicle]): ?>
        <input class="sr load-radio" id="pick-<?= $key ?>" type="radio" name="cargo-example" value="<?= $key ?>"
               aria-controls="truck-<?= $key ?>" <?= $key === 'plant'?'checked':'' ?>>
        <?php endforeach ?>
        <div class="load-menu">
            <?php foreach ($loads as $key=>[$cargo,$vehicle]): ?>
            <label class="load-option" for="pick-<?= $key ?>">
                <svg class="cargo-icon" viewBox="0 0 100 76" aria-hidden="true"><use href="#icon-<?= $key ?>"/></svg>
                <span><?= h($cargo) ?></span><span class="sr">, <?= h($vehicle) ?></span>
                <svg class="load-arrow" viewBox="0 0 72 28" fill="none" aria-hidden="true" stroke="#db3c27" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 17Q31 5 68 13M56 2l12 11-15 12"/>
                </svg>
            </label>
            <?php endforeach ?>
        </div>
        <div class="yard-display">
            <?php foreach ($loads as $key=>[$cargo,$vehicle,$copy]): ?>
            <figure class="truck-scene" id="truck-<?= $key ?>">
                <svg class="yard-art" viewBox="0 0 1060 516" aria-hidden="true">
                    <use href="#yard-land"/>
                    <g transform="translate(118 147) scale(1.12)">
                        <g class="yard-arrival">
                            <ellipse cx="375" cy="254" rx="380" ry="13" fill="#82613e" opacity=".21"/>
                            <ellipse cx="375" cy="253" rx="350" ry="7" fill="#24392f" opacity=".27"/>
                            <use href="#yard-axles"/>
                            <?php if ($key==='plant'): ?>
                                <path d="M0 168h529v14H0z" fill="#244d43"/>
                                <path d="M3 169h520v6H3z" fill="url(#reflect)"/>
                                <use href="#dig" transform="translate(14 -49) scale(1.07)"/>
                                <path d="m144 168 56-33m269 33-51-33" fill="none" stroke="#715944" stroke-dasharray="4 2" stroke-width="4"/>
                            <?php elseif ($key==='boxes'): ?>
                                <use href="#trailer-box"/>
                            <?php elseif ($key==='liquid'): ?>
                                <use href="#trailer-tank"/>
                                <path d="M8 171h511v7H8" fill="#225f4e"/>
                            <?php else: ?>
                                <use href="#trailer-container"/>
                                <path d="M27 24v146m470-147v148" stroke="#722e22" stroke-width="5"/>
                                <path d="M45 50h23v15H45Z" fill="#fff0d3"/>
                            <?php endif ?>
                            <use href="#yard-engine"/>
                        </g>
                    </g>
                    <use href="#yard-front"/>
                </svg>
                <figcaption>
                    <div>
                        <h3><?= h($vehicle) ?></h3>
                        <?php if (!empty($company['fleet_specs'][$vehicle])): $spec = $company['fleet_specs'][$vehicle]; ?>
                        <p class="fleet-specs"><strong>From GHS <?= number_format($spec['base_ghs']) ?></strong> · <?= h($spec['capacity']) ?> · <?= h(Pricing::sample($company,$vehicle)) ?></p>
                        <?php endif ?>
                        <p><?= h($copy) ?></p>
                    </div>
                    <?php if ($isStaff): ?>
                    <a class="yard-link" href="<?= linkTo('dashboard') ?>">Staff dashboard <?= icon('arrow') ?></a>
                    <?php else: ?>
                    <a class="yard-link" href="<?= linkTo('book',['vehicle'=>$vehicle]) ?>" aria-label="Book a <?= h(strtolower($vehicle)) ?> online">Book this truck <?= icon('arrow') ?></a>
                    <?php endif ?>
                </figcaption>
            </figure>
            <?php endforeach ?>
        </div>
    </div>
    <?php if (!$isStaff): ?>
    <div class="wrap estimator-card" id="estimator">
        <div class="estimator-head">
            <div>
                <p class="yard-label">Instant fare guide</p>
                <h3>See your price in GHS</h3>
                <p>Pick a route and truck to see your fixed price, then book it. Pay online via <strong>Mobile Money</strong> (MTN MoMo, Telecel Cash, AT Money) or <strong>Card</strong>.</p>
            </div>
        </div>
        <div class="estimator-grid">
            <label>Pickup town
                <select id="est-from">
                    <?php foreach (Stops::towns() as $town=>$point): ?>
                    <option value="<?= h($town) ?>" data-point="<?= h(implode(',',$point)) ?>" <?= $town==='Tema'?'selected':'' ?>><?= h($town) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Delivery town
                <select id="est-to">
                    <?php foreach (Stops::towns() as $town=>$point): ?>
                    <option value="<?= h($town) ?>" data-point="<?= h(implode(',',$point)) ?>" <?= $town==='Accra'?'selected':'' ?>><?= h($town) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Truck type
                <select id="est-truck">
                    <?php foreach ($company['fleet_specs'] as $name=>$spec): ?>
                    <option value="<?= h($name) ?>" data-base="<?= (int)$spec['base_ghs'] ?>" data-km="<?= (int)$spec['per_km_ghs'] ?>"><?= h($name) ?> (<?= h($spec['capacity']) ?>)</option>
                    <?php endforeach ?>
                </select>
            </label>
            <div class="estimator-result">
                <small id="est-meta">Approx. distance</small>
                <strong id="est-price" aria-live="polite">GHS 1,150 – 1,450</strong>
                <a class="btn small red" id="est-cta" href="<?= linkTo('book',['vehicle'=>'Box truck','pickup'=>'Tema','destination'=>'Accra']) ?>">Book this trip <?= icon('arrow',17) ?></a>
            </div>
        </div>
    </div>
    <?php endif ?>
    <?php if ($page==='services' && !$isStaff): ?>
    <p class="wrap yard-help">Unsure which truck you need, or have an unusual load? <a href="<?= linkTo('new') ?>">Request a custom quote</a>.</p>
    <?php endif ?>
</section>

<?php /* The working truck uses the brand colours and cab of the hero. These axles stay parked. */ ?>
<svg class="art-defs" aria-hidden="true" width="0" height="0">
<defs>
    <g id="yard-wheel">
        <circle r="34" fill="#13252a"/><circle r="29" stroke="#465155" stroke-width="2" fill="#203038"/>
        <circle r="22" fill="#0c171f"/><circle r="19" fill="url(#aluminium)" stroke="#d3dcda" stroke-width="2"/>
        <circle r="14" fill="#768c87" stroke="#243b40" stroke-width="5" stroke-dasharray="5 6"/>
        <circle r="10" fill="#a9b8b2" stroke="#d4dcd7" stroke-width="2"/><circle r="6" fill="#304347"/>
    </g>
    <g id="yard-axles">
        <use href="#rig"/>
        <?php foreach ([66,139,479,552] as $x): ?><use href="#yard-wheel" x="<?= $x ?>" y="220"/><?php endforeach ?>
    </g>
    <g id="yard-engine"><use href="#cab"/><use href="#yard-wheel" x="621" y="220"/></g>

    <?php /* Custom low-profile excavator for the open deck. */ ?>
    <g id="dig">
        <path d="M209 152h177c37 0 37 50 0 50H209c-35 0-35-50 0-50" fill="#293a3c" stroke="#172b31" stroke-width="4" stroke-dasharray="7 2"/>
        <rect x="192" y="161" width="211" height="32" rx="16" fill="#182d33" stroke="#65716b" stroke-width="3"/>
        <?php foreach ([210,239,268,297,326,355,384] as $x): ?>
        <g transform="translate(<?= $x ?> 177)"><circle r="12.5" fill="#596662"/><circle r="7.5" fill="#273b3a"/><circle r="4" fill="#919a87"/></g>
        <?php endforeach ?>
        <path fill="#233638" d="M233 135h135v22H233zM380 64v-25l8-6 6 6-6 5v20Z"/>
        <path fill="#a06123" d="M211 100h196l16 13v22H211Z"/>
        <path fill="#f89b21" d="M191 140V92l29-10h91V65h89q23 0 23 26v38l-28 13Z"/>
        <path fill="#ffc343" d="M216 91h104V65h83q15 0 17 14l3 29H288v10h-76Z"/>
        <path d="M327 80h50m-50 7h50m-50 7h50m-50 7h50" stroke="#714725" stroke-width="4"/>
        <path d="m393 83 28 6v25h-26Z" fill="#303b35"/>
        <path d="M224 122 250 14q5-9 53-9l12 6v111Z" fill="#153533"/>
        <path d="m234 89 24-72h45v71Z" fill="#477175"/>
        <path d="m261 18-21 65 47-65ZM298 24l-39 57h14l30-46V24Z" fill="#a2c9bb"/>
        <path d="m243 84 57 1v-24h-11l-4 15h-38Z" fill="#1f4242"/>
        <path d="M275 15v77" stroke="#133a34" stroke-width="5"/>
        <path d="M245 13h71v-8h-62Z" fill="#fac34f"/>
        <path d="M192 131h230l-21 13H192Z" fill="#9e561e"/>
        <path d="M306 117h114" stroke="#62412c" stroke-width="4"/>
        <path d="M210 116 155 13 137 11 76 57l-41 85 18 13 49-85 43-29 44 88Z" fill="#e88816" stroke="#97511d" stroke-width="3" stroke-linejoin="round"/>
        <path d="M38 142 76 57l62-46h17l53 99-65-83-54 39Z" fill="#ffc542"/>
        <path d="m222 103-57-77-10 5m-21-11L79 34l-31 83" fill="none" stroke="#21383c" stroke-width="6"/>
        <path d="m210 104-28-39M63 82l-15 35" stroke="#d8e3d6" stroke-width="5"/>
        <path d="m48 138-33 21q-15 39 37 41h71l-42-21-16-38Z" fill="#37494a"/>
        <path d="M21 159q-15 30 31 34l43-1-25-11-14-30Z" fill="#617172"/>
        <path d="m58 153 15 30 42 15" fill="none" stroke="#283839" stroke-width="5"/>
        <path d="m196 116-33-30-21 6-85 70" fill="none" stroke="#49595b" stroke-width="6"/>
        <path d="m207 117-37-33-33 9" fill="none" stroke="#f2ae37" stroke-width="9"/>
        <?php foreach ([[49,145],[147,26],[203,120],[86,60]] as [$x,$y]): ?>
        <circle cx="<?= $x ?>" cy="<?= $y ?>" r="7" fill="#664325"/><circle cx="<?= $x ?>" cy="<?= $y ?>" r="3.7" fill="#ffdc83"/>
        <?php endforeach ?>
    </g>
    <g id="icon-plant"><use href="#dig" transform="translate(2 13) scale(.22 .248)"/></g>
    <g id="package">
        <path d="m0 15 31-15 34 13-31 16Z" fill="#f3ba71"/>
        <path d="M0 15v36l34 16V29Z" fill="#d99b52"/>
        <path d="M34 29v38l31-17V13Z" fill="#b97538"/>
        <path d="m12 9 8-4 34 14v13l-8 4V22Z" fill="#fff1c8"/>
        <path d="m5 34 17 8v11L5 45Z" fill="#fff2cf"/><path d="m8 38 12 5m-12-1 10 5" stroke="#76512d" stroke-width="1.7"/>
    </g>
    <g id="icon-boxes">
        <use href="#package" transform="translate(5 8) scale(.85)"/><use href="#package" transform="translate(47 28) scale(.65)"/>
    </g>
    <g id="drum">
        <rect x="0" y="5" width="40" height="52" fill="#087b72"/><ellipse cx="20" cy="57" rx="20" ry="5" fill="#126055"/>
        <path d="M7 6v50h8V6Z" fill="#37a18b"/><path d="M30 6v51L40 55V4Z" fill="#12564d"/>
        <path d="M0 20q20 6 40 0M0 39q20 6 40 0" stroke="#093f39" stroke-width="4" fill="none"/>
        <ellipse cx="20" cy="6" rx="20" ry="6" fill="#80c2ac"/><ellipse cx="27" cy="5" rx="5" ry="2" fill="#265b56"/>
        <path d="M19 36q-6-1-3-6l4-6 4 6q2 6-5 6" fill="#fff0c0"/>
    </g>
    <g id="icon-liquid"><use href="#drum" transform="translate(10 4) scale(.88)"/><use href="#drum" transform="translate(44 15) scale(.95)"/></g>
    <g id="icon-haul">
        <path d="M4 20 26 9l69 7-19 10Z" fill="#f38c57"/>
        <path d="M4 20v35l72 9V26Z" fill="#cf492a"/><path d="m76 26 19-10v37L76 64Z" fill="#91321f"/>
        <path d="m8 25 64 5v28L8 51Z" fill="#ee7540"/>
        <?php for ($i=0;$i<9;$i++): ?><path d="M<?= 11+$i*7 ?> <?= 25+$i*.6 ?>v26" stroke="#b74226" stroke-width="3.6"/><?php endfor ?>
        <path d="M80 27v29m9-33v28" fill="none" stroke="#f19673" stroke-width="2"/>
    </g>
<g id="coconut">
        <path d="M-3 0Q-38 100-25 197h18Q-27 107 4 0Z" fill="#89633d"/>
        <path d="M-8 8Q-35 126-16 198" fill="none" stroke="#61523a" stroke-width="6" stroke-dasharray="4 9"/>
        <path fill="#23795f" d="M2 6Q-76-38-104 41l30-22 9-15-2 14 20-7 8-11 2 10Z
        M-2 5Q-10-91 71-73L46-59l-10 1 4 4L29-42l-12-1 6 7Z
        M-2 0Q38-72 115-11L88-15l-12-8 1 7-14-2-11-9 1 10Z"/>
        <path fill="#155744" d="M-1-2Q-50-24-67 75l21-20 4-15 4 8 13-13 5-15 3 8Z
        M-4 2Q59-28 99 55L77 43l-7-14-4 9-12-12-7-15-3 10Z
        M-2 0Q-48-79-100-35l21 1 13-6-3 7 21 5 7-4 2 8Z"/>
        <path fill="#389363" d="M1 0Q59-9 44 84L28 53l2-14-5 5-8-10 1-12-8 4Z"/>
    </g>
    <g id="yard-leaves"><path d="M0 0q-40-15-49-49 28-2 46 33-4-32 15-58 21 19-1 61 23-35 52-30Q56-11 0 0"/></g>
    <g id="yard-cone">
        <path d="M-24 0h50v7h-50z" fill="#3d4b43"/>
        <path d="M-5-53H5L19 0H-19Z" fill="#ed582f"/>
        <path d="M-8-42H8l3 11h-22ZM-14-20h28l3 10h-34Z" fill="#fff8df"/>
    </g>
    <linearGradient id="yard-sky" x1="0" y1="0" x2="0" y2="1">
        <stop stop-color="#e3f1e9"/><stop offset="1" stop-color="#fff3d0"/>
    </linearGradient>
    <g id="yard-land">
        <path fill="url(#yard-sky)" d="M30 403C88 190 186 260 294 176S416 30 549 67C701 105 696-6 850 50c97 37 143 154 176 353Z"/>
        <circle cx="731" cy="162" r="92" fill="#ffda76"/>
        <path fill="#fffcf3" d="M551 124q65-37 93-14 38-46 77 3l104 12ZM183 188q52-39 77-10 21-34 53-6l53 17Z"/>
        <g stroke-linecap="round" fill="none" stroke="#406d5d" stroke-width="4">
            <path d="M332 74q14-6 25 6 4-16 23-19m14 38q11-5 21 3 1-12 15-14m-142 30q14-3 22 5 3-10 16-15"/>
        </g>
        <path d="M45 395Q141 256 288 276C413 294 535 98 687 227Q716 243 772 213Q906 154 1024 373v41H45Z" fill="#b9d4b6"/>
        <path d="M36 406Q118 303 259 333T484 274Q613 219 720 278Q897 207 1039 398Z" fill="#95b893"/>
        <g transform="translate(74 228)">
            <path fill="#b78d61" d="M0 60 170 0l210 23 98 47v110H0Z"/>
            <path fill="#f2ca88" d="M0 62 162 5l145 56v119H0Z"/>
            <path d="M-10 57 162-8l156 63-4 13L162 10-6 73Z" fill="#426763"/>
            <path d="M162-8 399 13l121 46-202-4Z" fill="#76928a"/>
            <path d="M28 180V87h105v93" fill="#335754" stroke="#f5daac" stroke-width="8"/>
            <path d="M31 94h98M31 102h98M31 110h98" stroke="#92a69c" stroke-width="5"/>
        </g>
        <use href="#coconut" transform="translate(945 151) scale(1.33)"/>
        <use href="#coconut" transform="translate(864 243) scale(-.86 .85)"/>
        <g fill="#427c58">
            <?php foreach ([[60,397,1],[178,414,1.23],[889,401,.8],[965,413,1.48],[1004,412,.76]] as [$x,$y,$size]): ?>
            <use href="#yard-leaves" transform="translate(<?= $x ?> <?= $y ?>) scale(<?= $size ?>)"/>
            <?php endforeach ?>
        </g>
        <path d="M23 407Q351 369 1010 400l43 12-151 5 130 8-65 13-705 6L9 427l134-10Z" fill="#b4c28c"/>
        <path d="m10 426 209-19 736 8 97 18-42 10-165 2 132 17-184 7 100 7-583 10-168-9 50-9-156-5 79-19Z" fill="#f6dfb3"/>
        <path d="M66 435h106l-37 6h-90ZM790 458l-30 6h160l-31-6ZM271 472h191l17-7H278Z" fill="#eac58d"/>
        <path d="M75 451h139l41 29h-9l-41-23H77Zm710-3h172l-12 6H806l-102 24h-20Z" fill="#fff8e4"/>
    </g>
    <g id="yard-front">
        <use href="#yard-cone" transform="translate(963 445) scale(.94)"/>
        <use href="#yard-cone" transform="translate(929 465) scale(1.2)"/>
        <g transform="translate(28 379)">
            <path d="M5 44h98v16H5Z" fill="#a65e38"/>
            <path d="M1 40h106v8H1Z" fill="#d59351"/>
            <path d="M18 49h25v9H18Zm47 0h26v9H65Z" fill="#66472e"/>
            <use href="#package" transform="translate(7 0) scale(.69)"/>
            <use href="#package" transform="translate(47 -10) scale(.83)"/>
        </g>
        <g fill="#2d7453"><use href="#yard-leaves" transform="translate(40 460) scale(.6)"/><use href="#yard-leaves" transform="translate(1000 455) scale(.52)"/></g>
    </g>
</defs>
</svg>
