# Satellite Trans – online truck booking (e-commerce project)

AI assistance for this project was limited to occasional error checks and small wording or design suggestions, with image ideas explored where relevant. I authored the application code and functionality. Overall AI assistance is estimated at about 10%; this is a rough estimate of assistance, not the percentage of code written by AI. Individual pages display their own approximate estimates.

**What it is:** an online shop for a real Ghanaian trucking company. Customers pick a truck, see a fixed price for their
route, book and pay online (Paystack: MTN MoMo, Telecel Cash, AT Money, Visa, Mastercard), then track the delivery.
Unusual loads can still use the custom-quote and negotiation flow.

**Stack:** PHP 8.1+ (no framework, MVC folders `app/models`, `app/views`, `app/controllers`), MySQL/MariaDB (PDO),
vanilla JavaScript, Leaflet + OpenStreetMap, Paystack API.

## Set up
1. Create the database: import `database/satellite_trans.sql` (phpMyAdmin > Import, or `mysql -u USER -p < database/satellite_trans.sql`).
2. Copy `config/example.php` to `config/local.php` and set `base_url`, `db_*`, and the Paystack keys.
   On a live server set `'environment' => 'production'`, use an `https://` base_url and a non-root DB user with a password.
3. Paystack: put your **test** secret key in `paystack_secret` (`sk_test_...`). Set the webhook URL in the Paystack dashboard to
   `https://YOUR-DOMAIN/index.php?p=webhook`. Test card and MoMo numbers are in the Paystack docs.
4. Upload everything to the server (the `.htaccess` files hide config, app and SQL files).

## Admin (staff) account
There is deliberately no default password. Register a normal account on the site, then run:

    UPDATE st_users SET role='admin' WHERE email='your@email.com';

Log in again: you now see the staff dashboard (requests, bookings, payments, customers, dispatch updates).
Put the email you used and the password you chose in your submission PDF.

## Pages
| Page | Purpose |
|---|---|
| `p=home`, `p=shop` | Storefront: truck product cards with prices, fare guide, Book now |
| `p=book` | Checkout: live order summary, server-side pricing, weight check |
| `p=payment` | Paystack checkout (MoMo or card), then receipt |
| `p=track` | Public delivery tracking by booking number (stage only, no personal data) |
| `p=new` | Custom quote request with map, then negotiation with staff |
| `p=dashboard` | Customer account or staff operations overview |

## Prices
Edit `config/company.php` (`base_ghs`, `per_km_ghs`, `max_tonnes` per truck). The same rules run in the browser for the live
preview and on the server (`app/models/Pricing.php`), which is the only thing that decides what is charged. The owner should approve these rates.

## Security notes
CSRF tokens on every form, prepared statements, password hashing, login throttling, strict CSP, signed Paystack webhook,
amounts re-verified with Paystack before a booking is marked paid. Never commit `config/local.php` (it is in `.gitignore`).
