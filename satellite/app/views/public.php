<?php
// AI assistance ~10% · Student work ~90%. Occasional error checks and minor suggestions; student authored the code.
defined('ST_APP') || exit;
?>
<?php if ($page==='services'): require __DIR__ . '/vehicle.php'; require __DIR__ . '/fleet.php'; ?>
<?php elseif ($page==='how'): require __DIR__ . '/journey.php'; ?>
<?php else: ?>
<section class="wrap section information">
    <div>
        <div class="eyebrow dash">Satellite Trans Ghana</div>
        <h1><?= h($title) ?></h1>
        <?php if ($page==='about'): ?>
            <p class="intro">Satellite Trans is a privately owned logistics company in Tema, Ghana. It began in May 2002 with six trucks carrying general cargo, with an early focus on mining.</p>
            <h2>Trucking by quotation</h2>
            <p>The business also works in warehousing and logistics. This website handles trucking requests. Staff use the route, load and handling needs to recommend a vehicle and quote a price.</p>
            <a class="btn" href="<?= linkTo('services') ?>">Explore the fleet <?= icon('arrow') ?></a>
        <?php elseif ($page==='contact'): ?>
            <p class="intro">For help with an existing request or delivery, have your reference ready when you call or email.</p>
            <div class="contacts">
                <a href="tel:<?= h(str_replace(' ','',$company['phone'])) ?>"><?= icon('phone') ?> <?= h($company['phone']) ?></a>
                <a href="mailto:<?= h($company['email']) ?>"><?= icon('email') ?> <?= h($company['email']) ?></a>
                <p><?= icon('pin') ?> <?= h($company['address']) ?></p>
            </div>
        <?php else: ?>
            <div class="notice warn">Draft for business owner review. Final terms require approval.</div>
            <?php if ($page==='privacy'): ?>
                <h2>Information this site uses</h2>
                <p>Your name, email, telephone number and optional company identify your account. The addresses, cargo details, dates and contact details you submit help staff quote and manage delivery. Only provide contact information you have permission to share.</p>
                <h2>Routes and conversations</h2>
                <p>Optional map pins, proposals, reasons and messages stay with your request. The customer and the dispatch team can view the conversation. Staff share one inbox. Opening the map requests the area being viewed from OpenStreetMap. Choosing directions shares each selected point or address with Google Maps. You can enter addresses without using either service.</p>
                <h2>Account and payment records</h2>
                <p>A session cookie keeps you signed in. The application stores a password hash, short-lived login attempt records, requests, quotations, booking updates and payment references. Staff can access these records for service and payment checks.</p>
                <p>Paystack receives the email, amount, reference and booking identifiers needed for checkout. Enter your payment details only on Paystack. This application does not collect your card number or Mobile Money PIN.</p>
                <h2>Questions and corrections</h2>
                <p>Edit basic details in your profile. <a href="<?= linkTo('contact') ?>">Contact Satellite Trans</a> with privacy questions or requests to correct or delete information. Retention periods and the process for handling requests still need owner approval.</p>
            <?php else: ?>
                <h2>Requests and quotations</h2>
                <p>Staff review your addresses, cargo, equipment needs and preferred date. A request does not reserve a vehicle. Review the latest quotation, including the agreed service, vehicle and price in Ghana cedis. Asking for a revision closes the current price. Your suggested amount is a proposal. Each new offer needs your approval. General messages do not change agreed terms.</p>
                <h2>Payment and confirmation</h2>
                <p>This project assumes full payment before confirmation. Quotes close at the end of the displayed expiry date in Ghana. A booking awaits payment until the server verifies it. A test receipt is for demonstration only.</p>
                <h2>Insurance and handling</h2>
                <p>Tell staff about special handling requirements before accepting. Ask for written confirmation of any insurance cover, exclusions and responsibility for loading. This page makes no promise of coverage.</p>
                <h2>Changes, cancellations and refunds</h2>
                <p><a href="<?= linkTo('contact') ?>">Contact the team</a> with your booking reference to discuss changes or a payment concern. If staff cancel a paid booking before dispatch, a Paystack refund is automatically initiated to your original payment method.</p>
                <h2>Delivery updates</h2>
                <p>Staff record progress at milestones. The illustration shows the latest recorded stage and does not provide live GPS tracking.</p>
            <?php endif ?>
        <?php endif ?>
    </div>
    <aside class="panel tint">
        <?= littleTruck() ?><h3>Already have a request?</h3><p>Open your account to check a quotation, follow a booking or view a receipt.</p>
        <a class="text-link green" href="<?= linkTo('dashboard') ?>">Go to my account <?= icon('arrow') ?></a>
    </aside>
</section>
<?php endif ?>
