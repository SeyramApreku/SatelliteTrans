<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<?php
$vehicle = $_POST['preference'] ?? ($clone['preference'] ?? ($_GET['vehicle'] ?? ''));
$steps = ['Route','Cargo','Schedule & contact','Review'];
?>
<div class="narrow">
<a class="text-link green back" href="<?= linkTo('dashboard') ?>"><?= icon('back',17) ?> Overview</a>
<h1><?= h($title) ?></h1>
<p class="intro">Send your route and cargo details. You can discuss the offer with our team before booking.</p>
<form method="post" id="quote-form" class="panel form">
    <?= csrf() ?>
    <div class="wizard-track" hidden>
        <?php foreach ($steps as $i=>$step): ?><div class="wizard-stop"><span><?= $i+1 ?></span><?= h($step) ?></div><?php endforeach ?>
        <div class="runner"><?= littleTruck() ?></div>
    </div>
    <?php require __DIR__ . '/stops.php' ?>
    <fieldset>
        <legend tabindex="-1">What are you moving?</legend>
        <label>Cargo category<select name="category" required><option value="">Choose a category</option><?= options($company['categories'],$_POST['category']??($clone['category']??'')) ?></select></label>
        <label>Cargo description<textarea name="cargo" rows="3" minlength="3" maxlength="600" required placeholder="What is inside and how is it packed?"><?= old('cargo',$clone['cargo']??'') ?></textarea></label>
        <div class="pair">
            <label>Approximate weight<input name="weight" type="number" min="0.001" step="0.001" max="99999999.999" required value="<?= old('weight',$clone['weight']??'') ?>"></label>
            <label>Weight unit<select name="unit" required><?= options(['kg','tonnes'],$_POST['unit']??($clone['unit']??'kg')) ?></select></label>
            <label>Quantity <small>Optional</small><input type="number" name="quantity" min="1" max="9999999" value="<?= old('quantity',$clone['quantity']??'') ?>"></label>
            <label>Dimensions <small>Optional</small><input name="dimensions" maxlength="100" placeholder="Length × width × height with units" value="<?= old('dimensions',$clone['dimensions']??'') ?>"></label>
        </div>
        <label>Vehicle preference <small>Optional</small><select name="preference"><option value="">Let staff recommend a truck</option><?= options($company['vehicles'],$vehicle) ?></select></label>
    </fieldset>
    <fieldset>
        <legend tabindex="-1">Schedule and contact</legend>
        <?= dateField('pickup_date','Preferred pickup date') ?>
        <div class="pair">
            <label>Contact name<input name="contact_name" maxlength="100" minlength="2" required value="<?= old('contact_name',$clone['contact_name']??$user['name']) ?>"></label>
            <label>Contact phone<input name="contact_phone" type="tel" required pattern="\+?[0-9 \(\)\-]{9,25}" maxlength="25" value="<?= old('contact_phone',$clone['contact_phone']??$user['phone']) ?>"></label>
        </div>
        <label>Handling or loading instructions <small>Optional</small><textarea name="instructions" rows="4" maxlength="800" placeholder="Access restrictions, lifting equipment or other needs"><?= old('instructions',$clone['instructions']??'') ?></textarea></label>
    </fieldset>
    <fieldset>
        <legend tabindex="-1">Review your request</legend>
        <dl class="facts" id="summary" aria-live="polite" hidden></dl>
        <div class="edit-steps">
            <button hidden class="inline" type="button" data-edit-step="0">Edit route</button>
            <button hidden class="inline" type="button" data-edit-step="1">Edit cargo</button>
            <button hidden class="inline" type="button" data-edit-step="2">Edit schedule &amp; contact</button>
        </div>
        <p>Check the addresses, load and pickup date before sending. Submitting a request is free. You can accept, negotiate or decline the quote in your account.</p>
    </fieldset>
    <div class="between form-actions">
        <button type="button" class="btn secondary" id="previous" hidden><?= icon('back') ?> Back</button>
        <button type="button" class="btn" id="next" hidden>Continue <?= icon('arrow') ?></button>
        <button type="submit" class="btn" id="send">Submit request <?= icon('arrow') ?></button>
    </div>
</form>
</div>
