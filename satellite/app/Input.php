<?php
// AI assistance ~10% · Student work ~90%. AI assisted with targeted debugging and edge-case validation; student authored the code.
defined('ST_APP') || exit;
final class Input
{
    public static function checkShape(): void
    {
        foreach ([$_POST, $_GET] as $source) {
            foreach ($source as $value) {
                guard(is_string($value) && preg_match('//u', $value) === 1 && !str_contains($value, "\0"),
                    'Please use a single valid value for each field.', 400);
            }
        }
    }

    public static function fields(string $allowed): void
    {
        $unknown = array_diff(array_keys($_POST), explode(' ', 'csrf action ' . $allowed));
        guard(!$unknown, 'Unexpected form fields. Reload the page and try again.', 400);
    }

    public static function text(string $key, string $label, int $max, int $min = 1): string
    {
        $text = trim($_POST[$key] ?? '');
        if (preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u', $text)
            || preg_match_all('/./us', $text) > $max || preg_match_all('/./us', $text) < $min) {
            throw new InputError("$label must contain $min to $max characters.");
        }
        return $text;
    }

    public static function phone(string $key): string
    {
        $phone = self::text($key, 'Phone number', 25);
        $digits = preg_replace('/[ ()-]/', '', $phone);
        if (!preg_match('/^\+?[0-9]{9,15}$/D', $digits)) {
            throw new InputError('Use 9 to 15 digits for the contact number, with an optional country code.');
        }
        return $digits;
    }

    public static function email(): string
    {
        $email = strtolower(self::text('email', 'Email address', 190));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InputError('Enter a valid email address.');
        }
        return $email;
    }

    public static function strongPassword(): string
    {
        $password = $_POST['password'] ?? '';
        if (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^a-zA-Z0-9\s]).{10,72}$/uD', $password)
            || strlen($password) > 72) {
            throw new InputError('Use at least 10 characters with upper and lower case, a number and a symbol. The limit is 72 bytes.');
        }
        if ($password !== ($_POST['confirmation'] ?? '')) {
            throw new InputError('Your passwords do not match.');
        }
        return $password;
    }

    public static function choice(string $key, array $options): string
    {
        $choice = $_POST[$key] ?? '';
        if (!in_array($choice, $options, true)) {
            throw new InputError('Choose a valid ' . str_replace('_', ' ', $key) . '.');
        }
        return $choice;
    }

    public static function date(string $key): string
    {
        $date = $_POST[$key] ?? '';
        $valid = DateTimeImmutable::createFromFormat(str_contains($date,'/') ? '!d/m/Y' : '!Y-m-d', $date);
        if (!$valid || !in_array($date,[$valid->format('d/m/Y'),$valid->format('Y-m-d')],true)
            || $valid->format('Y-m-d') < today()) {
            throw new InputError('Enter a valid date in DD/MM/YYYY format from today onwards.');
        }
        return $valid->format('Y-m-d');
    }

    public static function price(string $key='price'): int
    {
        $value = trim($_POST[$key] ?? '');
        if (!preg_match('/^([0-9]{1,8})(?:\.([0-9]{1,2}))?$/D', $value, $parts)) {
            throw new InputError('Enter a cedi amount with up to two decimal places.');
        }
        $amount = (int)$parts[1] * 100 + (int)str_pad($parts[2] ?? '', 2, '0');
        if ($amount < 1) {
            throw new InputError('Price must be greater than zero.');
        }
        return $amount;
    }

    public static function cargo(array $company): array
    {
        self::fields('pickup destination pickup_pin destination_pin cargo category weight unit quantity dimensions pickup_date contact_name contact_phone preference instructions');
        $pickup = self::text('pickup', 'Pickup address', 220, 3);
        $destination = self::text('destination', 'Delivery address', 220, 3);
        if (strcasecmp($pickup, $destination) === 0) {
            throw new InputError('Enter different pickup and delivery addresses.');
        }
        $weight = self::text('weight', 'Weight', 12);
        $quantity = self::text('quantity', 'Quantity', 7, 0);
        if (!preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,3})?$/D', $weight) || (float)$weight <= 0) {
            throw new InputError('Enter a positive weight with up to three decimal places.');
        }
        if ($quantity !== '' && !preg_match('/^[1-9][0-9]{0,6}$/D', $quantity)) {
            throw new InputError('Quantity must be a positive whole number.');
        }
        return [
            $pickup, $destination, self::text('cargo', 'Cargo description', 600, 3),
            self::choice('category', $company['categories']), $weight, self::choice('unit', ['kg','tonnes']),
            $quantity === '' ? null : (int)$quantity, self::text('dimensions', 'Dimensions', 100, 0),
            self::date('pickup_date'), self::text('contact_name', 'Contact name', 100, 2),
            self::phone('contact_phone'), self::choice('preference', array_merge([''], $company['vehicles'])),
            self::text('instructions', 'Instructions', 800, 0),
        ];
    }
    // Instant booking form: towns and truck come from fixed lists so the price cannot be tampered with.
    public static function instant(array $company): array
    {
        self::fields('vehicle from to pickup_date weight unit cargo category contact_name contact_phone');
        $vehicle = self::choice('vehicle', $company['vehicles']);
        $from = self::choice('from', array_keys(Stops::towns()));
        $to = self::choice('to', array_keys(Stops::towns()));
        $weight = self::text('weight', 'Weight', 12);
        if (!preg_match('/^[0-9]{1,5}(?:\.[0-9]{1,3})?$/D', $weight) || (float)$weight <= 0) {
            throw new InputError('Enter a positive weight with up to three decimal places.');
        }
        $unit = self::choice('unit', ['kg','tonnes']);
        $tonnes = $unit === 'kg' ? (float)$weight / 1000 : (float)$weight;
        $max = $company['fleet_specs'][$vehicle]['max_tonnes'];
        if ($tonnes > $max) {
            throw new InputError("A $vehicle carries up to $max tonnes. Choose a larger truck or request a custom quote.");
        }
        return ['vehicle'=>$vehicle,'from'=>$from,'to'=>$to,'weight'=>$weight,'unit'=>$unit,
            'cargo'=>self::text('cargo','Cargo description',600,3),'category'=>self::choice('category',$company['categories']),
            'pickup_date'=>self::date('pickup_date'),'contact_name'=>self::text('contact_name','Contact name',100,2),
            'contact_phone'=>self::phone('contact_phone')];
    }
}
