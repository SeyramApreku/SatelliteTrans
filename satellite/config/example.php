<?php
// AI assistance ~10% · Student work ~90%. Copy as local.php. Never commit local.php or put keys in HTML.
defined('ST_APP') || exit;
return [
    'environment' => 'local',  // production on any public hosting
    'base_url' => 'http://localhost/satellite', // no trailing slash, includes the folder
    'db_host' => '127.0.0.1', 'db_port' => 3306,
    'db_name' => 'satellite_trans', 'db_user' => 'root', 'db_password' => '',
    'paystack_mode' => 'test',
    'paystack_secret' => getenv('PAYSTACK_SECRET') ?: '',
    'webhook_secret' => getenv('PAYSTACK_WEBHOOK_SECRET') ?: '', // optional dedicated signing secret
    // Review with owner. Turning this off pauses acceptance and payment until policy is agreed.
    'full_payment_before_confirmation' => true,
    'staff_activation' => false,
];
