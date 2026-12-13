<?php
// AI assistance ~10% · Student work ~90%. The student suggested map-based pickup and delivery selection; AI assisted with coordinate validation edge cases.
defined('ST_APP') || exit;

final class Stops
{
    // Addresses are required independently. Coordinates are optional hints in decimal degrees.
    private static function pair(string $name): array
    {
        $raw = trim($_POST[$name.'_pin'] ?? '');
        if ($raw==='') return [null,null];
        if (!preg_match('/^(-?\d{1,2}(?:\.\d{1,7})?)\s*,\s*(-?\d{1,3}(?:\.\d{1,7})?)$/D',$raw,$p)
            || abs((float)$p[1])>90 || abs((float)$p[2])>180) {
            throw new InputError('Choose a map point or enter latitude, longitude. You can also leave the pin blank.');
        }
        return [round((float)$p[1],6),round((float)$p[2],6)];
    }

    public static function input(): array
    {
        $start = self::pair('pickup');
        $end = self::pair('destination');
        if ($start[0] !== null && $start === $end) {
            throw new InputError('Both pins mark the same place. Check or clear one of the pins.');
        }
        return [...$start,...$end];
    }

    public static function save(int $id, array $pins): void
    {
        if (count($pins) && ($pins[0] !== null || $pins[2] !== null)) {
            db()->run("INSERT INTO st_route_pins (request_id,pickup_lat,pickup_lng,destination_lat,destination_lng)
                VALUES (?,?,?,?,?)",[$id,...$pins]);
        }
    }

    public static function coordinates(array $route, string $stop): string
    {
        return isset($route[$stop.'_lat']) ? $route[$stop.'_lat'].','.$route[$stop.'_lng'] : '';
    }

    public static function directions(array $route): string
    {
        $params = [
            'api'=>1, 'origin'=>self::coordinates($route,'pickup') ?: $route['pickup'],
            'destination'=>self::coordinates($route,'destination') ?: $route['destination'],
            'travelmode'=>'driving'
        ];
        return 'https://www.google.com/maps/dir/?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
    }

    // Great-circle separation is useful for checking a misplaced pin. Never use it to price a job.
    public static function separation(array $route): ?float
    {
        if (!isset($route['pickup_lat'],$route['destination_lat'])) return null;
        $a = deg2rad((float)$route['pickup_lat']);
        $b = deg2rad((float)$route['destination_lat']);
        $dlon = deg2rad((float)$route['destination_lng']-(float)$route['pickup_lng']);
        $h = sin(($b-$a)/2)**2 + cos($a)*cos($b)*sin($dlon/2)**2;
        return 12742 * asin(sqrt(max(0,min(1,$h))));
    }

    public static function towns(): array
    {
        static $towns;
        return $towns ??= require __DIR__ . '/../towns.php';
    }

    // Prefer the first recognised town. At the same position, use the more specific match.
    public static function town(string $address): ?string
    {
        $text = ' ' . trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($address))) . ' ';
        $best = null;
        $position = PHP_INT_MAX;
        foreach (self::towns() as $name => $coords) {
            $match = strpos($text, ' ' . str_replace('-', ' ', strtolower($name)) . ' ');
            if ($match !== false && ($match < $position || ($match === $position && strlen($name) > strlen((string)$best)))) {
                $position = $match;
                $best = $name;
            }
        }
        return $best;
    }

    public static function estimate(array $route): string
    {
        $gap = self::separation($route);
        if ($gap !== null) {
            return ($gap<0.1 ? 'Under 0.1' : number_format($gap,1,'.','')) . ' km in a straight line between pins. Road distance varies.';
        }
        $from = self::town($route['pickup']);
        $to = self::town($route['destination']);
        if (!$from || !$to || $from===$to) return '';
        $towns = self::towns();
        $gap = self::separation(['pickup_lat'=>$towns[$from][0], 'pickup_lng'=>$towns[$from][1],
            'destination_lat'=>$towns[$to][0], 'destination_lng'=>$towns[$to][1]]);
        return 'About ' . round($gap) . " km in a straight line between $from and $to town centres. Road distance varies.";
    }

    // A customer's last few distinct stops can be reused without a third-party address lookup.
    public static function recent(int $customer): array
    {
        $list = db()->all("SELECT r.pickup,r.destination,p.* FROM st_quote_requests r
            LEFT JOIN st_route_pins p ON p.request_id=r.id WHERE r.user_id=? ORDER BY r.id DESC LIMIT 12",[$customer]);
        $unique = [];
        foreach ($list as $row) {
            foreach (['pickup','destination'] as $side) {
                $unique[$row[$side]] ??= self::coordinates($row,$side);
            }
        }
        return array_slice($unique,0,10,true);
    }
}
