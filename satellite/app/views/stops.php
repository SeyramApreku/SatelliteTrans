<?php
// AI assistance ~10% · Student work ~90%. Student asked for a better way to choose locations.
defined('ST_APP') || exit;
?>
<fieldset class="route-step">
    <legend tabindex="-1">Where is your cargo going?</legend>
    <p class="stop-help">Give the street or GhanaPost GPS code, a landmark and the town. You can pin the exact gate as well.</p>
    <div class="stop-pair">
        <?php foreach (['pickup'=>['A','Pickup','Warehouse gate, Community 1, Tema'],
                         'destination'=>['B','Delivery','Main entrance, Berekuso']] as $key=>[$letter,$name,$example]):
            $prefillText = $clone[$key] ?? ($_GET[$key] ?? '');
            $prefillPin = !empty($clone) ? Stops::coordinates($clone,$key) : '';
        ?>
        <div class="stop-edit">
            <div class="stop-line">
                <label for="<?= $key ?>"><b class="point-letter"><?= $letter ?></b><?= $name ?> location</label>
                <button type="button" class="text-link green show-map" data-stop="<?= $key ?>" hidden><?= icon('pin',16) ?> <span>Pin on map</span></button>
            </div>
            <input id="<?= $key ?>" name="<?= $key ?>" required minlength="3" maxlength="220" placeholder="<?= h($example) ?>" value="<?= old($key,$prefillText) ?>" autocomplete="off">
            <?php if ($recent): ?>
            <select class="reuse-stop" aria-label="Recent <?= strtolower($name) ?> locations" data-side="<?= $key ?>" hidden>
                <option value="">Use a recent location</option>
                <?php foreach ($recent as $text=>$coords): ?>
                <option value="<?= h($text) ?>" data-pin="<?= h($coords) ?>"><?= h($text) ?></option>
                <?php endforeach ?>
            </select>
            <?php endif ?>
            <details class="pin-coords" <?= (!empty($_POST[$key.'_pin']) || $prefillPin!=='')?'open':'' ?>>
                <summary><span>Add coordinates</span> <small>Optional</small></summary>
                <div class="coord-line">
                    <label><?= $name ?> pin <small>Latitude, longitude</small>
                        <input name="<?= $key ?>_pin" value="<?= old($key.'_pin',$prefillPin) ?>" maxlength="42" placeholder="5.6698, -0.01657" autocomplete="off"></label>
                    <button type="button" hidden class="inline clear-pin" data-side="<?= $key ?>">Clear</button>
                </div>
            </details>
        </div>
        <?php endforeach ?>
    </div>
    <div class="map-tools" hidden>
        <div class="stop-line">
            <strong>Place the <span id="pin-target">pickup</span> pin</strong>
            <button type="button" class="inline close-map">Close map</button>
        </div>
        <div class="map-bar">
            <div class="marking">
                <button type="button" data-mode="pickup" aria-pressed="true">A · Pickup</button>
                <button type="button" data-mode="destination" aria-pressed="false">B · Delivery</button>
            </div>
            <select id="area" aria-label="Centre map on a town">
                <option value="">Jump to a town</option>
                <?php foreach (Stops::towns() as $town=>$point): ?>
                    <option data-point="<?= h(implode(',',$point)) ?>"><?= h($town) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <p>Tap the entrance on the map or use the arrow keys to pan, then choose “Pin at centre”. Zoom in to check the gate.</p>
        <div class="pin-canvas">
            <div id="location-map" role="region" aria-label="Interactive pickup and delivery map"></div>
            <span class="aim" aria-hidden="true"></span>
        </div>
        <small class="tile-error" hidden>Map images couldn’t load. You can still enter the address or paste coordinates above.</small>
        <div class="stop-line">
            <button type="button" class="btn small place-centre">Pin at centre</button>
            <button type="button" class="inline fit-pins">Show both pins</button>
        </div>
        <small role="status" id="pin-action"></small>
        <small><a class="inline" target="_blank" rel="noopener noreferrer" href="https://www.openstreetmap.org/fixthemap">Report a map issue</a></small>
    </div>
    <div class="route-result">
        <strong id="as-the-crow-flies" aria-live="polite"></strong>
        <a class="text-link green directions" href="#" target="_blank" rel="noopener noreferrer" hidden>Check driving route in Google Maps <?= icon('up',17) ?></a>
        <small id="town-source" hidden>Approximate town centres from <a class="inline" target="_blank" rel="noopener noreferrer" href="https://www.geonames.org/">GeoNames</a> (<a class="inline" target="_blank" rel="noopener noreferrer" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>). Use pins to measure between the actual stops.</small>
        <small>Opening the map loads the area from OpenStreetMap. Choosing directions shares the two stops with Google Maps. Both are optional.</small>
    </div>
</fieldset>
